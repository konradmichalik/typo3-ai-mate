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
use Symfony\AI\Mate\Attribute\MateTool;

/**
 * DeprecationsTool.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final readonly class DeprecationsTool
{
    public function __construct(private Typo3CliRunner $typo3) {}

    /**
     * @param int $limit maximum number of distinct deprecations to return (default 30), most frequent first
     */
    #[MateTool(
        name: 'typo3-deprecations',
        title: 'TYPO3 Deprecations',
        description: 'Runtime deprecation notices, deduplicated and grouped by message with occurrence counts. Each entry carries origins: the likely caller in own code — a backtrace frame when available (high confidence), otherwise a static reverse search for the deprecated symbol across own (non-vendor) PHP/Fluid files (low confidence). Reports loggingEnabled=false when the (default-disabled) deprecations log channel is off, so an empty list is not misread as "no deprecations". Only the last megabyte of each log file is read. totalDistinct is the real count; _truncated says that distinct deprecations were left out or older log lines were not read.',
    )]
    public function list(int $limit = 30): string
    {
        return ToolResult::untrusted($this->typo3->jsonOrError('typo3-ai-mate:upgrade:deprecations', [], ['limit' => $limit]));
    }
}
