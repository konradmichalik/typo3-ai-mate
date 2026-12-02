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
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

use function json_encode;

/**
 * RecordsWithheldColumnsTest.
 *
 * `typo3-records` must not return what `typo3-backend-log` and `typo3-scheduler`
 * withhold, nor `mfa` and `uc` of the user tables, the edited values of
 * `sys_history` or a file storage's driver configuration.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class RecordsWithheldColumnsTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = [
        'install',
        'scheduler',
    ];

    protected array $testExtensionsToLoad = [
        'typo3_ai_mate',
    ];

    #[Test]
    public function sysLogWithholdsUserIdIpAndLogDataInFullMode(): void
    {
        $this->importCSVDataSet(__DIR__.'/../Fixtures/sys_log_privacy.csv');

        [$exitCode, $result] = $this->runCommand(['table' => 'sys_log', '--format' => 'full']);

        self::assertSame(0, $exitCode);
        self::assertSame(3, $result['count']);
        foreach ($result['rows'] as $row) {
            self::assertSame('***', $row['userid']);
            self::assertSame('***', $row['IP']);
            self::assertSame('***', $row['workspace']);
            self::assertSame('***', $row['log_data']);
        }
        $output = json_encode($result, \JSON_THROW_ON_ERROR);
        foreach (['4711', '203.0.113.7', 'jane.roe', '198.51.100.24'] as $leak) {
            self::assertStringNotContainsString($leak, $output);
        }
        self::assertStringContainsString('typo3-backend-log', (string) $result['_hint']);
    }

    #[Test]
    public function sysLogWithholdsExplicitlyNamedColumns(): void
    {
        $this->importCSVDataSet(__DIR__.'/../Fixtures/sys_log_privacy.csv');

        [$exitCode, $result] = $this->runCommand(['table' => 'sys_log', '--uid' => '1', '--fields' => 'uid,userid,IP,log_data']);

        self::assertSame(0, $exitCode);
        self::assertSame(1, $result['rows'][0]['uid']);
        self::assertSame('***', $result['rows'][0]['userid']);
        self::assertSame('***', $result['rows'][0]['IP']);
        self::assertSame('***', $result['rows'][0]['log_data']);
    }

    #[Test]
    public function schedulerTaskWithholdsThePayloadColumns(): void
    {
        $payloadColumn = $this->isV14() ? 'parameters' : 'serialized_task_object';
        $this->getConnectionPool()->getConnectionForTable('tx_scheduler_task')->insert('tx_scheduler_task', [
            'uid' => 1,
            'crdate' => time(),
            'disable' => 0,
            'deleted' => 0,
            'description' => 'Export',
            'lastexecution_failure' => '',
            'lastexecution_context' => 'CLI',
            'serialized_executions' => 'fixture-executions-secret',
            $payloadColumn => 'fixture-payload-secret',
            ...($this->isV14() ? ['tasktype' => 'fixture:task'] : []),
        ]);

        [$exitCode, $result] = $this->runCommand(['table' => 'tx_scheduler_task', '--format' => 'full']);

        self::assertSame(0, $exitCode);
        self::assertSame(1, $result['count']);
        self::assertSame('Export', $result['rows'][0]['description']);
        self::assertSame('***', $result['rows'][0][$payloadColumn]);
        self::assertSame('***', $result['rows'][0]['serialized_executions']);
        self::assertStringNotContainsString('fixture-', json_encode($result['rows'], \JSON_THROW_ON_ERROR));
        self::assertStringContainsString('typo3-scheduler', (string) $result['_hint']);
    }

    #[Test]
    public function userTablesWithholdMfaAndUc(): void
    {
        $this->importCSVDataSet(__DIR__.'/../Fixtures/be_users_records.csv');

        [$exitCode, $result] = $this->runCommand(['table' => 'be_users', '--uid' => '1', '--fields' => 'uid,username,mfa,uc']);

        self::assertSame(0, $exitCode);
        self::assertSame('admin', $result['rows'][0]['username']);
        self::assertSame('***', $result['rows'][0]['mfa']);
        self::assertSame('***', $result['rows'][0]['uc']);
        $output = json_encode($result, \JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('fixture-mfa-secret', $output);
        self::assertStringNotContainsString('fixture-uc-1', $output);
    }

    #[Test]
    public function historyWithholdsTheEditedValues(): void
    {
        $this->getConnectionPool()->getConnectionForTable('sys_history')->insert('sys_history', [
            'uid' => 1,
            'tstamp' => time(),
            'actiontype' => 2,
            'tablename' => 'fe_users',
            'recuid' => 1,
            'userid' => 4711,
            'history_data' => '{"oldRecord":{"password":"fixture-history-hash"}}',
        ]);

        [$exitCode, $result] = $this->runCommand(['table' => 'sys_history', '--format' => 'full']);

        self::assertSame(0, $exitCode);
        self::assertSame('fe_users', $result['rows'][0]['tablename']);
        self::assertSame('***', $result['rows'][0]['history_data']);
        self::assertSame('***', $result['rows'][0]['userid']);
        $output = json_encode($result, \JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('fixture-history', $output);
        self::assertStringNotContainsString('4711', $output);
        self::assertStringContainsString('history_data', (string) $result['_hint']);
    }

    #[Test]
    public function fileStorageWithholdsTheDriverConfiguration(): void
    {
        $this->getConnectionPool()->getConnectionForTable('sys_file_storage')->insert('sys_file_storage', [
            'uid' => 1,
            'name' => 'Remote',
            'driver' => 'Local',
            'configuration' => '<T3FlexForms><data><field index="secret"><value>fixture-storage-secret</value></field></data></T3FlexForms>',
        ]);

        [$exitCode, $result] = $this->runCommand(['table' => 'sys_file_storage', '--uid' => '1', '--fields' => 'uid,name,configuration']);

        self::assertSame(0, $exitCode);
        self::assertSame('Remote', $result['rows'][0]['name']);
        self::assertSame('***', $result['rows'][0]['configuration']);
        self::assertStringNotContainsString('fixture-storage-secret', json_encode($result, \JSON_THROW_ON_ERROR));
    }

    private function isV14(): bool
    {
        return GeneralUtility::makeInstance(Typo3Version::class)->getMajorVersion() >= 14;
    }

    /**
     * @param array<string, string|bool> $input
     *
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function runCommand(array $input): array
    {
        $command = $this->get(CommandRegistry::class)->get('typo3-ai-mate:records:query');
        $tester = new CommandTester($command);
        $exitCode = $tester->execute($input);

        $decoded = json_decode($tester->getDisplay(), true);
        self::assertIsArray($decoded, 'Command output is valid JSON.');

        return [$exitCode, $decoded];
    }
}
