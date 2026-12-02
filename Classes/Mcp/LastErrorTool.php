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

use KonradMichalik\Typo3AiMate\Mate\{ProfileProvider, ToolResult, Typo3CliRunner};
use KonradMichalik\Typo3AiMate\Support\Cast;
use Symfony\AI\Mate\Attribute\MateTool;

/**
 * LastErrorTool.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final readonly class LastErrorTool
{
    public function __construct(private Typo3CliRunner $typo3, private ProfileProvider $profiles) {}

    /**
     * @param bool $full return the complete message and every stack frame instead of the first five; default false
     */
    #[MateTool(
        name: 'typo3-logs-last-error',
        title: 'TYPO3 Last Error',
        description: 'The most recent error-level TYPO3 log entry (error, critical, alert, emergency) in one call, no arguments needed: exception class, code (an int, or a string for an SQLSTATE), file and line when the entry is an exception, the message, the first stack frames, the request_id and, when a profile was recorded for that request, its token and resource_uri for typo3-profiler-get. found: false means no error entry in the log. Use this first for "something just failed"; use typo3-logs-search or typo3-logs-by-level to search or browse several entries. full=true returns the complete message and every frame. Only the last megabyte of each log file is read; _truncated: true means older lines were not.',
    )]
    public function lastError(bool $full = false): string
    {
        $result = $this->typo3->jsonOrError('typo3-ai-mate:logs:last-error', [], ['full' => $full]);

        return ToolResult::untrusted($this->withProfile($result));
    }

    /**
     * @param array<mixed> $result
     *
     * @return array<mixed>
     */
    private function withProfile(array $result): array
    {
        $token = Cast::string($result['request_id'] ?? '');
        if ('' === $token || null === $this->profiles->rawByToken($token)) {
            return $result;
        }

        return $result + ['profile' => ['token' => $token, 'resource_uri' => $this->profiles->resourceUri($token)]];
    }
}
