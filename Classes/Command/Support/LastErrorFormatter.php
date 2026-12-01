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
    private const MESSAGE_LIMIT = 2000;
    private const FRAME_LIMIT = 300;
    private const FRAME_COUNT = 5;

    /**
     * @param array<string, mixed> $entry
     *
     * @return array{found: true, level: string, time: string, component: string, request_id: string, message: string, exception?: array{class: string, code: int|null, file: string, line: int}, frames: list<string>}
     */
    public static function format(array $entry, bool $full): array
    {
        $rawMessage = Cast::string($entry['message'] ?? '');
        [$head, $context] = self::splitContext($rawMessage);
        $payload = [
            'found' => true,
            'level' => Cast::string($entry['level'] ?? ''),
            'time' => Cast::string($entry['time'] ?? ''),
            'component' => Cast::string($entry['component'] ?? ''),
            'request_id' => Cast::string($entry['request_id'] ?? ''),
            'message' => LogTrimmer::message($full ? $rawMessage : $head, $full ? PHP_INT_MAX : self::MESSAGE_LIMIT),
        ];
        $exception = self::exception($head);
        if (null !== $exception) {
            $payload['exception'] = $exception;
        }
        $trace = Cast::string($entry['trace'] ?? '');
        $payload['frames'] = self::frames('' !== $trace ? $trace : Cast::string($context['exception'] ?? ''), $full);

        return $payload;
    }

    /**
     * TYPO3's FileWriter appends the log context as " - {json}". For an exception
     * it carries the serialized exception with its stack trace and the request
     * URL. The head is the message without it.
     *
     * @return array{0: string, 1: array<mixed>}
     */
    private static function splitContext(string $message): array
    {
        $position = strpos($message, ' - {');
        if (false === $position) {
            return [$message, []];
        }
        try {
            $context = json_decode(substr($message, $position + 3), true, 512, \JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [$message, []];
        }

        return is_array($context) ? [substr($message, 0, $position), $context] : [$message, []];
    }

    /**
     * TYPO3 14 logs "<Class>, code #<code>, file <file>, line <line>: <message>".
     * The legacy format "[#<code>: ]<message> | <Class> thrown in file <file> in
     * line <line>" is what TYPO3 13 writes.
     *
     * @return array{class: string, code: int|null, file: string, line: int}|null
     */
    private static function exception(string $message): ?array
    {
        if (1 === preg_match('/(?<class>[\w\\\\]+), code #(?<code>-?\d+), file (?<file>.+?), line (?<line>\d+): /', $message, $found)) {
            $code = (int) $found['code'];
        } elseif (1 === preg_match('/(?<class>[\w\\\\]+) thrown in file (?<file>.+?) in line (?<line>\d+)\b/', $message, $found)) {
            $code = 1 === preg_match('/: #(?<code>\d+): /', $message, $matches) ? (int) $matches['code'] : null;
        } else {
            return null;
        }

        return [
            'class' => $found['class'],
            'code' => $code,
            'file' => Redactor::redact($found['file']),
            'line' => (int) $found['line'],
        ];
    }

    /**
     * @return list<string>
     */
    private static function frames(string $trace, bool $full): array
    {
        $frames = array_values(array_filter(preg_split('/\R/', $trace) ?: [], static fn (string $line): bool => 1 === preg_match('/^#\d+ /', $line)));
        if (!$full) {
            $frames = array_slice($frames, 0, self::FRAME_COUNT);
        }

        return array_map(static fn (string $line): string => LogTrimmer::message($line, $full ? PHP_INT_MAX : self::FRAME_LIMIT), $frames);
    }
}
