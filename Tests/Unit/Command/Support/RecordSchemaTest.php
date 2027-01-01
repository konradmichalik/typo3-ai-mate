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

namespace KonradMichalik\Typo3AiMate\Tests\Unit\Command\Support;

use InvalidArgumentException;
use KonradMichalik\Typo3AiMate\Command\Support\RecordSchema;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * RecordSchemaTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class RecordSchemaTest extends TestCase
{
    private const array COLUMNS = ['uid', 'pid', 'header', 'CType', 'bodytext', 'hidden', 'deleted', 'starttime', 'endtime', 'fe_group', 'tstamp', 'sorting'];

    private const array CTRL = [
        'label' => 'header',
        'type' => 'CType',
        'sortby' => 'sorting',
        'tstamp' => 'tstamp',
        'delete' => 'deleted',
        'enablecolumns' => [
            'disabled' => 'hidden',
            'starttime' => 'starttime',
            'endtime' => 'endtime',
            'fe_group' => 'fe_group',
        ],
    ];

    #[Test]
    public function compactFieldsCollectsLabelTypeEnableAndTimestampColumns(): void
    {
        $enable = RecordSchema::enableColumns(self::CTRL, self::COLUMNS);
        $delete = RecordSchema::deleteField(self::CTRL, self::COLUMNS);

        $fields = RecordSchema::compactFields(self::CTRL, self::COLUMNS, $enable, $delete);

        self::assertSame(['uid', 'pid', 'header', 'CType', 'hidden', 'starttime', 'endtime', 'fe_group', 'deleted', 'tstamp'], $fields);
        self::assertNotContains('bodytext', $fields);
    }

    #[Test]
    public function withoutBookkeepingDropsDiffsourceAndVersioningColumns(): void
    {
        self::assertSame(
            ['uid', 'header'],
            RecordSchema::withoutBookkeeping(['uid', 'l18n_diffsource', 'header', 't3ver_wsid', 't3ver_state']),
        );
    }

    #[Test]
    public function compactFieldsFallsBackToFirstColumnsForNonTcaTable(): void
    {
        $columns = ['id', 'value', 'created'];

        self::assertSame($columns, RecordSchema::compactFields([], $columns, [], null));
    }

    #[Test]
    public function orderByPrefersExplicitInputThenSortbyThenUid(): void
    {
        self::assertSame(['header', 'DESC'], RecordSchema::orderBy('header:desc', self::COLUMNS, self::CTRL));
        self::assertSame(['sorting', 'ASC'], RecordSchema::orderBy(null, self::COLUMNS, self::CTRL));
        self::assertSame(['uid', 'ASC'], RecordSchema::orderBy(null, ['uid', 'value'], []));
        self::assertSame([null, 'ASC'], RecordSchema::orderBy(null, ['value'], []));
    }

    #[Test]
    public function orderByRejectsAnUnknownExplicitField(): void
    {
        $this->expectException(InvalidArgumentException::class);
        RecordSchema::orderBy('ghost', self::COLUMNS, self::CTRL);
    }

    #[Test]
    public function sensitiveColumnsMatchesSecretNamesAndPasswordTcaType(): void
    {
        $tcaColumns = [
            'secret_token' => ['config' => ['type' => 'password']],
            'username' => ['config' => ['type' => 'input']],
        ];
        $columns = ['uid', 'username', 'password', 'secret_token'];

        self::assertSame(['password', 'secret_token'], RecordSchema::sensitiveColumns($tcaColumns, $columns));
        self::assertSame([], RecordSchema::sensitiveColumns([], ['uid', 'username']));
    }

    #[Test]
    public function piiColumnsMasksPersonalDataOfUserTablesButKeepsUsername(): void
    {
        $columns = ['uid', 'username', 'email', 'first_name', 'last_name', 'city', 'header'];

        self::assertSame(
            ['email', 'first_name', 'last_name', 'city'],
            RecordSchema::piiColumns('fe_users', $columns),
        );
        self::assertNotContains('username', RecordSchema::piiColumns('fe_users', $columns));
    }

    #[Test]
    public function piiColumnsIsEmptyForNonUserTables(): void
    {
        self::assertSame([], RecordSchema::piiColumns('tt_content', ['uid', 'email', 'header']));
    }

    #[Test]
    public function sensitiveColumnsMatchesSecretNamePatternsWithoutTca(): void
    {
        $columns = ['uid', 'api_key', 'access_token', 'client_secret', 'private_key', 'passwd', 'credentials', 'header'];

        self::assertSame(
            ['api_key', 'access_token', 'client_secret', 'private_key', 'passwd', 'credentials'],
            RecordSchema::sensitiveColumns([], $columns),
        );
    }

    #[Test]
    public function sensitiveColumnsDoesNotFlagOrdinaryColumns(): void
    {
        $columns = ['uid', 'pid', 'header', 'bodytext', 'sorting', 'CType', 'tstamp'];

        self::assertSame([], RecordSchema::sensitiveColumns([], $columns));
    }

    #[Test]
    public function redactColumnsAlsoCoversTheDiffsourceBlobWhenTheTableHasSomethingToProtect(): void
    {
        // l18n_diffsource carries a copy of the source row, so it hands back in
        // clear text what redacting the column itself prevents.
        $tcaColumns = ['secret_token' => ['config' => ['type' => 'password']]];
        $columns = ['uid', 'header', 'secret_token', 'l18n_diffsource'];

        self::assertSame(
            ['secret_token', 'l18n_diffsource'],
            RecordSchema::redactColumns($tcaColumns, 'tx_myext_thing', $columns),
        );
    }

    #[Test]
    public function redactColumnsLeavesTheDiffsourceBlobReadableWithoutSensitiveColumns(): void
    {
        self::assertSame(
            [],
            RecordSchema::redactColumns([], 'tt_content', ['uid', 'header', 'l18n_diffsource']),
        );
    }

    #[Test]
    public function redactColumnsCoversPasswordsAndPersonalDataOfUserTables(): void
    {
        // Characterization: the existing guarantee stays as it is.
        $columns = ['uid', 'username', 'password', 'email', 'realname', 'header'];

        self::assertSame(
            ['password', 'email', 'realname'],
            RecordSchema::redactColumns([], 'be_users', $columns),
        );
    }

    #[Test]
    public function redactColumnsWithholdsWhatTheSysLogToolWithholds(): void
    {
        $columns = ['uid', 'tstamp', 'userid', 'IP', 'workspace', 'log_data', 'data', 'details', 'tablename'];

        self::assertSame(
            ['userid', 'IP', 'workspace', 'log_data', 'data'],
            RecordSchema::redactColumns([], 'sys_log', $columns),
        );
    }

    #[Test]
    public function redactColumnsWithholdsTheSchedulerTaskPayload(): void
    {
        $columns = ['uid', 'description', 'serialized_task_object', 'serialized_executions', 'parameters', 'execution_details', 'tasktype'];

        self::assertSame(
            ['serialized_task_object', 'serialized_executions', 'parameters'],
            RecordSchema::redactColumns([], 'tx_scheduler_task', $columns),
        );
    }

    #[Test]
    public function redactColumnsWithholdsMfaAndUcOfUserTables(): void
    {
        $columns = ['uid', 'username', 'mfa', 'uc'];

        self::assertSame(['mfa', 'uc'], RecordSchema::redactColumns([], 'be_users', $columns));
        self::assertSame(['mfa', 'uc'], RecordSchema::redactColumns([], 'fe_users', $columns));
    }

    #[Test]
    public function redactColumnsWithholdsTheFrontendPasswordResetHash(): void
    {
        self::assertSame(
            ['felogin_forgotHash'],
            RecordSchema::redactColumns([], 'fe_users', ['uid', 'username', 'felogin_forgotHash']),
        );
    }

    #[Test]
    public function redactColumnsWithholdsTheBackendUserProfileSettings(): void
    {
        self::assertSame(['user_settings'], RecordSchema::redactColumns([], 'be_users', ['uid', 'username', 'user_settings']));
    }

    #[Test]
    public function redactColumnsWithholdsTheHistoryDataAndAuthorOfEveryEdit(): void
    {
        self::assertSame(
            ['userid', 'originaluserid', 'history_data'],
            RecordSchema::redactColumns([], 'sys_history', ['uid', 'tstamp', 'userid', 'originaluserid', 'tablename', 'recuid', 'history_data']),
        );
    }

    #[Test]
    public function redactColumnsWithholdsTheFileStorageDriverConfiguration(): void
    {
        self::assertSame(
            ['configuration'],
            RecordSchema::redactColumns([], 'sys_file_storage', ['uid', 'name', 'driver', 'configuration']),
        );
    }

    #[Test]
    public function redactColumnsWithholdsTheRegistryValues(): void
    {
        self::assertSame(
            ['entry_value'],
            RecordSchema::redactColumns([], 'sys_registry', ['uid', 'entry_namespace', 'entry_value']),
        );
    }

    #[Test]
    public function redactColumnsKeepsCoreIdentifierColumnsNamedKeyReadable(): void
    {
        self::assertSame(
            ['entry_value'],
            RecordSchema::redactColumns([], 'sys_registry', ['uid', 'entry_namespace', 'entry_key', 'entry_value']),
        );
        self::assertSame([], RecordSchema::redactColumns([], 'SYS_REFINDEX', ['hash', 'tablename', 'SOFTREF_KEY', 'ref_string']));
    }

    #[Test]
    public function redactColumnsStillMasksSecretNamesOutsideTheIdentifierExemption(): void
    {
        self::assertSame(
            ['entry_key', 'softref_key'],
            RecordSchema::redactColumns([], 'tx_myext_thing', ['uid', 'entry_key', 'softref_key']),
        );
        self::assertSame(
            ['licenseKey', 'apiKey', 'encryptionKey'],
            RecordSchema::redactColumns([], 'sys_registry', ['uid', 'entry_key', 'licenseKey', 'apiKey', 'encryptionKey']),
        );
    }

    #[Test]
    public function withheldColumnsMatchTableAndColumnCaseInsensitively(): void
    {
        self::assertSame(['IP', 'USERID'], RecordSchema::redactColumns([], 'SYS_LOG', ['uid', 'IP', 'USERID']));
    }

    #[Test]
    public function withheldColumnsAreEmptyForOtherTables(): void
    {
        self::assertSame([], RecordSchema::redactColumns([], 'tt_content', ['uid', 'userid', 'IP', 'parameters', 'uc']));
    }

    #[Test]
    public function redactColumnsAlsoCoversTheDiffsourceBlobOfAWithheldTable(): void
    {
        self::assertSame(
            ['uc', 'l18n_diffsource'],
            RecordSchema::redactColumns([], 'be_users', ['uid', 'uc', 'l18n_diffsource']),
        );
    }

    #[Test]
    public function withheldHintPointsAtTheDedicatedTool(): void
    {
        self::assertSame(
            'Withheld and shown as ***: userid, IP. typo3-backend-log reports this table without them.',
            RecordSchema::withheldHint('sys_log', ['uid', 'userid', 'IP', 'details']),
        );
        self::assertStringContainsString('typo3-scheduler', (string) RecordSchema::withheldHint('tx_scheduler_task', ['uid', 'parameters']));
        self::assertSame('Withheld and shown as ***: mfa, uc.', RecordSchema::withheldHint('be_users', ['uid', 'mfa', 'uc']));
        self::assertSame('Withheld and shown as ***: history_data.', RecordSchema::withheldHint('sys_history', ['uid', 'history_data']));
        self::assertSame('Withheld and shown as ***: configuration.', RecordSchema::withheldHint('sys_file_storage', ['uid', 'configuration']));
        self::assertNull(RecordSchema::withheldHint('tt_content', ['uid', 'userid']));
    }

    #[Test]
    public function withheldHintIsAbsentWhenNoWithheldColumnIsSelected(): void
    {
        self::assertNull(RecordSchema::withheldHint('sys_log', ['uid', 'tstamp', 'details']));
    }

    #[Test]
    public function isBlockedTableRejectsSessionStorage(): void
    {
        self::assertTrue(RecordSchema::isBlockedTable('be_sessions'));
        self::assertTrue(RecordSchema::isBlockedTable('fe_sessions'));
        self::assertTrue(RecordSchema::isBlockedTable('FE_SESSIONS'));
        self::assertTrue(RecordSchema::isBlockedTable('tx_myext_sessions'));
        self::assertFalse(RecordSchema::isBlockedTable('tt_content'));
        self::assertFalse(RecordSchema::isBlockedTable('fe_users'));
    }
}
