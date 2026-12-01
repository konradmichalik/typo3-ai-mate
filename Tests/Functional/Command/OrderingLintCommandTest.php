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

namespace KonradMichalik\Typo3AiMate\Tests\Functional\Command;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Console\CommandRegistry;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * OrderingLintCommandTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class OrderingLintCommandTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = [
        'install',
    ];

    protected array $testExtensionsToLoad = [
        'typo3_ai_mate',
        __DIR__.'/../Fixtures/Extensions/ordering_fixture',
    ];

    #[Test]
    public function reportsTheDanglingAndIgnoredReferencesOfTheFixture(): void
    {
        [$exitCode, $result] = $this->runCommand([]);

        self::assertSame(0, $exitCode);
        self::assertSame([
            ['kind' => 'middleware', 'scope' => 'frontend', 'identifier' => 'ordering-fixture/dangling', 'relation' => 'before', 'reference' => 'ordering-fixture/gone-before', 'reason' => 'no-match'],
            ['kind' => 'middleware', 'scope' => 'frontend', 'identifier' => 'ordering-fixture/dangling', 'relation' => 'after', 'reference' => 'ordering-fixture/gone-after', 'reason' => 'no-match'],
            ['kind' => 'middleware', 'scope' => 'frontend', 'identifier' => 'ordering-fixture/string', 'relation' => 'after', 'reference' => 'ordering-fixture/known', 'reason' => 'not-a-list'],
            ['kind' => 'listener', 'scope' => 'TYPO3\CMS\Core\Cache\Event\CacheWarmupEvent', 'identifier' => 'ordering-fixture/second', 'relation' => 'after', 'reference' => 'ordering-fixture/gone', 'reason' => 'no-match'],
        ], $this->fixtureFindings($result));
    }

    #[Test]
    public function strictModeExitsNonZeroWhenAFindingExists(): void
    {
        [$exitCode, $result] = $this->runCommand(['--strict' => true]);

        self::assertSame(1, $exitCode);
        self::assertCount(4, $this->fixtureFindings($result));
    }

    /**
     * @param array<string, mixed> $result
     *
     * @return list<array<string, string>>
     */
    private function fixtureFindings(array $result): array
    {
        return array_values(array_filter(
            $result['findings'],
            static fn (array $finding): bool => str_starts_with($finding['identifier'], 'ordering-fixture/'),
        ));
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function runCommand(array $input): array
    {
        $command = $this->get(CommandRegistry::class)->get('typo3-ai-mate:ordering:lint');
        $tester = new CommandTester($command);
        $exitCode = $tester->execute($input);

        $decoded = json_decode($tester->getDisplay(), true);
        self::assertIsArray($decoded, 'Command output is valid JSON.');

        return [$exitCode, $decoded];
    }
}
