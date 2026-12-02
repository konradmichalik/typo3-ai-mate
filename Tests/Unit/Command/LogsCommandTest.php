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

use KonradMichalik\Ttt\Attribute\{FreezeTime, WithEnvironment};
use KonradMichalik\Ttt\Fixture\LogFixtures;
use KonradMichalik\Typo3AiMate\Command\LogsCommand;
use KonradMichalik\Typo3AiMate\Command\Support\LogFileReader;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Core\Environment;

use function count;
use function sprintf;
use function strlen;

/**
 * LogsCommandTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
#[WithEnvironment]
#[FreezeTime('now')]
final class LogsCommandTest extends TestCase
{
    private LogsCommand $command;

    protected function setUp(): void
    {
        $this->command = new LogsCommand();
    }

    #[Test]
    public function parseHeaderLineParsesTheRfc2822TimestampWithSpaces(): void
    {
        $line = 'Mon, 15 Jun 2026 16:16:25 +0200 [CRITICAL] request="8fb82b2090caa" component="TYPO3.CMS.Core.Error.DebugExceptionHandler": Core: Exception handler: boom';

        $entry = (new LogFileReader())->parseHeaderLine($line);

        self::assertNotNull($entry);
        self::assertSame('Mon, 15 Jun 2026 16:16:25 +0200', $entry['time']);
        self::assertSame('CRITICAL', $entry['level']);
        self::assertSame('TYPO3.CMS.Core.Error.DebugExceptionHandler', $entry['component']);
        self::assertSame('8fb82b2090caa', $entry['request_id']);
        self::assertSame('Core: Exception handler: boom', $entry['message']);
    }

    #[Test]
    public function entryReachesSinceAlwaysMatchesWithoutALowerBound(): void
    {
        self::assertTrue($this->command->entryReachesSince(['time' => '2020-01-01 00:00:00'], null));
    }

    #[Test]
    public function entryReachesSinceComparesTheTimestampAgainstTheBound(): void
    {
        $bound = strtotime('2024-01-01 00:00:00');

        self::assertTrue($this->command->entryReachesSince(['time' => '2024-06-01 12:00:00'], $bound));
        self::assertFalse($this->command->entryReachesSince(['time' => '2023-01-01 00:00:00'], $bound));
        self::assertFalse($this->command->entryReachesSince(['time' => 'not-a-date'], $bound));
    }

    #[Test]
    public function parseHeaderLineReturnsNullForNonHeaderLines(): void
    {
        self::assertNull((new LogFileReader())->parseHeaderLine('#0 /some/stack/trace/line.php(42): Foo->bar()'));
        self::assertNull((new LogFileReader())->parseHeaderLine(''));
    }

    #[Test]
    public function parseFileGroupsContinuationLinesIntoTheCurrentEntryTrace(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'typo3-ai-mate-log-');
        file_put_contents($file, implode("\n", [
            'Mon, 15 Jun 2026 16:16:25 +0200 [CRITICAL] request="abc" component="TYPO3.CMS.Core": Boom',
            '#0 /trace/line/one.php',
            '#1 /trace/line/two.php',
            'Mon, 15 Jun 2026 16:16:26 +0200 [INFO] request="def" component="TYPO3.CMS.Foo": Hello',
            '',
        ]));

        $entries = (new LogFileReader())->read($file)['entries'];
        @unlink($file);

        self::assertCount(2, $entries);
        self::assertSame('CRITICAL', $entries[0]['level']);
        $trace = $entries[0]['trace'] ?? null;
        self::assertIsString($trace);
        self::assertStringContainsString('#0 /trace/line/one.php', $trace);
        self::assertStringContainsString('#1 /trace/line/two.php', $trace);
        self::assertSame('Hello', $entries[1]['message']);
        self::assertArrayNotHasKey('trace', $entries[1]);
    }

    #[Test]
    public function readFileReplacesInvalidUtf8BytesInEveryLine(): void
    {
        $file = Environment::getVarPath().'/log/typo3_invalid.log';
        LogFixtures::write($file, [
            "Mon, 15 Jun 2026 16:16:25 +0200 [ERROR] request=\"abc\" component=\"TYPO3.CMS.Core\": Caf\xE9 broke",
            "#0 /trace/caf\xE9.php",
        ]);

        $entries = (new LogFileReader())->read($file)['entries'];

        self::assertCount(1, $entries);
        self::assertSame('Caf? broke', $entries[0]['message']);
        self::assertSame("#0 /trace/caf?.php\n", $entries[0]['trace']);
    }

    #[Test]
    public function executeReturnsAndRedactsAnEntryWithInvalidUtf8(): void
    {
        LogFixtures::write(Environment::getVarPath().'/log/typo3_test.log', [
            "Mon, 15 Jun 2026 16:16:25 +0200 [ERROR] request=\"abc\" component=\"TYPO3.CMS.Core\": Login of jane@example.com failed: caf\xE9",
        ]);

        $tester = new CommandTester($this->command);
        $tester->execute(['--format' => 'full']);

        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        $entries = $result['entries'];
        self::assertIsArray($entries);
        self::assertCount(1, $entries);
        $first = $entries[0];
        self::assertIsArray($first);
        self::assertSame('Login of [redacted-email] failed: caf?', $first['message']);
    }

    #[Test]
    public function readFileReturnsEmptyForUnreadableFile(): void
    {
        self::assertSame([], (new LogFileReader())->read('/does/not/exist.log')['entries']);
    }

    #[Test]
    public function parseFileCapsRunawayTraceAccumulation(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'typo3-ai-mate-log-');
        $lines = ['Mon, 15 Jun 2026 16:16:25 +0200 [ERROR] request="abc" component="TYPO3.CMS.Core": Boom'];
        for ($i = 0; $i < 200; ++$i) {
            $lines[] = str_repeat('x', 1000);
        }
        file_put_contents($file, implode("\n", [...$lines, '']));

        $entries = (new LogFileReader())->read($file)['entries'];
        @unlink($file);

        $trace = $entries[0]['trace'] ?? null;
        self::assertIsString($trace);
        // Bounded near the 64 KiB accumulation guard, far below the ~200 KiB input.
        self::assertGreaterThanOrEqual(65536, strlen($trace));
        self::assertLessThan(70000, strlen($trace));
    }

    #[Test]
    public function executeSkipsLogFilesModifiedBeforeTheSinceBound(): void
    {
        // A recent-looking entry that would pass the timestamp filter, but its
        // file's mtime predates --since by more than the slack, so the file is skipped.
        $recentEntryTime = date('D, d M Y H:i:s O');
        LogFixtures::write(Environment::getVarPath().'/log/typo3_stale.log', [
            $recentEntryTime.' [ERROR] request="old" component="TYPO3.CMS.Core": From a stale file',
        ]);
        touch(Environment::getVarPath().'/log/typo3_stale.log', time() - 100000);
        LogFixtures::write(Environment::getVarPath().'/log/typo3_fresh.log', [
            $recentEntryTime.' [ERROR] request="new" component="TYPO3.CMS.Core": From a fresh file',
        ]);

        $tester = new CommandTester($this->command);
        $tester->execute(['--since' => '1h']);

        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        $entries = $result['entries'];
        self::assertIsArray($entries);
        $messages = array_column($entries, 'message');
        self::assertContains('From a fresh file', $messages);
        self::assertNotContains('From a stale file', $messages);
    }

    #[Test]
    public function resolveMinSeverityMapsLevelNames(): void
    {
        self::assertSame(3, $this->command->resolveMinSeverity('error'));
        self::assertSame(0, $this->command->resolveMinSeverity('EMERGENCY'));
        self::assertNull($this->command->resolveMinSeverity(null));
        self::assertNull($this->command->resolveMinSeverity(''));
        self::assertNull($this->command->resolveMinSeverity('bogus'));
    }

    #[Test]
    public function entryMatchesAppliesSeverityComponentRequestAndQueryFilters(): void
    {
        $entry = [
            'level' => 'ERROR',
            'component' => 'TYPO3.CMS.Core.Error',
            'request_id' => 'abc123',
            'message' => 'Something failed badly',
        ];

        // No filters -> matches.
        self::assertTrue($this->command->entryMatches($entry, null, null, null, null));

        // Min severity ERROR (3): an ERROR (3) passes, but a stricter-than threshold of CRITICAL (2) rejects it.
        self::assertTrue($this->command->entryMatches($entry, 3, null, null, null));
        self::assertFalse($this->command->entryMatches($entry, 2, null, null, null));

        // Component substring.
        self::assertTrue($this->command->entryMatches($entry, null, 'Core', null, null));
        self::assertFalse($this->command->entryMatches($entry, null, 'Frontend', null, null));

        // Request id is matched exactly.
        self::assertTrue($this->command->entryMatches($entry, null, null, null, 'abc123'));
        self::assertFalse($this->command->entryMatches($entry, null, null, null, 'other'));

        // Query is a message substring.
        self::assertTrue($this->command->entryMatches($entry, null, null, 'failed', null));
        self::assertFalse($this->command->entryMatches($entry, null, null, 'success', null));
    }

    #[Test]
    public function readEntriesKeepsAFileWhoseMtimeLagsSlightlyBehindTheBound(): void
    {
        // Host and container clock skew can give a file written after the bound
        // an mtime just before it.
        $boundary = time();
        $file = Environment::getVarPath().'/log/typo3_skewed.log';
        LogFixtures::write($file, [
            date('D, d M Y H:i:s O', $boundary + 5).' [ERROR] request="skew" component="TYPO3.CMS.Core": Written during the render',
        ]);
        touch($file, $boundary - 120);

        $messages = array_column($this->command->readEntries($boundary)['entries'], 'message');

        self::assertContains('Written during the render', $messages);
    }

    #[Test]
    public function readEntriesParsesEveryLogFileInVarLog(): void
    {
        LogFixtures::write(Environment::getVarPath().'/log/typo3_test.log', [
            'Mon, 15 Jun 2026 16:16:25 +0200 [ERROR] request="a" component="TYPO3.CMS.Core": One',
        ]);
        LogFixtures::write(Environment::getVarPath().'/log/typo3_deprecations.log', [
            'Mon, 15 Jun 2026 16:16:26 +0200 [NOTICE] request="b" component="TYPO3.CMS.deprecations": Two',
        ]);

        $messages = array_column($this->command->readEntries()['entries'], 'message');

        self::assertContains('One', $messages);
        self::assertContains('Two', $messages);
    }

    #[Test]
    public function aggregateDeduplicatesByMessageCountsAndDropsTrace(): void
    {
        $summaries = $this->command->aggregate([
            ['message' => 'Boom', 'level' => 'ERROR', 'component' => 'TYPO3.CMS.Core', 'time' => 'T1', 'request_id' => 'r1', 'trace' => '#0 a'],
            ['message' => 'Other', 'level' => 'WARNING', 'component' => 'TYPO3.CMS.Foo', 'time' => 'T2', 'request_id' => 'r2'],
            ['message' => 'Boom', 'level' => 'ERROR', 'component' => 'TYPO3.CMS.Core', 'time' => 'T3', 'request_id' => 'r3'],
        ]);

        self::assertSame('Boom', $summaries[0]['message']);
        self::assertSame(2, $summaries[0]['count']);
        self::assertSame('T3', $summaries[0]['lastSeen']);
        self::assertSame('r1', $summaries[0]['exampleRequestId']);
        self::assertSame('ERROR', $summaries[0]['level']);
        self::assertArrayNotHasKey('trace', $summaries[0]);
    }

    #[Test]
    public function aggregateCapsLongMessageBodiesAndMergesNearIdenticalOnes(): void
    {
        $long = 'Exception: '.str_repeat('x', 5000);
        $summaries = $this->command->aggregate([
            ['message' => $long.' AAA', 'level' => 'ERROR', 'component' => 'TYPO3.CMS.Core', 'time' => 'T1', 'request_id' => 'r1'],
            ['message' => $long.' BBB', 'level' => 'ERROR', 'component' => 'TYPO3.CMS.Core', 'time' => 'T2', 'request_id' => 'r2'],
        ]);

        // Both share the same 2000-char prefix once capped → one merged entry.
        self::assertCount(1, $summaries);
        self::assertSame(2, $summaries[0]['count']);
        self::assertLessThan(mb_strlen($long), mb_strlen($summaries[0]['message']));
        self::assertStringEndsWith('…[truncated]', $summaries[0]['message']);
    }

    #[Test]
    public function executeReturnsSummaryByDefault(): void
    {
        LogFixtures::write(Environment::getVarPath().'/log/typo3_test.log', [
            'Mon, 15 Jun 2026 16:16:25 +0200 [ERROR] request="abc" component="TYPO3.CMS.Core": First failure',
            'Mon, 15 Jun 2026 16:16:26 +0200 [ERROR] request="def" component="TYPO3.CMS.Core": First failure',
            'Mon, 15 Jun 2026 16:16:27 +0200 [INFO] request="ghi" component="TYPO3.CMS.Foo": Just info',
        ]);

        $tester = new CommandTester($this->command);
        $exitCode = $tester->execute(['--level' => 'error']);

        self::assertSame(0, $exitCode);
        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        self::assertSame('summary', $result['mode']);
        self::assertSame(2, $result['totalMatched']);
        self::assertSame(1, $result['distinct']);
        $entries = $result['entries'];
        self::assertIsArray($entries);
        self::assertCount(1, $entries);
        $first = $entries[0];
        self::assertIsArray($first);
        self::assertSame('First failure', $first['message']);
        self::assertSame(2, $first['count']);
    }

    #[Test]
    public function executeFullFormatAppliesTheMostRecentLimit(): void
    {
        LogFixtures::write(Environment::getVarPath().'/log/typo3_test.log', [
            'Mon, 15 Jun 2026 16:16:25 +0200 [INFO] request="a" component="TYPO3.CMS.Core": One',
            'Mon, 15 Jun 2026 16:16:26 +0200 [INFO] request="b" component="TYPO3.CMS.Core": Two',
            'Mon, 15 Jun 2026 16:16:27 +0200 [INFO] request="c" component="TYPO3.CMS.Core": Three',
        ]);

        $tester = new CommandTester($this->command);
        $tester->execute(['--format' => 'full', '--limit' => '1']);

        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        self::assertSame('full', $result['mode']);
        self::assertSame(3, $result['totalMatched']);
        $entries = $result['entries'];
        self::assertIsArray($entries);
        self::assertCount(1, $entries);
        $first = $entries[0];
        self::assertIsArray($first);
        self::assertSame('Three', $first['message']);
    }

    #[Test]
    public function executeFullFormatKeepsTheNewestEntriesAcrossFilesByTimestamp(): void
    {
        LogFixtures::write(Environment::getVarPath().'/log/typo3_abc123.log', [
            'Mon, 15 Jun 2026 12:00:00 +0200 [ERROR] request="a" component="TYPO3.CMS.Core": Newer error',
            'Mon, 15 Jun 2026 12:00:01 +0200 [ERROR] request="b" component="TYPO3.CMS.Core": Newest error',
        ]);
        LogFixtures::write(Environment::getVarPath().'/log/typo3_deprecations_abc123.log', [
            'Mon, 15 Jun 2026 09:00:00 +0200 [NOTICE] request="c" component="TYPO3.CMS.deprecations": Old deprecation',
            'Mon, 15 Jun 2026 09:00:01 +0200 [NOTICE] request="d" component="TYPO3.CMS.deprecations": Older deprecation',
        ]);

        $tester = new CommandTester($this->command);
        $tester->execute(['--format' => 'full', '--limit' => '2']);

        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        $entries = $result['entries'];
        self::assertIsArray($entries);
        self::assertSame(['Newer error', 'Newest error'], array_column($entries, 'message'));
    }

    #[Test]
    public function executeFullFormatTruncatesLongTraces(): void
    {
        $longTrace = str_repeat('#0 /very/long/stack/frame.php ', 200);
        LogFixtures::write(Environment::getVarPath().'/log/typo3_test.log', array_merge(
            ['Mon, 15 Jun 2026 16:16:25 +0200 [ERROR] request="abc" component="TYPO3.CMS.Core": Boom'],
            [$longTrace],
        ));

        $tester = new CommandTester($this->command);
        $tester->execute(['--format' => 'full', '--trace-limit' => '50']);

        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        $entries = $result['entries'];
        self::assertIsArray($entries);
        $first = $entries[0];
        self::assertIsArray($first);
        $trace = $first['trace'];
        self::assertIsString($trace);
        self::assertStringEndsWith('…[truncated]', $trace);
        self::assertLessThan(mb_strlen($longTrace), mb_strlen($trace));
    }

    #[Test]
    public function readFileReturnsTheWholeSmallFileUnflagged(): void
    {
        $file = Environment::getVarPath().'/log/typo3_small.log';
        LogFixtures::write($file, [
            'Mon, 15 Jun 2026 16:16:25 +0200 [ERROR] request="a" component="TYPO3.CMS.Core": One',
            'Mon, 15 Jun 2026 16:16:26 +0200 [ERROR] request="b" component="TYPO3.CMS.Core": Two',
        ]);

        $result = (new LogFileReader())->read($file);

        self::assertFalse($result['truncated']);
        self::assertSame(['One', 'Two'], array_column($result['entries'], 'message'));
    }

    #[Test]
    public function readFileStartsAtTheFirstCompleteEntryOfTheTailWindowAndFlagsIt(): void
    {
        $file = Environment::getVarPath().'/log/typo3_big.log';
        LogFixtures::write($file, $this->oversizedLogLines());

        $result = (new LogFileReader())->read($file);

        self::assertTrue($result['truncated']);
        $messages = array_column($result['entries'], 'message');
        self::assertNotContains('Oldest entry outside the window', $messages);
        self::assertSame('Newest entry inside the window', end($messages));
        // The cut may land mid-line: the partial first line must not become an entry.
        foreach ($result['entries'] as $entry) {
            self::assertIsString($entry['message']);
            self::assertMatchesRegularExpression('/^(Filler entry \d+ x+|Newest entry inside the window)$/', $entry['message']);
        }
        self::assertLessThan(12000, count($messages));
    }

    #[Test]
    public function executeFlagsATruncatedWindowAndOmitsTheFlagForSmallLogs(): void
    {
        LogFixtures::write(Environment::getVarPath().'/log/typo3_small.log', [
            'Mon, 15 Jun 2026 16:16:25 +0200 [ERROR] request="a" component="TYPO3.CMS.Core": One',
        ]);
        $small = new CommandTester($this->command);
        $small->execute([]);
        $smallResult = json_decode($small->getDisplay(), true);
        self::assertIsArray($smallResult);
        self::assertArrayNotHasKey('_truncated', $smallResult);

        LogFixtures::write(Environment::getVarPath().'/log/typo3_big.log', $this->oversizedLogLines());
        $big = new CommandTester(new LogsCommand());
        $big->execute(['--query' => 'entry']);
        $bigResult = json_decode($big->getDisplay(), true);
        self::assertIsArray($bigResult);
        self::assertTrue($bigResult['_truncated']);
    }

    #[Test]
    public function readEntriesSkipsFilesOlderThanTheSinceBound(): void
    {
        LogFixtures::write(Environment::getVarPath().'/log/typo3_stale.log', [
            'Mon, 15 Jun 2026 16:16:25 +0200 [ERROR] request="a" component="TYPO3.CMS.Core": Stale',
        ]);
        touch(Environment::getVarPath().'/log/typo3_stale.log', time() - 100000);
        LogFixtures::write(Environment::getVarPath().'/log/typo3_fresh.log', [
            'Mon, 15 Jun 2026 16:16:26 +0200 [ERROR] request="b" component="TYPO3.CMS.Core": Fresh',
        ]);

        $messages = array_column($this->command->readEntries(time() - 3600)['entries'], 'message');

        self::assertSame(['Fresh'], $messages);
        $everything = array_column($this->command->readEntries()['entries'], 'message');
        sort($everything);
        self::assertSame(['Fresh', 'Stale'], $everything);
    }

    #[Test]
    public function readEntriesSkipsAFileUntouchedForLongerThanTheSlack(): void
    {
        $boundary = time();
        $file = Environment::getVarPath().'/log/typo3_idle.log';
        LogFixtures::write($file, [
            date('D, d M Y H:i:s O', $boundary + 5).' [ERROR] request="idle" component="TYPO3.CMS.Core": Behind an old mtime',
        ]);
        touch($file, $boundary - 3601);

        self::assertSame([], $this->command->readEntries($boundary)['entries']);
    }

    #[Test]
    public function readEntriesIgnoresACutThatOnlyDroppedLinesOlderThanTheBound(): void
    {
        LogFixtures::write(Environment::getVarPath().'/log/typo3_big.log', $this->oversizedLogLines());

        self::assertFalse($this->command->readEntries(time())['truncated']);
        self::assertTrue($this->command->readEntries(strtotime('2026-06-15 08:00:00 +0200'))['truncated']);
    }

    #[Test]
    public function readEntriesReportsWhetherAnyFileWasCut(): void
    {
        LogFixtures::write(Environment::getVarPath().'/log/typo3_small.log', [
            'Mon, 15 Jun 2026 16:16:25 +0200 [ERROR] request="a" component="TYPO3.CMS.Core": One',
        ]);
        self::assertFalse($this->command->readEntries()['truncated']);

        LogFixtures::write(Environment::getVarPath().'/log/typo3_big.log', $this->oversizedLogLines());
        self::assertTrue($this->command->readEntries()['truncated']);
    }

    /**
     * Roughly 1.3 MB: an oldest entry, filler, and a newest entry.
     *
     * @return list<string>
     */
    private function oversizedLogLines(): array
    {
        $lines = ['Mon, 15 Jun 2026 10:00:00 +0200 [ERROR] request="old" component="TYPO3.CMS.Core": Oldest entry outside the window'];
        for ($i = 0; $i < 12000; ++$i) {
            $lines[] = sprintf('Mon, 15 Jun 2026 11:00:00 +0200 [ERROR] request="f%d" component="TYPO3.CMS.Core": Filler entry %d %s', $i, $i, str_repeat('x', 40));
        }
        $lines[] = 'Mon, 15 Jun 2026 12:00:00 +0200 [ERROR] request="new" component="TYPO3.CMS.Core": Newest entry inside the window';

        return $lines;
    }
}
