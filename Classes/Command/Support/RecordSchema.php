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

namespace KonradMichalik\Typo3AiMate\Command\Support;

use InvalidArgumentException;
use KonradMichalik\Typo3AiMate\Support\{Cast, KeyPolicy};

use function array_slice;
use function implode;
use function in_array;
use function is_string;
use function sprintf;

/**
 * RecordSchema.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class RecordSchema
{
    /**
     * User tables whose personal-data columns are masked by default, so GDPR-
     * relevant fields never reach the AI client.
     */
    private const array PII_TABLES = ['fe_users', 'be_users'];

    /**
     * Personal-data columns of the user tables (matched case-insensitively).
     * Deliberately excludes `username` so records stay identifiable for debugging.
     */
    private const array PII_COLUMNS = ['email', 'name', 'first_name', 'middle_name', 'last_name', 'realname', 'address', 'city', 'zip', 'country', 'telephone', 'fax', 'title', 'company', 'www', 'image'];

    /**
     * Columns withheld per table. For `sys_log` and `tx_scheduler_task` a
     * dedicated tool already keeps them out of its output, so `typo3-records`
     * must not hand them out instead. The others hold credentials, tokens or
     * copies of user data, as noted per entry. Table and column names are
     * matched case-insensitively.
     */
    private const array WITHHELD_COLUMNS = [
        'sys_log' => ['userid', 'ip', 'workspace', 'log_data', 'data'],
        // v14 `execution_details` (interval, cron, start) is schedule config
        // without a payload and stays readable; unverified against core SQL.
        'tx_scheduler_task' => ['serialized_task_object', 'serialized_executions', 'parameters'],
        // MFA configuration and serialized settings; v14 `user_settings` is the
        // JSON copy of the profile part of `uc`.
        'be_users' => ['mfa', 'uc', 'user_settings'],
        'fe_users' => ['mfa', 'uc', 'felogin_forgothash'],
        // Before and after values of every edit, `be_users` and `fe_users`
        // included, and who made it, as `sys_log` withholds it.
        'sys_history' => ['userid', 'originaluserid', 'history_data'],
        // Driver FlexForm, where remote FAL drivers keep their access keys.
        'sys_file_storage' => ['configuration'],
        // Core keeps each backend user's form protection token here between logins.
        'sys_registry' => ['entry_value'],
    ];

    /**
     * Core columns that {@see KeyPolicy} flags by their "key" suffix but that
     * name a row, not a secret. Scoped to their table, so an extension column of
     * the same name stays masked. The registry value is withheld above.
     */
    private const array IDENTIFIER_COLUMNS = [
        'sys_registry' => ['entry_key'],
        'sys_refindex' => ['softref_key'],
    ];

    private const array DEDICATED_TOOLS = [
        'sys_log' => 'typo3-backend-log',
        'tx_scheduler_task' => 'typo3-scheduler',
    ];

    /**
     * Tables never exposed regardless of column selection: raw session rows hold
     * live session identifiers (be_sessions.ses_id is a valid backend session),
     * so returning them would enable session hijacking if the value reaches an
     * AI conversation log. Matched case-insensitively.
     */
    private const array BLOCKED_TABLES = ['be_sessions', 'fe_sessions'];
    private const string BLOCKED_TABLE_SUFFIX = '_sessions';

    /**
     * Bookkeeping columns that carry no answer to any question a caller asks a
     * record for: `l18n_diffsource` ships the whole translated row again as an
     * escaped JSON blob, and the workspace columns describe versioning state.
     * Left out of a full selection unless asked for by name.
     */
    private const array BOOKKEEPING_COLUMNS = ['l18n_diffsource'];
    private const string BOOKKEEPING_PREFIX = 't3ver_';

    /**
     * Whether a table must not be queried at all (session storage).
     */
    public static function isBlockedTable(string $table): bool
    {
        $table = strtolower(trim($table));

        return in_array($table, self::BLOCKED_TABLES, true) || str_ends_with($table, self::BLOCKED_TABLE_SUFFIX);
    }

    /**
     * Personal-data columns to redact for a given table (empty for non-user
     * tables).
     *
     * @param list<string> $columns
     *
     * @return list<string>
     */
    public static function piiColumns(string $table, array $columns): array
    {
        if (!in_array(strtolower($table), self::PII_TABLES, true)) {
            return [];
        }

        $pii = [];
        foreach ($columns as $column) {
            if (in_array(strtolower($column), self::PII_COLUMNS, true)) {
                $pii[] = $column;
            }
        }

        return $pii;
    }

    /**
     * Names the selected columns that come back as `***`, and the tool that
     * reports the table without them. Null when none of them was selected.
     *
     * @param list<string> $selectFields
     */
    public static function withheldHint(string $table, array $selectFields): ?string
    {
        $withheld = self::withheldColumns($table, $selectFields);
        if ([] === $withheld) {
            return null;
        }

        $hint = sprintf('Withheld and shown as ***: %s.', implode(', ', $withheld));
        $tool = self::DEDICATED_TOOLS[strtolower($table)] ?? null;

        return null === $tool ? $hint : sprintf('%s %s reports this table without them.', $hint, $tool);
    }

    /**
     * Columns whose value must be redacted: any column whose name matches a
     * secret pattern plus any column declared as a `password` TCA type.
     *
     * @param array<mixed> $tcaColumns the TCA `columns` section of the table
     * @param list<string> $columns
     *
     * @return list<string>
     */
    public static function sensitiveColumns(array $tcaColumns, array $columns): array
    {
        $sensitive = [];
        foreach ($columns as $column) {
            $config = Cast::array(Cast::array($tcaColumns[$column] ?? null)['config'] ?? null);
            if (KeyPolicy::isSensitive($column) || 'password' === Cast::string($config['type'] ?? '')) {
                $sensitive[] = $column;
            }
        }

        return $sensitive;
    }

    /**
     * Every column a row must not carry in clear text. Beyond the sensitive and
     * personal ones themselves, this covers the bookkeeping blob: it holds a
     * copy of the whole source row, so naming it in `fields` would hand back
     * exactly what redacting the column prevents. A table with nothing to
     * protect keeps the blob readable, because there it is a debugging aid.
     *
     * @param array<mixed> $tcaColumns the TCA `columns` section of the table
     * @param list<string> $columns
     *
     * @return list<string>
     */
    public static function redactColumns(array $tcaColumns, string $table, array $columns): array
    {
        $redact = array_values(array_unique([
            ...self::withoutIdentifiers($table, self::sensitiveColumns($tcaColumns, $columns)),
            ...self::piiColumns($table, $columns),
            ...self::withheldColumns($table, $columns),
        ]));
        $blobs = array_filter($columns, static fn (string $column): bool => in_array(strtolower($column), self::BOOKKEEPING_COLUMNS, true));

        return [] === $redact ? [] : array_values(array_unique([...$redact, ...$blobs]));
    }

    /**
     * @param list<string> $columns
     *
     * @return list<string>
     */
    public static function withoutBookkeeping(array $columns): array
    {
        return array_values(array_filter($columns, static fn (string $column): bool => !in_array(strtolower($column), self::BOOKKEEPING_COLUMNS, true)
            && !str_starts_with(strtolower($column), self::BOOKKEEPING_PREFIX)));
    }

    /**
     * @param array<mixed>          $ctrl
     * @param list<string>          $columns
     * @param array<string, string> $enableColumns
     *
     * @return list<string>
     */
    public static function compactFields(array $ctrl, array $columns, array $enableColumns, ?string $deleteField): array
    {
        $candidates = ['uid', 'pid'];
        foreach (['label', 'label_alt', 'type'] as $key) {
            $candidates[] = self::firstPlainColumn(Cast::string($ctrl[$key] ?? ''));
        }
        foreach ($enableColumns as $column) {
            $candidates[] = $column;
        }
        if (null !== $deleteField) {
            $candidates[] = $deleteField;
        }
        foreach (['tstamp', 'crdate'] as $key) {
            $candidates[] = Cast::string($ctrl[$key] ?? '');
        }

        $selected = self::keepExistingColumns($candidates, $columns);

        // Non-TCA table without uid/pid: fall back to the first columns.
        return [] === $selected ? array_slice($columns, 0, 8) : $selected;
    }

    /**
     * @param array<mixed> $ctrl
     * @param list<string> $columns
     *
     * @return array{0: string|null, 1: string}
     */
    public static function orderBy(mixed $orderBy, array $columns, array $ctrl): array
    {
        if (is_string($orderBy) && '' !== trim($orderBy)) {
            return self::explicitOrderBy(trim($orderBy), $columns);
        }

        $sortby = self::firstPlainColumn(Cast::string($ctrl['sortby'] ?? ''));
        if ('' !== $sortby && in_array($sortby, $columns, true)) {
            return [$sortby, 'ASC'];
        }

        return in_array('uid', $columns, true) ? ['uid', 'ASC'] : [null, 'ASC'];
    }

    /**
     * @param array<mixed> $ctrl
     * @param list<string> $columns
     *
     * @return array<string, string>
     */
    public static function enableColumns(array $ctrl, array $columns): array
    {
        $enable = Cast::array($ctrl['enablecolumns'] ?? null);
        $resolved = [];
        foreach (['disabled', 'starttime', 'endtime', 'fe_group'] as $key) {
            $column = Cast::string($enable[$key] ?? '');
            if ('' !== $column && in_array($column, $columns, true)) {
                $resolved[$key] = $column;
            }
        }

        return $resolved;
    }

    /**
     * @param array<mixed> $ctrl
     * @param list<string> $columns
     */
    public static function deleteField(array $ctrl, array $columns): ?string
    {
        $delete = Cast::string($ctrl['delete'] ?? '');

        return '' !== $delete && in_array($delete, $columns, true) ? $delete : null;
    }

    /**
     * @param list<string> $columns
     *
     * @return list<string>
     */
    private static function withoutIdentifiers(string $table, array $columns): array
    {
        $identifiers = self::IDENTIFIER_COLUMNS[strtolower($table)] ?? [];

        return array_values(array_filter($columns, static fn (string $column): bool => !in_array(strtolower($column), $identifiers, true)));
    }

    /**
     * Withheld columns of a table (empty for tables without any).
     *
     * @param list<string> $columns
     *
     * @return list<string>
     */
    private static function withheldColumns(string $table, array $columns): array
    {
        $withheld = self::WITHHELD_COLUMNS[strtolower($table)] ?? [];

        return array_values(array_filter($columns, static fn (string $column): bool => in_array(strtolower($column), $withheld, true)));
    }

    /**
     * @param list<string> $columns
     *
     * @return array{0: string, 1: string}
     */
    private static function explicitOrderBy(string $orderBy, array $columns): array
    {
        $parts = explode(':', $orderBy, 2);
        $field = trim($parts[0]);
        if (!in_array($field, $columns, true)) {
            throw new InvalidArgumentException(sprintf('Unknown field "%s" in order-by.', $field), 1764600004);
        }

        return [$field, isset($parts[1]) && 'desc' === strtolower(trim($parts[1])) ? 'DESC' : 'ASC'];
    }

    /**
     * @param list<string> $candidates
     * @param list<string> $columns
     *
     * @return list<string>
     */
    private static function keepExistingColumns(array $candidates, array $columns): array
    {
        $selected = [];
        foreach ($candidates as $candidate) {
            if ('' !== $candidate && in_array($candidate, $columns, true) && !in_array($candidate, $selected, true)) {
                $selected[] = $candidate;
            }
        }

        return $selected;
    }

    /**
     * A TCA type/label control can carry suffixes (e.g. "uid_local:sys_file")
     * or a comma list; keep only the leading plain column name.
     */
    private static function firstPlainColumn(string $value): string
    {
        $value = trim($value);
        if ('' === $value) {
            return '';
        }
        $parts = preg_split('/[:;,]/', $value);

        return false === $parts ? '' : trim($parts[0]);
    }
}
