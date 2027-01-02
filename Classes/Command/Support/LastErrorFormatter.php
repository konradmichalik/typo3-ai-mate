<?php

declare(strict_types=1);

/*
 * This file is part of the "typo3_ai_mate" TYPO3 CMS extension.
 *
 * (c) 2026 Konrad Michalik <hej@konradmichalik.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KonradMichalik\Typo3AiMate\Command\Support;

use JsonException;
use KonradMichalik\Typo3AiMate\Support\{Cast, Redactor};

use function array_filter;
use function array_map;
use function array_slice;
use function array_values;
use function is_array;
use function is_int;
use function is_string;
use function strlen;

use const PHP_INT_MAX;

/**
 * LastErrorFormatter.
 *
 * Shapes one log entry into the last-error payload. Only the fields named here
 * leave the process, so nothing user-identifying that a log writer might add
 * can slip through.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class LastErrorFormatter
{
    private const int MESSAGE_LIMIT = 2000;
    private const int FRAME_LIMIT = 300;
    private const int FRAME_COUNT = 5;

    /**
     * @param array<string, mixed> $entry
     *
     * @return array{found: true, level: string, time: string, component: string, request_id: string, message: string, exception?: array{class: string, code: int|string, file: string, line: int}, frames: list<string>}
     */
    public static function format(array $entry, bool $full): array
    {
        [$rawMessage, $head, $context, $trace] = self::split(Cast::string($entry['message'] ?? ''), Cast::string($entry['trace'] ?? ''));
        $payload = [
            'found' => true,
            'level' => Cast::string($entry['level'] ?? ''),
            'time' => Cast::string($entry['time'] ?? ''),
            'component' => Cast::string($entry['component'] ?? ''),
            'request_id' => Cast::string($entry['request_id'] ?? ''),
            'message' => LogTrimmer::message($full ? $rawMessage : $head, $full ? PHP_INT_MAX : self::MESSAGE_LIMIT),
        ];
        $exception = self::exception($head, $context);
        if (null !== $exception) {
            $payload['exception'] = $exception;
        }
        $frames = self::frameLines(Cast::string($context['exception'] ?? ''));
        $payload['frames'] = self::frames([] !== $frames ? $frames : self::frameLines($trace), $full);

        return $payload;
    }

    /**
     * The reader keeps the first line of an entry as message and the rest as
     * trace. An exception message with a line break pushes its remainder and the
     * JSON context into the trace. FileWriter writes the context last, so it is
     * split from message and trace together first, and the trace is what lies
     * between the first line and the context.
     *
     * @return array{0: string, 1: string, 2: array<mixed>, 3: string}
     */
    private static function split(string $message, string $trace): array
    {
        if ('' !== $trace) {
            $combined = $message."\n".rtrim($trace, "\r\n");
            [$head, $context] = self::splitContext($combined);
            if (null !== $context) {
                return [$combined, $head, $context, substr($head, strlen($message) + 1)];
            }
        }
        [$head, $context] = self::splitContext($message);

        return [$message, $head, $context ?? [], $trace];
    }

    /**
     * TYPO3's FileWriter appends the log context as " - {json}". For an exception
     * it carries the serialized exception with its stack trace and the request
     * URL. The head is the message without it. The exception message itself may
     * contain " - {", so the first separator whose remainder decodes wins.
     *
     * @return array{0: string, 1: array<mixed>|null}
     */
    private static function splitContext(string $message): array
    {
        $offset = 0;
        while (false !== ($position = strpos($message, ' - {', $offset))) {
            $context = self::decode(substr($message, $position + 3));
            if (null !== $context) {
                return [substr($message, 0, $position), $context];
            }
            $offset = $position + 1;
        }

        return [$message, null];
    }

    /**
     * @return array<mixed>|null
     */
    private static function decode(string $json): ?array
    {
        try {
            $decoded = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * TYPO3 13 and 14 both log "<Class>, code #<code>, file <file>, line <line>: <message>"
     * to the log files. The code is an integer, except for PDO exceptions,
     * whose code is an SQLSTATE such as "42S02" and stays a string.
     *
     * @param array<mixed> $context
     *
     * @return array{class: string, code: int|string, file: string, line: int}|null
     */
    private static function exception(string $message, array $context): ?array
    {
        if (1 !== preg_match('/(?<class>[\w\\\\]+), code #(?<code>-?\w+), file (?<file>.+?), line (?<line>\d+): /', $message, $found)) {
            return null;
        }

        return [
            'class' => $found['class'],
            'code' => self::code($found['code'], $context['exception_code'] ?? null),
            'file' => Redactor::redact($found['file']),
            'line' => (int) $found['line'],
        ];
    }

    /**
     * The context keeps the code's original type, so an all-digit SQLSTATE such
     * as "08006" is not turned into 8006. It is trusted only when it matches the
     * code in the message.
     */
    private static function code(string $logged, mixed $original): int|string
    {
        if ((is_int($original) || is_string($original)) && (string) $original === $logged) {
            return $original;
        }

        return 1 === preg_match('/^-?\d+$/', $logged) ? (int) $logged : $logged;
    }

    /**
     * @return list<string>
     */
    private static function frameLines(string $trace): array
    {
        return array_values(array_filter(preg_split('/\R/', $trace) ?: [], static fn (string $line): bool => 1 === preg_match('/^#\d+ /', $line)));
    }

    /**
     * @param list<string> $frames
     *
     * @return list<string>
     */
    private static function frames(array $frames, bool $full): array
    {
        if (!$full) {
            $frames = array_slice($frames, 0, self::FRAME_COUNT);
        }

        return array_map(static fn (string $line): string => LogTrimmer::message($line, $full ? PHP_INT_MAX : self::FRAME_LIMIT), $frames);
    }
}
