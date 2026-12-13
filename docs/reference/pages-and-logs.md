[Docs](../README.md) › [Reference](../reference.md) › Pages, records and logs

# Pages, records and logs

What a page is made of, its records, and what went wrong in the logs. Example outputs are abridged, see [Reference](../reference.md).

## `typo3-page`

Show a page's composition: content elements, cache signals and `USER_INT` plugins.

<details>
<summary>Expand a slow page into what rendered on it</summary>

```bash
vendor/bin/mate tools:call typo3-page --pageId=42
vendor/bin/mate tools:call typo3-page --url=/products/widget
```

`user_int_plugins` is the field to read first on a slow page: those render uncached on every request. It is `null` with a `user_int_plugins_error` naming the exception class when the page TypoScript could not be resolved. The message itself is left out, because it can quote a line of a broken site configuration. A `url` resolves through the site router, the same way as [`typo3-route`](runtime.md#typo3-route), so it reaches the page the URL actually hits.
</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "page": {
      "id": 1,
      "title": "N+1 Demo",
      "backend_layout": ""
    },
    "cache": {
      "cache_timeout": 0
    },
    "content_elements": [
      {
        "uid": 1,
        "colPos": 0,
        "CType": "sitepackage_nplusone",
        "plugin": null,
        "header": "N+1 demo element",
        "hidden": false
      }
    ],
    "user_int_plugins": [
      "sitepackage_nplusone"
    ]
  }
}
```

</details>

## `typo3-records`

Read-only record query for any table (structured, parameterised: equality filters via `uid`/`pid`/`filter`, never raw SQL). Returns compact rows (uid, pid, label/type, enable columns, timestamps; long text truncated) each with a `_flags` list (hidden/deleted/timed/fe_group). No restrictions by default so hidden/deleted rows are visible, which answers to "why is this record not showing?". Pass `fields` for specific columns, `mode=full` for all columns, `respectEnableFields=true` for the frontend view. Sensitive columns (passwords and `password`-type TCA fields) are always redacted, as are the personal-data columns, `mfa` and `uc` of `be_users`/`fe_users` (plus the v14 `be_users.user_settings`), `sys_history.history_data`, `userid` and `originaluserid`, `sys_file_storage.configuration`, `sys_registry.entry_value`, and, matching what `typo3-backend-log` and `typo3-scheduler` withhold, the `sys_log` columns `userid`, `IP`, `workspace`, `log_data` and `data` and the payload columns of `tx_scheduler_task`. Other values are returned as stored: only the columns above are masked, text values are not scanned for emails or secrets. A masked column answers `***` and the `_hint` names it. `limit` defaults to 25 and is capped at 100 (`limited: true` says more rows matched), `orderBy` takes `field` or `field:desc`, and `mode=full` leaves out the `t3ver_*` and `l18n_diffsource` bookkeeping columns. Columns with an empty, zero or null value are omitted unless named in `fields`. The `felogin_forgothash` of `fe_users` is masked too, and `be_sessions`, `fe_sessions` and any table ending in `_sessions` are refused.

<details>
<summary>Answer "why is this record not showing?"</summary>

```bash
vendor/bin/mate tools:call typo3-records --table=tt_content --pid=42
vendor/bin/mate tools:call typo3-records --table=pages --uid=42 --mode=full
vendor/bin/mate tools:call typo3-records --table=tt_content --filter=CType=text,colPos=0 --limit=10
```

No restrictions apply by default, so hidden and deleted rows are visible with a `_flags` list explaining why. Pass `--respectEnableFields=true` for the frontend view instead.

</details>

## `typo3-logs-last-error`

The most recent error-level log entry (error, critical, alert, emergency) across all TYPO3 log files, without arguments. An exception entry carries `exception` (class, code, file, line; the code is an integer, or a string for an SQLSTATE such as `42S02`), every entry the redacted `message`, the first five stack `frames`, the `request_id` and, when a profile was recorded for that request, `profile` with its `token` and `resource_uri`. No error entry answers `found: false`. The entry also carries `level`, `time` and `component`. The message is capped at 2000 characters and a frame at 300 unless `full=true`, which returns the complete message and every frame. Like the other log tools it reads only the last megabyte of each file (`_truncated: true`), redacts emails, IPv4 addresses and secrets, and returns no user ids or IP address fields, only the entry's own message and frames.

<details>
<summary>"Something just failed"</summary>

```bash
vendor/bin/mate tools:call typo3-logs-last-error
vendor/bin/mate tools:call typo3-logs-last-error --full=true
```

`profile.token` feeds straight into `typo3-profiler-get --token=…`, or read one section with `resources:read` on the `resource_uri`. Use `typo3-logs-search` or `typo3-logs-by-level` to search or browse more than the newest entry.

</details>

## `typo3-logs-search` / `-tail` / `-by-level`

Search, tail or filter the TYPO3 logs. `level` of `typo3-logs-search` and `minLevel` of `typo3-logs-by-level` are a minimum severity: entries at or above it are returned. Returns a compact summary (distinct messages with occurrence counts and `lastSeen`, no stack traces) by default; pass `mode=full` for individual entries with truncated traces (the newest by their own timestamp across all log files, the deprecations log included), and `since` to scope to recent entries (`30m`, `2h`, `7d` or any date `strtotime` parses; an unparseable value means no bound). `limit` defaults to 50. Files last modified more than an hour before `since` are skipped, so a skewed clock cannot hide entries. Emails, IPv4 addresses and secrets embedded in messages/traces are redacted before output. Only the last megabyte of each log file is read, so a huge dev log stays cheap; `_truncated: true` says that a file was larger and older lines were not read (with `since`, only when those lines may fall into the window).

<details>
<summary>Find an exception and tie it to its request</summary>

```bash
vendor/bin/mate tools:call typo3-logs-by-level --minLevel=error --since=1h
vendor/bin/mate tools:call typo3-logs-search --query="Call to a member function" --mode=full
vendor/bin/mate tools:call typo3-logs-tail --limit=20
```

A log entry's `request_id` is the profiler `token`, so it feeds straight into `typo3-profiler-get --token=…`.

</details>

<details>
<summary>Example output: `typo3-logs-tail` (same shape from `-by-level`)</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "mode": "summary",
    "totalMatched": 215,
    "distinct": 3,
    "entries": [
      {
        "message": "Core: Error handler (BE): TYPO3 Deprecation Notice: Since symfony/console 7.4: The \"Symfony\\Component\\Console\\Application::add()\" method is …",
        "level": "NOTICE",
        "component": "TYPO3.CMS.deprecations",
        "count": 213,
        "lastSeen": "Wed, 02 Dec 2026 13:18:35 +0100",
        "exampleRequestId": "d4823e27d19e6"
      },
      "…"
    ]
  }
}
```

</details>

## `typo3-backend-log`

Backend and DataHandler events from the `sys_log` table, which the `typo3-logs-*` tools do not read: permission errors such as "Attempt to modify record tt_content:7 without permission", failed file operations and workspace errors. Filter with `error=true` (errors only, including PSR-3 rows at level `error` and above), `table`, `recordUid`, `type` (`db`, `file`, `cache`, `extension`, `error`, `site`, `setting`, `login`), `requestId` and `since`. Entries come newest first, deduplicated with a `count` and `lastSeen`, each with type, action, error level, PSR-3 `level` and `component`, table, record uid, page uid, `exampleRequestId` and the details text with its placeholders filled from `log_data`, the way the backend log module does it. Rows written by a PSR-3 `DatabaseWriter` have no details and show their `message` as stored, since that writer does not interpolate it.

User ids, IP addresses, workspace ids and the PSR-3 context `data` are never selected. Login entries and `be_users`/`fe_users` records keep their unfilled template, since their log data is a user name, and the latter report `recordUid: null`, since their uid is a user id. The filled details go through the redactor.

<details>
<summary>Find out why a save in the backend did not work</summary>

```bash
vendor/bin/mate tools:call typo3-backend-log --error=true --table=tt_content --recordUid=7
vendor/bin/mate tools:call typo3-backend-log --type=file --since=1h
vendor/bin/mate tools:call typo3-backend-log --requestId=65f1a2b3c4d5e
```

`exampleRequestId` is the profiler `token`, as in `typo3-logs-*`, so an entry feeds straight into `typo3-profiler-get --token=…`.

The newest 1000 matching rows are grouped. `totalMatched` is the real count, and `_truncated: true` says that older rows or further distinct entries were left out.

</details>

## `typo3-render-page`

Render a frontend page via an internal HTTP request (no external curl/Playwright) so runtime notices fire, and report the HTTP status plus the log entries written during that request. Requires a running webserver (e.g. DDEV). An explicit `--url` is only allowed for the installation's configured site hosts (SSRF guard) and the request is capped at 60s. Redirects are not followed, so a 3xx is reported as the `status`; the answer also carries `durationMs`, `bytes` and, when the request failed, `requestError`. Only entries written since the request started are read, and `logs._truncated: true` says that a log file was larger than its last megabyte and the cut may have dropped entries of the request.

<details>
<summary>Make runtime notices fire</summary>

```bash
vendor/bin/mate tools:call typo3-render-page --pageId=1
vendor/bin/mate tools:call typo3-render-page --url=https://example.ddev.site/ --language=1
```

Requires a running webserver. An explicit `--url` is rejected unless its origin (scheme, host and port) matches a configured site base, and the request is capped at 60 seconds.

</details>
