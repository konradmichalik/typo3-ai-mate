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
 * OrderingLintTool.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final readonly class OrderingLintTool
{
    public function __construct(private Typo3CliRunner $typo3) {}

    #[MateTool(
        name: 'typo3-ordering-lint',
        title: 'TYPO3 Ordering Lint',
        description: 'Dangling before/after identifiers of PSR-15 middlewares (per stack) and PSR-14 event listeners (per event): references that match nothing, which TYPO3 ignores silently so the ordering constraint is lost, e.g. after a core identifier was removed. Also middleware before/after given as a string instead of a list, which TYPO3 drops entirely. Each finding names kind, scope (stack or event class), the declaring identifier, the relation, the reference and the reason: no-match (the reference matches nothing) or not-a-list (the whole string value, ignored). Listeners without an explicit identifier are known by their service id.',
    )]
    public function lint(): string
    {
        return ToolResult::untrusted($this->typo3->jsonOrError('typo3-ai-mate:ordering:lint'));
    }
}
