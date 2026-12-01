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

namespace KonradMichalik\Typo3AiMate\Tests\Unit\Command;

use KonradMichalik\Ttt\Attribute\WithEnvironment;
use KonradMichalik\Ttt\Fixture\LogFixtures;
use KonradMichalik\Typo3AiMate\Command\LastErrorCommand;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Core\Environment;

use function count;
use function sprintf;

/**
 * LastErrorCommandTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
#[WithEnvironment]
final class LastErrorCommandTest extends TestCase
{
    #[Test]
    public function returnsTheNewestErrorAcrossLogFilesWithItsRequestId(): void
    {
        $log = Environment::getVarPath().'/log';
        LogFixtures::write($log.'/typo3_a.log', [
            'Mon, 15 Jun 2026 16:00:00 +0200 [ERROR] request="old" component="TYPO3.CMS.Core": Old failure',
            'Mon, 15 Jun 2026 16:30:00 +0200 [WARNING] request="warn" component="TYPO3.CMS.Core": Just a warning',
        ]);
        LogFixtures::write($log.'/typo3_b.log', [
            'Mon, 15 Jun 2026 16:20:00 +0200 [CRITICAL] request="new" component="TYPO3.CMS.Core": Newest failure',
            '#0 /trace/one.php(1): boom()',
        ]);

        $result = $this->runCommand([]);

        self::assertTrue($result['found']);
        self::assertSame('Newest failure', $result['message']);
        self::assertSame('new', $result['request_id']);
        self::assertSame(['#0 /trace/one.php(1): boom()'], $result['frames']);
    }

    #[Test]
    public function reportsFoundFalseWhenThereIsNoErrorEntry(): void
    {
        LogFixtures::write(Environment::getVarPath().'/log/typo3_a.log', [
            'Mon, 15 Jun 2026 16:30:00 +0200 [WARNING] request="warn" component="TYPO3.CMS.Core": Just a warning',
        ]);

        self::assertSame(['found' => false], $this->runCommand([]));
    }

    #[Test]
    public function reportsFoundFalseWithoutAnyLogFile(): void
    {
        self::assertSame(['found' => false], $this->runCommand([]));
    }

    #[Test]
    public function fullReturnsTheWholeTrace(): void
    {
        $lines = ['Mon, 15 Jun 2026 16:00:00 +0200 [ERROR] request="r" component="TYPO3.CMS.Core": Boom'];
        for ($i = 0; $i < 8; ++$i) {
            $lines[] = sprintf('#%d /f%d.php(1): call()', $i, $i);
        }
        LogFixtures::write(Environment::getVarPath().'/log/typo3_a.log', $lines);

        self::assertSame(5, $this->frameCount([]));
        self::assertSame(8, $this->frameCount(['--full' => true]));
    }

    /**
     * @param array<string, mixed> $input
     */
    private function frameCount(array $input): int
    {
        $frames = $this->runCommand($input)['frames'] ?? null;
        self::assertIsArray($frames);

        return count($frames);
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     */
    private function runCommand(array $input): array
    {
        $tester = new CommandTester(new LastErrorCommand());
        self::assertSame(0, $tester->execute($input));
        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);

        return $result;
    }
}
