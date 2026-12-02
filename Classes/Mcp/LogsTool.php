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

namespace KonradMichalik\Typo3AiMate\Mcp;

use KonradMichalik\Typo3AiMate\Mate\{ToolResult, Typo3CliRunner};
use KonradMichalik\Typo3AiMate\Mcp\Enum\{LogLevel, OutputMode};
use Symfony\AI\Mate\Attribute\MateTool;

/**
 * LogsTool.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final readonly class LogsTool
{
    public function __construct(private Typo3CliRunner $typo3) {}

    /**
     * @param string|null   $query     full-text needle matched against the log message; omit to match every entry
     * @param LogLevel|null $level     minimum severity (error also returns critical, alert, emergency); omit for all levels
     * @param string|null   $component Restrict to a log component/channel, dotted (e.g. TYPO3.CMS.Frontend); omit for all.
     * @param string|null   $requestId correlate with a profiler token (= request_id) to tie an error back to its request; omit for all
     * @param int           $limit     maximum number of results to return (default 50)
     * @param OutputMode    $mode      summary (default, distinct messages grouped with counts) | full (individual entries with truncated traces)
     * @param string|null   $since     Relative time window, e.g. 1h, 2d; omit for all entries regardless of age.
     */
    #[MateTool(name: 'typo3-logs-search', title: 'TYPO3 Log Search', description: 'Full-text search the TYPO3 logs with optional level/component/request-id filters. Returns a compact summary (distinct messages with occurrence counts and lastSeen, no stack traces) by default. Use this for a text search, or to filter by component/request-id without one; for severity-only filtering use typo3-logs-by-level. Backend and DataHandler events are not in these logs, see typo3-backend-log. Only the last megabyte of each log file is read; _truncated: true means older lines were not.')]
    public function search(
        ?string $query = null,
        ?LogLevel $level = null,
        ?string $component = null,
        ?string $requestId = null,
        int $limit = 50,
        OutputMode $mode = OutputMode::Summary,
        ?string $since = null,
    ): string {
        return ToolResult::untrusted($this->typo3->jsonOrError('typo3-ai-mate:logs:search', [], [
            'query' => $query,
            'level' => $level?->value,
            'component' => $component,
            'request-id' => $requestId,
            'limit' => $limit,
            'format' => $mode->value,
            'since' => $since,
        ]));
    }

    /**
     * @param int         $limit number of most recent entries to return (default 50)
     * @param OutputMode  $mode  summary (default, distinct messages grouped with counts) | full (individual entries with truncated traces)
     * @param string|null $since Relative time window, e.g. 1h, 2d; omit for all entries regardless of age.
     */
    #[MateTool(name: 'typo3-logs-tail', title: 'TYPO3 Log Tail', description: 'Return the most recent TYPO3 log entries. Defaults to a compact summary (distinct messages with counts). Use this when you want the last N entries regardless of severity or text. Backend and DataHandler events are not in these logs, see typo3-backend-log; for the latest failure use typo3-logs-last-error. Only the last megabyte of each log file is read; _truncated: true means older lines were not.')]
    public function tail(int $limit = 50, OutputMode $mode = OutputMode::Summary, ?string $since = null): string
    {
        return ToolResult::untrusted($this->typo3->jsonOrError('typo3-ai-mate:logs:search', [], [
            'limit' => $limit,
            'format' => $mode->value,
            'since' => $since,
        ]));
    }

    /**
     * @param LogLevel    $minLevel  Minimum severity; entries at or above this level are returned (e.g. error also yields critical, alert, emergency).
     * @param string|null $requestId correlate with a profiler token (= request_id) to tie an error back to its request; omit for all
     * @param int         $limit     maximum number of results to return (default 50)
     * @param OutputMode  $mode      summary (default, distinct messages grouped with counts) | full (individual entries with truncated traces)
     * @param string|null $since     Relative time window, e.g. 1h, 2d; omit for all entries regardless of age.
     */
    #[MateTool(name: 'typo3-logs-by-level', title: 'TYPO3 Logs by Level', description: 'Return TYPO3 log entries at or above a minimum severity (e.g. error), optionally filtered by request-id. Defaults to a compact summary (distinct messages with counts and lastSeen, no stack traces). Use this when you want every entry from a severity upwards regardless of message text. Backend and DataHandler events are not in these logs, see typo3-backend-log; for the latest failure use typo3-logs-last-error. Only the last megabyte of each log file is read; _truncated: true means older lines were not.')]
    public function byLevel(LogLevel $minLevel, ?string $requestId = null, int $limit = 50, OutputMode $mode = OutputMode::Summary, ?string $since = null): string
    {
        return ToolResult::untrusted($this->typo3->jsonOrError('typo3-ai-mate:logs:search', [], [
            'level' => $minLevel->value,
            'request-id' => $requestId,
            'limit' => $limit,
            'format' => $mode->value,
            'since' => $since,
        ]));
    }
}
