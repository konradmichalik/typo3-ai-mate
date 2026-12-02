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

namespace KonradMichalik\Typo3AiMate\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Mate\Discovery\ReflectionDiscoverer;

use function dirname;

/**
 * MateSmokeCoverageTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class MateSmokeCoverageTest extends TestCase
{
    #[Test]
    public function smokeScriptCallsEveryTool(): void
    {
        $root = dirname(__DIR__, 2);
        $script = (string) file_get_contents($root.'/.ddev/commands/host/mate-smoke');

        $toolNames = array_keys((new ReflectionDiscoverer())->discover($root, ['Classes/Mcp'])->getTools());
        self::assertNotEmpty($toolNames);

        // A tool counts as called when it is a TESTS entry ("name|...") or the
        // subject of a call_tool behavior check on a line that is not commented out.
        $missing = array_values(array_filter(
            $toolNames,
            static fn (string $name): bool => 1 !== preg_match(
                '/^(?!\s*#).*(?:"'.preg_quote($name, '/').'\||call_tool '.preg_quote($name, '/').'\s)/m',
                $script,
            ),
        ));

        self::assertSame([], $missing, 'mate-smoke does not call these tools.');
    }
}
