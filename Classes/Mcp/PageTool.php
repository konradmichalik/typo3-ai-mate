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
 * PageTool.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final readonly class PageTool
{
    public function __construct(private Typo3CliRunner $typo3) {}

    /**
     * @param int|null    $pageId Page UID to inspect — typically the page.id reported by a profiler summary. Exactly one of pageId or url is required; if both are given, pageId takes precedence and url is ignored.
     * @param string|null $url    Speaking URL or path to resolve to a page through the site router (see typo3-route) instead of a UID. Exactly one of pageId or url is required; if both are given, pageId takes precedence and url is ignored.
     */
    #[MateTool(
        name: 'typo3-page',
        title: 'TYPO3 Page Composition',
        description: 'Page composition (content elements incl. CType/plugin, backend layout) plus cache signals and USER_INT plugins. Expand the page.id reported by the profiler tools to see what rendered on a slow page. Which page a URL hits: typo3-route. Site and URL lookup: typo3-site. Rendering the page: typo3-render-page.',
    )]
    public function info(?int $pageId = null, ?string $url = null): string
    {
        $arguments = null !== $pageId ? [$pageId] : [];
        $options = ['url' => $url];

        return ToolResult::untrusted($this->typo3->jsonOrError('typo3-ai-mate:page:info', $arguments, $options));
    }
}
