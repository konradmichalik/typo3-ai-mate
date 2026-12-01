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

use KonradMichalik\Typo3AiMate\Support\Cast;

use function array_slice;
use function count;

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
        $payload = [
            'found' => true,
            'level' => Cast::string($entry['level'] ?? ''),
            'time' => Cast::string($entry['time'] ?? ''),
            'component' => Cast::string($entry['component'] ?? ''),
            'request_id' => Cast::string($entry['request_id'] ?? ''),
            'message' => LogTrimmer::message($rawMessage, $full ? PHP_INT_MAX : self::MESSAGE_LIMIT),
        ];
        $exception = self::exception($rawMessage);
        if (null !== $exception) {
            $payload['exception'] = $exception;
        }
        $payload['frames'] = self::frames(Cast::string($entry['trace'] ?? ''), $full);

        return $payload;
    }

    /**
     * TYPO3's exception handler logs "... [#<code>: ]<message> | <Class> thrown
     * in file <file> in line <line>.", so class, file and line sit in the message.
     *
     * @return array{class: string, code: int|null, file: string, line: int}|null
     */
    private static function exception(string $message): ?array
    {
        if (1 !== preg_match('/(?<class>[\w\\\\]+) thrown in file (?<file>.+?) in line (?<line>\d+)\b/', $message, $thrown)) {
            return null;
        }
        $code = 1 === preg_match('/: #(?<code>\d+): /', $message, $matches) ? (int) $matches['code'] : null;

        return [
            'class' => $thrown['class'],
            'code' => $code,
            'file' => $thrown['file'],
            'line' => (int) $thrown['line'],
        ];
    }

    /**
     * @return list<string>
     */
    private static function frames(string $trace, bool $full): array
    {
        $frames = [];
        foreach (preg_split('/\R/', $trace) ?: [] as $line) {
            if (1 === preg_match('/^#\d+ /', $line)) {
                $frames[] = LogTrimmer::message($line, $full ? PHP_INT_MAX : self::FRAME_LIMIT);
            }
        }

        return $full || count($frames) <= self::FRAME_COUNT ? $frames : array_slice($frames, 0, self::FRAME_COUNT);
    }
}
