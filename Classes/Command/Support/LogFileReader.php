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

use KonradMichalik\Typo3AiMate\Support\{Cast, ReadableFile};

use function strlen;

/**
 * LogFileReader.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class LogFileReader
{
    /**
     * Only the last megabyte of each log file is read. Dev logs grow to hundreds
     * of MB, and the newest entries, which every log tool is after, sit at the end.
     */
    private const int TAIL_WINDOW_BYTES = 1048576;

    /**
     * Hard memory guard while accumulating a single entry's trace during parsing.
     * A runaway (or maliciously huge) stack trace would otherwise be read into
     * memory in full before the display trace-limit ever applies. 64 KiB keeps
     * far more than the default output trace-limit while bounding worst-case RAM.
     */
    private const int TRACE_ACCUMULATION_LIMIT = 65536;

    /**
     * Parse the tail window of one log file. When the file is larger than the
     * window, reading starts at the first complete entry inside it and
     * "truncated" is true.
     *
     * @return array{entries: list<array<string, mixed>>, truncated: bool}
     */
    public function read(string $file): array
    {
        $handle = ReadableFile::open($file);
        if (null === $handle) {
            return ['entries' => [], 'truncated' => false];
        }

        $truncated = $this->seekToWindow($handle);
        $entries = [];
        $current = null;
        while (($line = fgets($handle)) !== false) {
            // One invalid byte would make json_encode() fail for the whole
            // response and the /u patterns of the Redactor skip the line.
            $line = mb_scrub($line, 'UTF-8');
            $parsed = $this->parseHeaderLine(rtrim($line, "\r\n"));
            if (null !== $parsed) {
                if (null !== $current) {
                    $entries[] = $current;
                }
                $current = $parsed;
            } elseif (null !== $current) {
                // Continuation line (e.g. stack trace) of the current entry.
                $current = $this->appendTrace($current, $line);
            }
        }
        if (null !== $current) {
            $entries[] = $current;
        }
        fclose($handle);

        return ['entries' => $entries, 'truncated' => $truncated];
    }

    /**
     * Parse a TYPO3 FileWriter header line:
     *   <time> [<LEVEL>] request="<id>" component="<component>": <message>
     *
     * The default FileWriter timestamp is RFC-2822 ("Mon, 15 Jun 2026 16:16:25
     * +0200") and contains spaces, so time is matched non-greedily up to the
     * level token rather than as a single whitespace-free word.
     *
     * @return array<string, mixed>|null
     */
    public function parseHeaderLine(string $line): ?array
    {
        $pattern = '/^(?<time>.+?) \[(?<level>[A-Z]+)\] request="(?<request>[^"]*)" component="(?<component>[^"]*)": (?<message>.*)$/';
        if (1 !== preg_match($pattern, $line, $matches)) {
            return null;
        }

        return [
            'time' => $matches['time'],
            'level' => $matches['level'],
            'component' => $matches['component'],
            'request_id' => $matches['request'],
            'message' => $matches['message'],
        ];
    }

    /**
     * Append a continuation line to the entry's trace, but stop once the memory
     * guard is reached so a runaway trace cannot be read into memory unbounded.
     *
     * @param array<string, mixed> $entry
     *
     * @return array<string, mixed>
     */
    private function appendTrace(array $entry, string $line): array
    {
        $trace = Cast::string($entry['trace'] ?? '');
        if (strlen($trace) < self::TRACE_ACCUMULATION_LIMIT) {
            $entry['trace'] = $trace.$line;
        }

        return $entry;
    }

    /**
     * Position the handle at the start of the tail window. The cut usually lands
     * mid-line, so the partial line is skipped and parsing begins at the next
     * header (lines before the first header are dropped by the parser).
     *
     * @param resource $handle
     */
    private function seekToWindow($handle): bool
    {
        $size = fstat($handle)['size'] ?? 0;
        if ($size <= self::TAIL_WINDOW_BYTES) {
            return false;
        }
        // One byte early so a cut exactly on a line start keeps that line.
        fseek($handle, $size - self::TAIL_WINDOW_BYTES - 1);
        fgets($handle);

        return true;
    }
}
