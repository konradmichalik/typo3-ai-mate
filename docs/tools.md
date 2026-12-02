# Tool reference

Every tool this extension registers, what it answers, and a short use case for each. The routing table an assistant reads at session start lives in `INSTRUCTIONS.md`, which `mate discover` materializes into `mate/AGENT_INSTRUCTIONS.md`; this page is the version for humans.

All of them are read-only except `typo3-profiler-start`, `-stop` and `typo3-render-page`. See [Security](security.md).

The examples below omit `--format=toon` for readability. An assistant should pass it on every call: see [tool surface](tool-surface.md) for what the default format costs.

The example outputs come from the TYPO3 v13 test instance and are abridged: long lists and strings are cut and marked with `…`, and the `_security_notice` text is shortened to `…`. Tools whose output on a fresh instance is empty have no example.

| Area | Tool |
| --- | --- |
| Start here | [`typo3-info`](#typo3-info) |
| Profiling | [`typo3-profiler-latest` / `-list` / `-search` / `-get`](#typo3-profiler-latest---list---search---get) |
| Profiling analysis | [`typo3-profiler-compare` / `-triage`](#typo3-profiler-compare---triage) |
| Profiling control | [`typo3-profiler-start` / `-stop` / `-status`](#typo3-profiler-start---stop---status) |
| Page | [`typo3-page`](#typo3-page) |
| Records | [`typo3-records`](#typo3-records) |
| Last error | [`typo3-last-error`](#typo3-last-error) |
| Logs | [`typo3-logs-search` / `-tail` / `-by-level`](#typo3-logs-search---tail---by-level) |
| System log | [`typo3-syslog`](#typo3-syslog) |
| TCA | [`typo3-tca`](#typo3-tca) |
| Database | [`typo3-db-schema`](#typo3-db-schema) |
| FlexForm | [`typo3-flexform`](#typo3-flexform) |
| TypoScript | [`typo3-typoscript`](#typo3-typoscript) |
| TSconfig | [`typo3-tsconfig`](#typo3-tsconfig) |
| Backend permissions | [`typo3-be-permissions`](#typo3-be-permissions) |
| Fluid | [`typo3-fluid-resolve`](#typo3-fluid-resolve) |
| Fluid | [`typo3-fluid-namespaces`](#typo3-fluid-namespaces) |
| Fluid | [`typo3-viewhelpers`](#typo3-viewhelpers) |
| Icons | [`typo3-icons`](#typo3-icons) |
| Labels | [`typo3-labels`](#typo3-labels) |
| Backend modules | [`typo3-backend-modules`](#typo3-backend-modules) |
| Middlewares | [`typo3-middlewares`](#typo3-middlewares) |
| Events | [`typo3-events`](#typo3-events) |
| Ordering | [`typo3-ordering-lint`](#typo3-ordering-lint) |
| Sites | [`typo3-site`](#typo3-site) |
| Routing | [`typo3-route`](#typo3-route) |
| Console | [`typo3-commands`](#typo3-commands) |
| Scheduler | [`typo3-scheduler`](#typo3-scheduler) |
| Configuration | [`typo3-config`](#typo3-config) |
| Services | [`typo3-service`](#typo3-service) |
| Overrides | [`typo3-overrides`](#typo3-overrides) |
| Upgrade | [`typo3-upgrade-compatibility`](#typo3-upgrade-compatibility) |
| Upgrade | [`typo3-upgrade-wizards`](#typo3-upgrade-wizards) |
| Upgrade | [`typo3-extension-scanner`](#typo3-extension-scanner) |
| Upgrade | [`typo3-changelog-search`](#typo3-changelog-search) |
| Deprecations | [`typo3-deprecations`](#typo3-deprecations) |
| Rendering | [`typo3-render-page`](#typo3-render-page) |

## `typo3-info`

Session entry point. Exact TYPO3 version and major (v13 versus v14 governs almost every other recommendation), PHP version, application context, database platform, active extensions split into own and third-party, relevant package versions, profiler CLI availability, and how many `tt_content` types are registered. Do not derive any of this from `composer.json`: a constraint range does not resolve to a single version.

<details>
<summary>Establish the version before anything else</summary>

```bash
vendor/bin/mate tools:call typo3-info
vendor/bin/mate tools:call typo3-info --contentTypes=true
```

The second form adds the `tt_content` type catalogue, which the default response only counts.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "typo3": {
      "version": "13.4.34",
      "majorVersion": 13
    },
    "php": "8.2.36",
    "context": "Development",
    "database": {
      "platform": "MariaDB1010",
      "version": "10.11.19-MariaDB-ubu2204-log"
    },
    "extensions": {
      "own": [
        "sitepackage",
        "typo3_ai_mate"
      ],
      "thirdParty": [
        "typo3_console",
        "typo3_request_profiler"
      ]
    },
    "packages": {
      "konradmichalik/typo3-ai-mate": "dev-cbf9cabcec2c39703d19aec7a58cf9fdf209b18e",
      "konradmichalik/typo3-request-profiler": "1.0.0",
      "symfony/ai-mate": "v0.15.0"
    },
    "profiler": {
      "cliAvailable": true,
      "version": "1.0.0",
      "activationWindowOpen": false,
      "developmentContext": true
    },
    "toolClusters": {
      "profiler": {
        "available": true,
        "reason": "recorded profiles exist"
      },
      "logs": {
        "available": true,
        "reason": "the log has entries"
      },
      "_hint": "Evaluated now, from the current filesystem state; state changed since is picked up on the next call."
    },
    "…": "…"
  }
}
```

</details>

## `typo3-profiler-latest` / `-list` / `-search` / `-get`

Inspect recorded per-request profiles as compact summaries (timing, N+1, cache, `page.id`, `activation_mode`), each linking a `typo3-profiler://profile/{token}` resource for the full SQL/section detail.

<details>
<summary>Diagnose one slow page</summary>

```bash
vendor/bin/mate tools:call typo3-profiler-latest
vendor/bin/mate tools:call typo3-profiler-search --urlContains=/checkout --status=500
vendor/bin/mate tools:call typo3-profiler-get --token=<token>
```

Start with `-latest` for a single complaint. `typo3-profiler-search` when you already know a URL fragment or status code, `typo3-profiler-list --limit=20` to browse. Each summary carries a `resource_uri` for the full SQL detail.

</details>

<details>
<summary>Example output: `typo3-profiler-get`</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "token": "60a341cd9299d",
    "time": "2026-10-05T13:34:07+02:00",
    "url": "https://13.typo3-ai-mate.ddev.site/",
    "status": 200,
    "page": {
      "id": 1,
      "type": 0
    },
    "cache_hit": true,
    "total_ms": 92.39,
    "query_count": 39,
    "…": "…"
  }
}
```

</details>

<details>
<summary>Example output: `typo3-profiler-latest`</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "token": "60a341cd9299d",
    "time": "2026-10-05T13:34:07+02:00",
    "url": "https://13.typo3-ai-mate.ddev.site/",
    "status": 200,
    "page": {
      "id": 1,
      "type": 0
    },
    "cache_hit": true,
    "total_ms": 92.39,
    "query_count": 39,
    "…": "…"
  }
}
```

</details>

<details>
<summary>Example output: `typo3-profiler-list`</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "profiles": [
      {
        "token": "60a341cd9299d",
        "time": "2026-10-05T13:34:07+02:00",
        "url": "https://13.typo3-ai-mate.ddev.site/",
        "status": 200,
        "page": {
          "id": 1,
          "type": 0
        },
        "cache_hit": true,
        "total_ms": 92.39,
        "query_count": 39,
        "…": "…"
      }
    ]
  }
}
```

</details>

<details>
<summary>Example output: `typo3-profiler-search`</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "profiles": [
      {
        "token": "60a341cd9299d",
        "time": "2026-10-05T13:34:07+02:00",
        "url": "https://13.typo3-ai-mate.ddev.site/",
        "status": 200,
        "page": {
          "id": 1,
          "type": 0
        },
        "cache_hit": true,
        "total_ms": 92.39,
        "query_count": 39,
        "…": "…"
      }
    ]
  }
}
```

</details>

## `typo3-profiler-compare` / `-triage`

Work across several recorded profiles instead of one. Both read existing profiles only and collect nothing new.

`typo3-profiler-compare` diffs two profiles (`a` as the baseline, `b` as the request after the change): timing, peak memory, query count and query time, duplicate query patterns and their executions, HTTP calls, log entries in total and by level, and included files. `largest_differences` ranks the metrics by fold change, so milliseconds and counts compete on one scale. `cache` shows hit and cacheable for both sides plus the cache-disabling reasons that appeared or went away. `contributors` names the duplicate queries, log components and events (when the profiler records them) whose numbers changed most.

`typo3-profiler-triage` looks at the most recent profiles (`limit`, default 20) and returns at most five that are worth a look, each with its reasons and token: HTTP 5xx, an exception, error-level log entries, deprecations, a duration or query count at least twice the median of the profiles considered, and a single query repeated at least ten times (N+1 suspect). Failed requests rank first, then by number of reasons, then by duration. Profiles without any reason are left out, and `_truncated` says when more were flagged than returned.

<details>
<summary>Check whether a change made a page faster</summary>

```bash
vendor/bin/mate tools:call typo3-profiler-triage
vendor/bin/mate tools:call typo3-profiler-compare --a=<token-before> --b=<token-after>
```

Take the two tokens from `typo3-profiler-search --urlContains=…` before and after the change. Read `largest_differences` first, then `contributors` for the queries behind the change.

</details>

<details>
<summary>Example output: `typo3-profiler-compare`</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "a": {
      "token": "60a341cd9299d",
      "url": "https://13.typo3-ai-mate.ddev.site/",
      "status": 200,
      "resource_uri": "typo3-profiler://profile/60a341cd9299d"
    },
    "b": {
      "token": "60a341cd9299d",
      "url": "https://13.typo3-ai-mate.ddev.site/",
      "status": 200,
      "resource_uri": "typo3-profiler://profile/60a341cd9299d"
    },
    "metrics": {
      "timing.total_ms": {
        "a": 92.39,
        "b": 92.39,
        "delta": 0,
        "change_pct": 0
      },
      "memory.peak_mb": {
        "a": 18.2,
        "b": 18.2,
        "delta": 0,
        "change_pct": 0
      },
      "queries.count": {
        "a": 39,
        "b": 39,
        "delta": 0,
        "change_pct": 0
      },
      "queries.total_ms": {
        "a": 20.83,
        "b": 20.83,
        "delta": 0,
        "change_pct": 0
      },
      "log.count": {
        "a": 12,
        "b": 12,
        "delta": 0,
        "change_pct": 0
      },
      "php.included_files": {
        "a": 860,
        "b": 860,
        "delta": 0,
        "change_pct": 0
      },
      "duplicate_queries": {
        "a": 1,
        "b": 1,
        "delta": 0,
        "change_pct": 0
      },
      "duplicate_queries.executions": {
        "a": 25,
        "b": 25,
        "delta": 0,
        "change_pct": 0
      },
      "…": "…"
    },
    "largest_differences": [],
    "cache": {
      "a": {
        "hit": true,
        "cacheable": true
      },
      "b": {
        "hit": true,
        "cacheable": true
      },
      "disabled_reasons_added": [],
      "disabled_reasons_removed": []
    },
    "contributors": []
  }
}
```

</details>

<details>
<summary>Example output: `typo3-profiler-triage`</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "considered": 1,
    "flagged": 1,
    "profiles": [
      {
        "token": "60a341cd9299d",
        "url": "https://13.typo3-ai-mate.ddev.site/",
        "status": 200,
        "total_ms": 92.39,
        "query_count": 39,
        "resource_uri": "typo3-profiler://profile/60a341cd9299d",
        "reasons": [
          "N+1 suspect: one query ran 25 times"
        ]
      }
    ]
  }
}
```

</details>

## `typo3-profiler-start` / `-stop` / `-status`

Enable request profiling for a bounded window (`duration` e.g. `15m`, which is also the default, capped at 60 minutes), disable it again, and report the remaining time — so an agent can turn profiling on, exercise the site and read the resulting profiles in one session. Writes go through the profiler's own `profiler:activate`/`:deactivate` commands and therefore require those to be registered as console commands; `-status` reads the state file directly and therefore reflects only this window, not the Development context or the per-request header trigger (a profile's `activation_mode` records which mode actually applied).

<details>
<summary>Record a profile that does not exist yet</summary>

```bash
vendor/bin/mate tools:call typo3-profiler-start --duration=15m
# exercise the page in a browser
vendor/bin/mate tools:call typo3-profiler-latest
vendor/bin/mate tools:call typo3-profiler-stop
```

`--duration` is capped at 60 minutes. `typo3-profiler-status` only reflects this window, not the Development context or a per-request header; read `activation_mode` on a recorded profile to see which mode actually applied.

</details>

<details>
<summary>Example output: `typo3-profiler-status`</summary>

```json
{
  "active": false,
  "expires_at": null,
  "ttl_seconds": null
}
```

</details>

## `typo3-page`

Show a page's composition: content elements, cache signals and `USER_INT` plugins.

<details>
<summary>Expand a slow page into what rendered on it</summary>

```bash
vendor/bin/mate tools:call typo3-page --pageId=42
vendor/bin/mate tools:call typo3-page --url=/products/widget
```

`user_int_plugins` is the field to read first on a slow page: those render uncached on every request. It is `null` with a `user_int_plugins_error` naming the exception class when the page TypoScript could not be resolved. The message itself is left out, because it can quote a line of a broken site configuration. A `url` resolves through the site router, the same way as [`typo3-route`](#typo3-route), so it reaches the page the URL actually hits.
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

Read-only record query for any table (structured, parameterised — equality filters via `uid`/`pid`/`filter`, never raw SQL). Returns compact rows (uid, pid, label/type, enable columns, timestamps; long text truncated) each with a `_flags` list (hidden/deleted/timed/fe_group). No restrictions by default so hidden/deleted rows are visible — the answer to "why is this record not showing?". Pass `fields` for specific columns, `mode=full` for all columns, `respectEnableFields=true` for the frontend view. Sensitive columns (passwords and `password`-type TCA fields) are always redacted, as are the personal-data columns, `mfa` and `uc` of `be_users`/`fe_users` (plus the v14 `be_users.user_settings`), `sys_history.history_data`, `userid` and `originaluserid`, `sys_file_storage.configuration`, `sys_registry.entry_value`, and, matching what `typo3-syslog` and `typo3-scheduler` withhold, the `sys_log` columns `userid`, `IP`, `workspace`, `log_data` and `data` and the payload columns of `tx_scheduler_task`. Other values are returned as stored: only the columns above are masked, text values are not scanned for emails or secrets. A masked column answers `***` and the `_hint` names it. `limit` defaults to 25 and is capped at 100 (`limited: true` says more rows matched), `orderBy` takes `field` or `field:desc`, and `mode=full` leaves out the `t3ver_*` and `l18n_diffsource` bookkeeping columns. Columns with an empty, zero or null value are omitted unless named in `fields`. The `felogin_forgothash` of `fe_users` is masked too, and `be_sessions`, `fe_sessions` and any table ending in `_sessions` are refused.

<details>
<summary>Answer "why is this record not showing?"</summary>

```bash
vendor/bin/mate tools:call typo3-records --table=tt_content --pid=42
vendor/bin/mate tools:call typo3-records --table=pages --uid=42 --mode=full
vendor/bin/mate tools:call typo3-records --table=tt_content --filter=CType=text,colPos=0 --limit=10
```

No restrictions apply by default, so hidden and deleted rows are visible with a `_flags` list explaining why. Pass `--respectEnableFields=true` for the frontend view instead.

</details>

## `typo3-last-error`

The most recent error-level log entry (error, critical, alert, emergency) across all TYPO3 log files, without arguments. An exception entry carries `exception` (class, code, file, line; the code is an integer, or a string for an SQLSTATE such as `42S02`), every entry the redacted `message`, the first five stack `frames`, the `request_id` and, when a profile was recorded for that request, `profile` with its `token` and `resource_uri`. No error entry answers `found: false`. The entry also carries `level`, `time` and `component`. The message is capped at 2000 characters and a frame at 300 unless `full=true`, which returns the complete message and every frame. Like the other log tools it reads only the last megabyte of each file (`_truncated: true`), redacts emails, IPv4 addresses and secrets, and returns no user ids or IP address fields, only the entry's own message and frames.

<details>
<summary>"Something just failed"</summary>

```bash
vendor/bin/mate tools:call typo3-last-error
vendor/bin/mate tools:call typo3-last-error --full=true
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
<summary>Example output: `typo3-logs-by-level`</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "mode": "summary",
    "totalMatched": 2,
    "distinct": 2,
    "entries": [
      {
        "message": "There are no commands defined in the \"typo3-ai-mate:labels\" namespace.",
        "level": "CRITICAL",
        "component": "Helhum.Typo3Console.Error.ExceptionRenderer",
        "count": 1,
        "lastSeen": "Mon, 05 Oct 2026 13:22:48 +0200",
        "exampleRequestId": "fcfd362abd954"
      },
      {
        "message": "There are no commands defined in the \"typo3-ai-mate:ordering\" namespace.",
        "level": "CRITICAL",
        "component": "Helhum.Typo3Console.Error.ExceptionRenderer",
        "count": 1,
        "lastSeen": "Wed, 02 Dec 2026 13:18:03 +0100",
        "exampleRequestId": "c1889802ee607"
      }
    ]
  }
}
```

</details>

<details>
<summary>Example output: `typo3-logs-tail`</summary>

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
      {
        "message": "There are no commands defined in the \"typo3-ai-mate:labels\" namespace.",
        "level": "CRITICAL",
        "component": "Helhum.Typo3Console.Error.ExceptionRenderer",
        "count": 1,
        "lastSeen": "Mon, 05 Oct 2026 13:22:48 +0200",
        "exampleRequestId": "fcfd362abd954"
      },
      "…"
    ]
  }
}
```

</details>

## `typo3-syslog`

Backend and DataHandler events from the `sys_log` table, which the `typo3-logs-*` tools do not read: permission errors such as "Attempt to modify record tt_content:7 without permission", failed file operations and workspace errors. Filter with `error=true` (errors only, including PSR-3 rows at level `error` and above), `table`, `recordUid`, `type` (`db`, `file`, `cache`, `extension`, `error`, `site`, `setting`, `login`), `requestId` and `since`. Entries come newest first, deduplicated with a `count` and `lastSeen`, each with type, action, error level, PSR-3 `level` and `component`, table, record uid, page uid, `exampleRequestId` and the details text with its placeholders filled from `log_data`, the way the backend log module does it. Rows written by a PSR-3 `DatabaseWriter` have no details and show their `message` as stored, since that writer does not interpolate it.

User ids, IP addresses, workspace ids and the PSR-3 context `data` are never selected. Login entries and `be_users`/`fe_users` records keep their unfilled template, since their log data is a user name, and the latter report `recordUid: null`, since their uid is a user id. The filled details go through the redactor.

<details>
<summary>Find out why a save in the backend did not work</summary>

```bash
vendor/bin/mate tools:call typo3-syslog --error=true --table=tt_content --recordUid=7
vendor/bin/mate tools:call typo3-syslog --type=file --since=1h
vendor/bin/mate tools:call typo3-syslog --requestId=65f1a2b3c4d5e
```

`exampleRequestId` is the profiler `token`, as in `typo3-logs-*`, so an entry feeds straight into `typo3-profiler-get --token=…`.

The newest 1000 matching rows are grouped. `totalMatched` is the real count, and `_truncated: true` says that older rows or further distinct entries were left out.

</details>

## `typo3-tca`

Dump the resolved (merged, trimmed) TCA of a table, or narrow it to one `recordType` or a set of `fields`.

<details>
<summary>Ask narrowly, not for the whole table</summary>

```bash
vendor/bin/mate tools:call typo3-tca --list
vendor/bin/mate tools:call typo3-tca --table=tt_content --fields=header,bodytext
vendor/bin/mate tools:call typo3-tca --table=tt_content --recordType=textmedia
```

For `tt_content` the difference between a scoped and an unscoped call is a few hundred bytes versus roughly 15 kB that every later turn re-reads.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "table": "tt_content",
    "ctrl": {
      "title": "LLL:EXT:frontend/Resources/Private/Language/locallang_tca.xlf:tt_content",
      "label": "header",
      "type": "CType",
      "sortby": "sorting"
    },
    "answeredBy": "schema-api",
    "capabilities": {
      "softDelete": "deleted",
      "workspace": true,
      "language": true,
      "sorting": "sorting"
    },
    "recordTypes": {
      "shared": [
        "CType",
        "colPos",
        "…"
      ],
      "types": {
        "1": [],
        "header": [
          "header",
          "header_layout",
          "…"
        ],
        "text": [
          "header",
          "header_layout",
          "…"
        ],
        "list": [
          "header",
          "header_layout",
          "…"
        ],
        "textpic": [
          "header",
          "header_layout",
          "…"
        ],
        "image": [
          "header",
          "header_layout",
          "…"
        ],
        "textmedia": [
          "header",
          "header_layout",
          "…"
        ],
        "bullets": [
          "header",
          "header_layout",
          "…"
        ],
        "…": "…"
      },
      "_hint": "types lists only the fields a type adds beyond shared; a type's full field set is shared plus its own entry."
    },
    "relations": {
      "categories": {
        "type": "mm",
        "toTables": [
          "sys_category_record_mm"
        ]
      },
      "image": {
        "type": "1:n",
        "toTables": [
          "sys_file_reference"
        ]
      },
      "assets": {
        "type": "1:n",
        "toTables": [
          "sys_file_reference"
        ]
      },
      "pages": {
        "type": "list",
        "toTables": [
          "pages"
        ]
      },
      "media": {
        "type": "1:n",
        "toTables": [
          "sys_file_reference"
        ]
      },
      "records": {
        "type": "list",
        "toTables": [
          "tt_content"
        ]
      },
      "selected_categories": {
        "type": "1:n",
        "toTables": [
          "sys_category"
        ]
      },
      "fe_group": {
        "type": "list",
        "toTables": [
          "fe_groups"
        ]
      },
      "…": "…"
    },
    "columns": {
      "CType": {
        "label": "LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.type",
        "type": "select",
        "renderType": "selectSingle"
      },
      "categories": {
        "label": "LLL:EXT:core/Resources/Private/Language/locallang_tca.xlf:sys_category.categories",
        "type": "category",
        "foreign_table": "sys_category"
      },
      "layout": {
        "label": "LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.layout",
        "type": "select",
        "renderType": "selectSingle"
      },
      "frame_class": {
        "label": "LLL:EXT:frontend/Resources/Private/Language/locallang_ttc.xlf:frame_class",
        "type": "select",
        "renderType": "selectSingle"
      },
      "space_before_class": {
        "label": "LLL:EXT:frontend/Resources/Private/Language/locallang_ttc.xlf:space_before_class",
        "type": "select",
        "renderType": "selectSingle"
      },
      "space_after_class": {
        "label": "LLL:EXT:frontend/Resources/Private/Language/locallang_ttc.xlf:space_after_class",
        "type": "select",
        "renderType": "selectSingle"
      },
      "colPos": {
        "label": "LLL:EXT:frontend/Resources/Private/Language/locallang_ttc.xlf:colPos",
        "type": "select",
        "renderType": "selectSingle"
      },
      "date": {
        "label": "LLL:EXT:frontend/Resources/Private/Language/locallang_ttc.xlf:date",
        "type": "datetime"
      },
      "…": "…"
    }
  }
}
```

</details>

## `typo3-db-schema`

The physical database schema, and the counterpart to `typo3-tca`. Without a table: every table name with a row-count estimate. With a table: its real columns (name, type, length, nullable, default), indexes and foreign keys. The table list is capped at 300 names: `tableCount` is the real number and `_truncated: true` says names were left out. `pattern` narrows the list by a name substring.

<details>
<summary>Answer "why is my field not persisted?"</summary>

```bash
vendor/bin/mate tools:call typo3-db-schema --table=tt_content
vendor/bin/mate tools:call typo3-db-schema --pattern=tx_news
```

A TCA field with no matching column is the usual cause. `typo3-tca` is the semantic model, `typo3-records` the data, this is the schema underneath both.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "table": "tt_content",
    "columns": [
      {
        "name": "uid",
        "type": "integer",
        "length": null,
        "nullable": false,
        "default": null
      },
      {
        "name": "pid",
        "type": "integer",
        "length": null,
        "nullable": false,
        "default": "0"
      },
      "…"
    ],
    "indexes": [
      {
        "name": "translation_source",
        "columns": [
          "l10n_source"
        ],
        "unique": false
      },
      {
        "name": "parent",
        "columns": [
          "pid",
          "sorting"
        ],
        "unique": false
      },
      "…"
    ],
    "foreignKeys": []
  }
}
```

</details>

## `typo3-flexform`

Reconcile a record's stored FlexForm against the data structure currently valid for it, resolved through `FlexFormTools` from the record's own pointer field. Reports `orphaned` values (stored but no longer declared, so silently ignored at runtime — what a renamed field looks like) and `missing` fields (declared but not stored, so the default applies). A record without a FlexForm answers `hasFlexForm: false` rather than an empty structure. When the table has several FlexForm columns, name one with `field`. Sections and containers are not descended into and show a placeholder. Values of a column that `typo3-records` withholds, such as `sys_file_storage.configuration`, come back as `***` with their field names kept.

<details>
<summary>Explain a plugin setting that stopped working</summary>

```bash
vendor/bin/mate tools:call typo3-flexform --table=tt_content --uid=7
```

`orphaned` values are stored but no longer declared, so they are silently ignored at runtime. That is what a renamed FlexForm field looks like from the outside.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "table": "tt_content",
    "uid": 1,
    "field": "pi_flexform",
    "hasFlexForm": false,
    "_hint": "tt_content:1 stores no FlexForm value in pi_flexform. This record has no FlexForm — there is nothing to diff, which is the answer."
  }
}
```

</details>

## `typo3-typoscript`

Dump the resolved frontend TypoScript of a page. A value or object whose key names a secret is shown as `***` with everything below it, so `settings.apiKeys.production`, a stdWrap `password.value` and the constant `plugin.tx_foo.licenseKey.production` stay hidden. The core properties `key` (in `CASE` and `stdWrap.cache`), `returnKey` (in `split`) and `layoutKey` (in `IMAGE`) stay readable as objects, so `CASE` objects still show `key.field`. Their values stay readable where the parent is the core object (a `CASE` or `IMAGE` object, a stdWrap `cache` that also sets `lifetime` or `tags`), so a `cache.key` shows its identifier.

<details>
<summary>Read the resolved setup, scoped</summary>

```bash
vendor/bin/mate tools:call typo3-typoscript --pageId=1 --path=lib.contentElement
vendor/bin/mate tools:call typo3-typoscript --pageId=1 --type=constants
```

Without `--path` you get an overview. Pass `--full=true` only when you genuinely need the whole tree.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "key.": {
      "field": "CType"
    },
    "default": "TEXT",
    "default.": {
      "field": "CType",
      "htmlSpecialChars": "1",
      "wrap": "<p style=\"background-color: yellow; padding: 0.5em 1em;\"><strong>ERROR:</strong> Content Element with uid \"{field:uid}\" and type \"|\" has no …",
      "wrap.": {
        "insertData": "1"
      },
      "value": "(content element not configured)"
    },
    "sitepackage_nplusone": "USER_INT",
    "sitepackage_nplusone.": {
      "userFunc": "Test\\Sitepackage\\ContentObject\\NplusOneDemoRenderer->render"
    },
    "sitepackage_throws": "USER_INT",
    "sitepackage_throws.": {
      "userFunc": "Test\\Sitepackage\\ContentObject\\ExceptionRenderer->render"
    }
  }
}
```

</details>

## `typo3-tsconfig`

Dump the resolved Page TSconfig (rootline-merged: `mod.*`, `TCEFORM`, `TCEMAIN`, RTE) or User TSconfig — the backend configuration layer that no single file reveals. Scope large output with a dotted path, e.g. `mod.web_layout`. Secrets are masked like in [`typo3-typoscript`](#typo3-typoscript).

<details>
<summary>Find which TCEFORM rule wins</summary>

```bash
vendor/bin/mate tools:call typo3-tsconfig --pageId=42 --path=TCEFORM.tt_content
vendor/bin/mate tools:call typo3-tsconfig --pageId=0 --type=user --user=1
```

Page TSconfig is rootline-merged, so no single file reveals the effective value. `pageId` is required even for `type=user`, where it is ignored, so pass `0`.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "TCEMAIN.": "{2 keys}",
    "mod.": "{4 keys}",
    "TCEFORM.": "{1 keys}",
    "_hint": "Top-level overview only. Pass a dotted path to drill into a branch, or full=true for the entire tree."
  }
}
```

</details>

## `typo3-be-permissions`

Effective permissions of a backend user (`user`) or of a group (`group`), computed the way the backend computes them: the core loads the user, resolves its groups and subgroups and merges their access lists. Returns the group chain (uids and titles), the tables allowed for select and modify, the granted exclude fields, the explicit allow/deny values, the allowed languages, the webmounts and the file mounts. `pageId` adds whether that page lies inside a webmount and the effective page permission bits (`show`, `edit`, `delete`, `new`, `editContent`). `table` adds which fields of that table the user can edit, which are exclude fields without a grant and which `TCEFORM.<table>.<field>.disabled` hides, read from the Page TSconfig of `pageId` including the user's `page.` overrides. A group is evaluated as the only group of a user that takes its mounts from its groups. Admin users are reported as `admin: true` with a hint instead of a list that would look empty. User names, real names and e-mail addresses are never returned, only uids.

<details>
<summary>Answer "why can this editor not edit field X on page Y?"</summary>

```bash
vendor/bin/mate tools:call typo3-be-permissions --user=4
vendor/bin/mate tools:call typo3-be-permissions --user=4 --table=tt_content --pageId=42
vendor/bin/mate tools:call typo3-be-permissions --group=2 --pageId=42
```

A field missing from `editableFields` is either in `excludedFields` (grant it via the group's "Allowed excludefields") or in `disabledByTsconfig` (a `TCEFORM` rule). A page with `inWebmount: false` stays invisible whatever its permission bits say.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "subject": {
      "user": 1
    },
    "admin": true,
    "groups": [],
    "_hint": "Admin user: every table, field, language, mount and page permission check passes, so nothing restricts this user. Evaluate an editor or a gr…"
  }
}
```

</details>

## `typo3-fluid-resolve`

Resolve the `templateRootPaths`/`partialRootPaths`/`layoutRootPaths` override chain for a plugin/view (e.g. `plugin.tx_news_pi1`) and report which physical template/partial/layout file wins — ordered candidate directories with `exists` flags plus the resolved file.

<details>
<summary>Find out which template file actually wins</summary>

```bash
vendor/bin/mate tools:call typo3-fluid-resolve --pageId=1 --plugin=plugin.tx_news_pi1 --template=List
```

Returns the ordered candidate directories with `exists` flags plus the resolved file, which is the answer to "my override is being ignored".

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "viewPath": "page",
    "viewPathFound": false,
    "candidateCount": 1,
    "candidates": [
      "plugin.tx_felogin_login"
    ],
    "_hint": "\"page\" declares no view.templateRootPaths/partialRootPaths/layoutRootPaths in the resolved TypoScript of page 1. candidates lists the view p…",
    "resolved": [],
    "templateRootPaths": [],
    "partialRootPaths": [],
    "…": "…"
  }
}
```

</details>

## `typo3-fluid-namespaces`

Which ViewHelper prefixes a template may use without declaring them, mapped to the PHP namespaces they resolve to in order. Takes no arguments. Read from the `ViewHelperResolver`, so on v14 it already reflects the merge of every package's `Configuration/Fluid/Namespaces.php` with the deprecated `TYPO3_CONF_VARS` registration and any `ModifyNamespacesEvent` listener.

<details>
<summary>Check a ViewHelper prefix before using it</summary>

```bash
vendor/bin/mate tools:call typo3-fluid-namespaces
```

Read from the `ViewHelperResolver`, so on v14 it already reflects every package's `Configuration/Fluid/Namespaces.php` merged with the deprecated registration and any `ModifyNamespacesEvent` listener.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "count": 3,
    "namespaces": {
      "core": [
        "TYPO3\\CMS\\Core\\ViewHelpers"
      ],
      "f": [
        "TYPO3Fluid\\Fluid\\ViewHelpers",
        "TYPO3\\CMS\\Fluid\\ViewHelpers"
      ],
      "formvh": [
        "TYPO3\\CMS\\Form\\ViewHelpers"
      ]
    },
    "_hint": "These prefixes resolve in every template without being declared, so a template knows which ones it may use. Every other namespace has to be …"
  }
}
```

</details>

## `typo3-viewhelpers`

Whether Fluid ViewHelpers such as `f:link.page` exist, which class each resolves to, and its registered arguments with type, required flag, default and description. `exists: false` is the answer, not an empty result: an unresolvable ViewHelper makes the whole template fail to parse. A miss carries the closest ViewHelper names of the same namespace as suggestions, an unknown prefix the closest global prefixes. Resolved through the runtime `ViewHelperResolver`, so global namespaces of every package and `ModifyNamespacesEvent` listeners apply.

<details>
<summary>Check a ViewHelper and its arguments before writing the tag</summary>

```bash
vendor/bin/mate tools:call typo3-viewhelpers --names=f:link.page,f:format.date
vendor/bin/mate tools:call typo3-viewhelpers --namespace=f
```

`acceptsUndeclaredArguments: true` marks a tag-based ViewHelper, which renders any argument it does not declare as a tag attribute. With `namespace` instead of `names` you get the ViewHelper names of that prefix only, derived from the classes the autoloader finds below its PHP namespaces. A namespace served by a resolver delegate cannot enumerate its ViewHelpers and is reported under `unlisted`. Only global namespaces are known; one a template declares with `xmlns` is outside the tool's reach.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "checked": 2,
    "viewHelpers": {
      "f:link.page": {
        "exists": true,
        "class": "TYPO3\\CMS\\Fluid\\ViewHelpers\\Link\\PageViewHelper",
        "arguments": {
          "absolute": {
            "type": "…",
            "required": "…",
            "description": "…"
          },
          "addQueryString": {
            "type": "…",
            "required": "…",
            "default": "…",
            "description": "…"
          },
          "additionalAttributes": {
            "type": "…",
            "required": "…",
            "description": "…"
          },
          "additionalParams": {
            "type": "…",
            "required": "…",
            "description": "…"
          },
          "argumentsToBeExcludedFromQueryString": {
            "type": "…",
            "required": "…",
            "description": "…"
          },
          "aria": {
            "type": "…",
            "required": "…",
            "description": "…"
          },
          "data": {
            "type": "…",
            "required": "…",
            "description": "…"
          },
          "language": {
            "type": "…",
            "required": "…",
            "description": "…"
          },
          "…": "…"
        },
        "acceptsUndeclaredArguments": true
      },
      "f:link.pag": {
        "exists": false,
        "suggestions": [
          "f:link.page",
          "f:link.email",
          "…"
        ],
        "_hint": "<f:link.pag> does not resolve to a ViewHelper class, so the template fails to parse."
      }
    }
  }
}
```

</details>

## `typo3-icons`

Whether icon identifiers are registered and which extension provides them. `registered: false` is the answer, not an empty result — an unregistered identifier renders no icon at all. A miss carries the closest registered identifiers as suggestions, so a half-remembered name is answered rather than denied; without arguments you get the identifier count grouped by leading segment.

<details>
<summary>Verify an icon identifier exists</summary>

```bash
vendor/bin/mate tools:call typo3-icons --identifiers=actions-add,actions-edit
vendor/bin/mate tools:call typo3-icons
```

`registered: false` is the answer, not an empty result: an unregistered identifier renders no icon at all. A miss carries the closest registered identifiers as suggestions.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "checked": 1,
    "identifiers": {
      "actions-add": {
        "registered": true,
        "providedBy": "core",
        "provider": "SvgSpriteIconProvider",
        "source": "EXT:core/Resources/Public/Icons/T3Icons/sprites/actions.svg#actions-plus"
      }
    }
  }
}
```

</details>

## `typo3-labels`

Whether label references resolve to a defined key, with the default text. `exists: false` is the answer, not an empty result: an `LLL:` reference to an undefined key renders as an empty string. A missing key carries the closest keys of the same file as suggestions, a missing file the label files the extension actually has. Labels are read through the `LocalizationFactory`, so `locallangXMLOverride` overrides apply. On v14 a translation domain reference such as `core.common:cancel` works too; on v13 it is answered with a hint.

<details>
<summary>Verify label keys and their translation</summary>

```bash
vendor/bin/mate tools:call typo3-labels --references=LLL:EXT:my_ext/Resources/Private/Language/locallang.xlf:plugin.title --locale=de
vendor/bin/mate tools:call typo3-labels --extension=my_ext
```

With `locale`, each label reports `translated` and the text the locale yields. A label counts as translated when that text differs from the default one, so a translation identical to the source reads as `translated: false`. With `extension` instead of `references` you get the extension's label files with their key count, translation locales and, on v14, their domain.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "checked": 1,
    "references": {
      "LLL:EXT:core/Resources/Private/Language/locallang_common.xlf:cancel": {
        "exists": true,
        "file": "EXT:core/Resources/Private/Language/locallang_common.xlf",
        "default": "Cancel",
        "translation": {
          "locale": "de",
          "translated": false,
          "value": "Cancel",
          "_hint": "Falls back to the default text: no \"de\" translation, or one identical to it."
        }
      }
    }
  }
}
```

</details>

## `typo3-backend-modules`

Registered backend modules with their parent, route path, access level and *resolved* navigation component — a submodule declaring `inheritNavigationComponent` reports its parent's, which its own `Configuration/Backend/Modules.php` does not show. Takes no arguments, applies no user context.

<details>
<summary>See a submodule's inherited navigation component</summary>

```bash
vendor/bin/mate tools:call typo3-backend-modules
```

A submodule declaring `inheritNavigationComponent` reports its parent's resolved component, which its own `Configuration/Backend/Modules.php` does not show.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "count": 42,
    "modules": {
      "about": {
        "parent": "help",
        "path": "/module/help/about",
        "access": "user"
      },
      "backend_user_management": {
        "parent": "system",
        "path": "/module/system/user-management",
        "access": "admin"
      },
      "dashboard": {
        "path": "/module/dashboard",
        "access": "user"
      },
      "extensionmanager": {
        "parent": "tools",
        "path": "/module/tools/extensionmanager",
        "access": "systemMaintainer"
      },
      "file": {
        "path": "/module/file",
        "navigationComponent": "@typo3/backend/tree/file-storage-tree-container"
      },
      "help": {
        "path": "/module/help"
      },
      "media_management": {
        "parent": "file",
        "path": "/module/file/list",
        "navigationComponent": "@typo3/backend/tree/file-storage-tree-container",
        "access": "user"
      },
      "page_preview": {
        "parent": "web",
        "path": "/module/web/viewpage",
        "navigationComponent": "@typo3/backend/tree/page-tree-element",
        "access": "user"
      },
      "…": "…"
    },
    "_hint": "navigationComponent is the resolved value: a submodule declaring inheritNavigationComponent takes its parent's, which Configuration/Backend/…"
  }
}
```

</details>

## `typo3-middlewares`

List the resolved PSR-15 middleware order.

<details>
<summary>Read the real PSR-15 order</summary>

```bash
vendor/bin/mate tools:call typo3-middlewares --stack=frontend
vendor/bin/mate tools:call typo3-middlewares --stack=backend
```

The resolved order after every `Configuration/RequestMiddlewares.php` has been merged and sorted, which no single file shows.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "stack": "frontend",
    "middlewares": [
      {
        "identifier": "typo3-request-profiler/performance-profiler",
        "target": "KonradMichalik\\Typo3RequestProfiler\\Middleware\\PerformanceProfilerMiddleware"
      },
      {
        "identifier": "typo3/cms-frontend/content-length-headers",
        "target": "TYPO3\\CMS\\Frontend\\Middleware\\ContentLengthResponseHeader"
      },
      "…"
    ]
  }
}
```

</details>

## `typo3-events`

List the resolved PSR-14 event listener registry.

<details>
<summary>See who already listens to an event</summary>

```bash
vendor/bin/mate tools:call typo3-events --pattern=ModifyRecordListRecordActions
```

Reads the PSR-14 registry only. It says nothing about legacy `SC_OPTIONS` hook arrays.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "events": [
      {
        "event": "Symfony\\Component\\Messenger\\Event\\WorkerRunningEvent",
        "listeners": [
          {
            "identifier": "…",
            "service": "…",
            "method": "…"
          }
        ]
      },
      {
        "event": "Symfony\\Component\\Messenger\\Event\\WorkerStartedEvent",
        "listeners": [
          {
            "identifier": "…",
            "service": "…",
            "method": "…"
          }
        ]
      },
      "…"
    ],
    "eventCount": 57,
    "_truncated": false
  }
}
```

</details>

## `typo3-ordering-lint`

Find `before`/`after` identifiers of middlewares and event listeners that match nothing or that TYPO3 ignores.

<details>
<summary>Catch an ordering constraint that TYPO3 silently dropped</summary>

```bash
vendor/bin/mate tools:call typo3-ordering-lint
```

TYPO3 ignores a `before` or `after` identifier that matches no registered entry, so the constraint vanishes without a message, for example when a core middleware identifier is removed in a newer version. Each finding names the `kind` (`middleware` or `listener`), the `scope` (the stack or the event class), the declaring `identifier`, the `relation`, the `reference` and the `reason`. The reason `no-match` means the reference matches nothing. The reason `not-a-list` means a middleware declares `before` or `after` as a string instead of a list: `DependencyOrderingService` replaces any non-array value with an empty list, so the whole constraint is lost and the `reference` holds the trimmed string. Event listener tags take comma-separated strings, so there a string is split and each part is checked. References are matched per stack and per event, as TYPO3 orders them. A listener service that registers several methods is checked per method, each only for its own event. A listener without an explicit `identifier` is known by its service id. Disabled middlewares still count as present.

Listener ordering is resolved while the container is built, so the attributes are read from the recorded tag map (see [`typo3-service`](#typo3-service)) and matched against the listener registry. Listeners added at runtime through `ListenerProvider::addListener()` carry no ordering and are not checked. Outside the Mate tool, `vendor/bin/typo3 typo3-ai-mate:ordering:lint --strict` exits non-zero when a finding exists, for CI.

</details>

## `typo3-site`

Configured sites: identifier, base URL, root page id, languages (id, locale, base path, title) and error handling. Also resolves a page id to its absolute frontend URL (`frontendUrl`, plus the `backendUrl` of the page in the list module), which is what `typo3-render-page` needs; `pageId=0` takes the root page of the first site. `identifier` limits the listing to one site.

<details>
<summary>Resolve a page id to a URL without rendering it</summary>

```bash
vendor/bin/mate tools:call typo3-site
vendor/bin/mate tools:call typo3-site --pageId=42 --language=1
```

Use this instead of `typo3-render-page` when you only want the URL and not the request and its side effects.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "sites": [
      {
        "identifier": "main",
        "base": "/",
        "rootPageId": 1,
        "languages": [
          {
            "id": "…",
            "locale": "…",
            "base": "…",
            "title": "…"
          }
        ],
        "errorHandling": []
      }
    ]
  }
}
```

</details>

## `typo3-route`

The reverse of `typo3-site --pageId`: which page a URL hits, and why. The URL goes through the site router the frontend uses, so you get the matched site, language and page (id, slug, doktype, page type) plus the arguments a route enhancer produced, split into `staticArguments`, `dynamicArguments` and `queryArguments`. A matching `sys_redirect` entry is checked first, as the frontend does, and `outcome: redirect` means it wins over the page match. No request is sent.

<details>
<summary>Find out which page and plugin action a URL reaches</summary>

```bash
vendor/bin/mate tools:call typo3-route --url=https://example.com/news/my-article
vendor/bin/mate tools:call typo3-route --url=/products/widget
```

For an Extbase detail URL, `routeArguments` carries the plugin namespace with controller, action and the record argument, e.g. `{"tx_news_pi1": {"action": "detail", "controller": "News", "news": "5"}}`. A path without a host is tried against every configured site base in order. `outcome: no-match` is an answer, not an empty result: `reason` says whether the site, the language or the page slug did not match, and `closestBase` names the configured base nearest to the URL. Redirects are only checked when EXT:redirects is installed, which `redirectsAvailable` states. The `target` of a redirect is reported as stored, e.g. `t3://page?uid=2`. A redirect whose target is the requested URL itself carries `ignored` and does not win, since the frontend serves the page then.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "url": "http://localhost/",
    "outcome": "page",
    "redirectsAvailable": false,
    "redirect": null,
    "site": {
      "identifier": "main",
      "base": "/",
      "rootPageId": 1
    },
    "language": {
      "id": 0,
      "locale": "en-US",
      "base": "/"
    },
    "page": {
      "id": 1,
      "title": "N+1 Demo",
      "slug": "/",
      "doktype": 1,
      "type": "0"
    },
    "routeArguments": [],
    "…": "…"
  }
}
```

</details>

## `typo3-commands`

All registered console commands with name, description and synopsis, including those from third-party extensions. Read this instead of guessing CLI commands from another framework or TYPO3 version.

<details>
<summary>Check a command exists before suggesting it</summary>

```bash
vendor/bin/mate tools:call typo3-commands --pattern=cache
vendor/bin/mate tools:call typo3-commands --ownOnly=true
```

`--ownOnly=true` hides core and vendor commands, leaving what this project itself registers.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "commands": [
      {
        "name": "typo3-ai-mate:backend:modules",
        "description": "Registered backend modules with their parent and resolved navigation component, as JSON.",
        "synopsis": "typo3-ai-mate:backend:modules"
      },
      {
        "name": "typo3-ai-mate:be-permissions",
        "description": "Effective permissions of a backend user or group (merged group data, mounts, page bits, editable fields) as JSON.",
        "synopsis": "typo3-ai-mate:be-permissions [options]"
      },
      "…"
    ],
    "commandCount": 35
  }
}
```

</details>

## `typo3-scheduler`

Scheduler task status, the answer to "why did my task not run?". Lists every task with uid, type, title, description, group, last and next execution and the last failure message, each with a `flags` list: `disabled`, `group-hidden`, `failed`, `running`, `stale-running` (the running marker is older than the scheduler's `maxLifetime`, so the process is presumably dead) and `invalid` (the task can no longer be restored, with the error). `schedulerLastRun` says when the scheduler itself last ran, or `recorded: false` if it never has. `uid` returns one task with its recurrence (single or recurring, interval or cron expression, parallel execution), last execution context and failure code. Task arguments are never returned, since they often hold credentials; description and failure message are redacted. Without EXT:scheduler the tool answers `installed: false`.

<details>
<summary>Find out why a task did not run</summary>

```bash
vendor/bin/mate tools:call typo3-scheduler
vendor/bin/mate tools:call typo3-scheduler --uid=3
```

Check `schedulerLastRun` first: if the scheduler has not run for a while, no task runs, whatever its flags say. Read-only; running or editing a task is not exposed.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "installed": false,
    "_hint": "EXT:scheduler is not installed, so there are no scheduler tasks."
  }
}
```

</details>

## `typo3-config`

`TYPO3_CONF_VARS`, feature toggles, or one extension's configuration. Because `settings.php`, `additional.php` and environment variables only produce the effective value at runtime, this is the only reliable way to read it. Secrets are masked recursively by key and remaining strings are scanned for embedded credentials; masking cannot be disabled. A `--path` below a secret-named key, such as `myext/apiKeys/production`, returns `[redacted]` like the full dump of its parent.

<details>
<summary>Read an effective setting rather than guessing</summary>

```bash
vendor/bin/mate tools:call typo3-config --path=SYS/features
vendor/bin/mate tools:call typo3-config --section=extension --path=news
```

Omit `--path` for a compact overview, then drill in.

</details>

<details>
<summary>Find out where a value comes from</summary>

Passing `--path` also answers *where* the value comes from: `source` names the layer that set the effective value, `overrideChain` lists every layer that changed it, in order.

```bash
vendor/bin/mate tools:call typo3-config --path=FE/disableNoCacheParameter
```

```json
{
  "path": "FE/disableNoCacheParameter",
  "value": true,
  "source": "settings.php",
  "overrideChain": ["default", "settings.php"]
}
```

Three layers: `default` (TYPO3 core's own defaults), `settings.php` (`config/system/settings.php`), and `beyond-settings-php` for anything that changed the value after that: `additional.php`, an extension's `ext_localconf.php`, or other runtime code. Those three cannot be told apart without executing the installation's own PHP a second time outside TYPO3's normal boot, which this read-only tool does not do — `beyond-settings-php` says something changed it there, not which of those changed it. A value that came from an environment variable read inside `additional.php` falls into that same bucket.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "path": "SYS/features",
    "value": {
      "extbase.consistentDateTimeHandling": true,
      "frontend.cache.autoTagging": true,
      "redirects.hitCount": false,
      "security.backend.htmlSanitizeRte": false,
      "security.backend.enforceReferrer": true,
      "security.frontend.enforceContentSecurityPolicy": false,
      "security.frontend.reportContentSecurityPolicy": false,
      "security.frontend.allowInsecureSiteResolutionByQueryParameters": false,
      "…": "…"
    },
    "source": "beyond-settings-php",
    "overrideChain": [
      "default",
      "settings.php",
      "…"
    ]
  }
}
```

</details>

## `typo3-service`

Class, constructor argument types and the `shared` flag of one DI service — why is this implementation injected, is it shared or a fresh instance per use. The id lookup has no `public` key, since only public services are reachable that way. Public services only: TYPO3 makes most services private by default (`_defaults: public: false` in `Configuration/Services.yaml`), and this tool can only reach what the container itself exposes. Constructor arguments are the *types* PHP declares, not the *values* TYPO3 resolved: a constructor-injected service and a scalar parameter both show only their declared type. No lazy/autowired/autoconfigured flags either. They are compiler-only metadata that no longer exists once the container has compiled, and getting them back would mean rebuilding a `ContainerBuilder` the way TYPO3's own cache warmup does, which needs several `@internal` core classes and nine synthetic bootstrap instances (`ClassLoader`, `ApplicationContext`, `cache.core`, …) this tool does not reconstruct.

With `tag` instead of `id`, it lists every service carrying that DI tag, with its tag attributes and public flag, private services included. The compiled container keeps no tags, so this extension records them itself: a compiler pass (`ServiceTagMapPass`) runs while TYPO3 builds the container, before private services are inlined or removed, and the map is dumped into the cached container with everything else. The lookup reads that map and resolves no service, and it reflects the container as last built: flush caches after changing a `Services.yaml`.

Unlike every other tool on this page, this one is not read-only in the strictest sense: the shared/not-shared check resolves the service (twice for a non-shared one), which really constructs it. See [Security](security.md#read-only-by-default).

<details>
<summary>Why is this implementation injected, and is it shared?</summary>

```bash
vendor/bin/mate tools:call typo3-service --id="GuzzleHttp\ClientInterface"
```

```json
{
  "id": "GuzzleHttp\\ClientInterface",
  "class": "GuzzleHttp\\Client",
  "shared": true,
  "constructorArguments": [
    {"position": 0, "name": "config", "type": "array"}
  ]
}
```

Pass a class/interface name for an autowired service, or a string service id. A service that is not registered, or that TYPO3 keeps private (the default), answers `unsupported` — console commands are the one common exception: `#[AsCommand]`'s autoconfiguration makes them public so `CommandRegistry` can fetch them by id, so this tool can also inspect this package's own commands.

</details>

<details>
<summary>Which services carry this tag?</summary>

```bash
vendor/bin/mate tools:call typo3-service --tag=typo3.singleton
```

```json
{
  "tag": "typo3.singleton",
  "services": [
    {"id": "TYPO3\\CMS\\Backend\\CodeEditor\\CodeEditor", "class": "TYPO3\\CMS\\Backend\\CodeEditor\\CodeEditor", "public": true, "attributes": [[]]},
    …
  ],
  "serviceCount": 74,
  "_truncated": false
}
```

Up to 200 services per tag, `serviceCount` holds the full count. A tag no service carries answers an empty `services` list plus `knownTags`, the tag names the container knows (up to 200). A decorated service is listed under its decorator's id, since Symfony moves the tags to the decorator. For event listeners in dispatch order use [`typo3-events`](#typo3-events), which reads the listener provider instead.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "tag": "console.command",
    "services": [
      {
        "id": "Helhum\\Typo3Console\\Command\\Backend\\CreateBackendAdminUserCommand",
        "class": "Helhum\\Typo3Console\\Command\\Backend\\CreateBackendAdminUserCommand",
        "public": true,
        "attributes": [
          {
            "command": "…",
            "description": "…"
          }
        ]
      },
      {
        "id": "Helhum\\Typo3Console\\Command\\Backend\\LockBackendForEditorsCommand",
        "class": "Helhum\\Typo3Console\\Command\\Backend\\LockBackendForEditorsCommand",
        "public": true,
        "attributes": [
          {
            "command": "…",
            "description": "…"
          }
        ]
      },
      "…"
    ],
    "serviceCount": 62,
    "_truncated": false
  }
}
```

</details>

## `typo3-overrides`

Every XCLASS registration in `SYS/Objects`: original class, replacement class, the class TYPO3 effectively instantiates when XCLASSes chain, and the extension that owns the replacement. It answers "why does my change to class X not take effect" without reading `typo3-config --path=SYS/Objects` and guessing which package wrote each entry.

TYPO3 does not record which `ext_localconf.php` made a registration, so the owner is the active extension the replacement class belongs to. `ownerDeterminedBy` says how that was established:

- `classFile`: the file the autoloader resolves for the replacement class lies inside the extension's path. The class itself is never loaded.
- `namespace`: the autoloader does not know the class (a typo in the registration, an extension that is not autoloaded), but its name matches a PSR-4 namespace from the extension's `composer.json`.

Both are `null` when the replacement belongs to no active extension, for example a class from a plain Composer library.

<details>
<summary>Is this class replaced, and by whom?</summary>

```bash
vendor/bin/mate tools:call typo3-overrides
vendor/bin/mate tools:call typo3-overrides --class="TYPO3\CMS\Core\Utility\File\BasicFileUtility"
```

```json
{
  "class": "TYPO3\\CMS\\Core\\Utility\\File\\BasicFileUtility",
  "found": true,
  "xclasses": [
    {
      "original": "TYPO3\\CMS\\Core\\Utility\\File\\BasicFileUtility",
      "replacement": "Vendor\\SitePackage\\Xclass\\BasicFileUtility",
      "effectiveClass": "Vendor\\SitePackage\\Xclass\\BasicFileUtility",
      "extension": "site_package",
      "package": "vendor/site-package",
      "ownerDeterminedBy": "classFile"
    }
  ]
}
```

`--class` matches the original and the replacement side, case-insensitively. `found: false` means no XCLASS touches the class.

</details>

<details>
<summary>Why DI service decorators are not listed</summary>

A decorator (`decorates:` in `Services.yaml`, `#[AsDecorator]`) replaces a service just as effectively as an XCLASS, but the running container no longer knows about it. Symfony's `DecoratorServicePass` resolves decoration at compile time: the decorated id becomes an alias of the decorator, the original definition is renamed to `<decorator id>.inner`, and the `container.decorator` tag that records the pair exists only in the `ContainerBuilder`. TYPO3 then dumps the compiled container to `var/cache/code/di/` with Symfony's `PhpDumper`, which keeps none of that metadata. Verified against TYPO3 13.4 and 14.3, which ship the same `DecoratorServicePass` and `PhpDumper`.

What survives is the list of removed private service ids, which still contains each `<decorator id>.inner`. That names the decorator but not the service it decorates, misses decorators with a custom `decoration_inner_name`, and mixes in TYPO3's own `<id>_decorated_<n>.inner` entries from service provider extensions. The decorated id only appears inside the generated factory code. Recovering the pairing would mean parsing that generated PHP or rebuilding the container, and this tool does neither.

To check a single public service, use [`typo3-service`](#typo3-service): its `class` is the decorator when the service is decorated.

</details>

## `typo3-upgrade-compatibility`

Which installed extensions block an upgrade to a target TYPO3 version. For every active non-core extension it reports the `typo3/cms-core` constraint, where that constraint came from (`composer.json`, or `depends.typo3` in `ext_emconf.php` when `composer.json` does not require `typo3/cms-core`), whether the extension is `own` or `thirdParty`, and a status against the target: `blocking`, `unknown` or `compatible`. Blocking extensions come first. An extension without any constraint, or with one that cannot be parsed, is `unknown`, never `compatible`.

<details>
<summary>Find the packages that rule out the target before touching code</summary>

```bash
vendor/bin/mate tools:call typo3-upgrade-compatibility --target=14.3
vendor/bin/mate tools:call typo3-upgrade-compatibility --target=14.3.7
```

```json
{
  "target": "14.3",
  "summary": {"blocking": 1, "unknown": 0, "compatible": 12},
  "extensions": [
    {"extension": "news", "package": "georgringer/news", "origin": "thirdParty", "constraint": "^12.4 || ^13.4", "source": "composer.json", "status": "blocking"}
  ]
}
```

`major.minor` matches when the constraint allows any patch release of that minor, a full version only that release. Offline: it reads the installed package metadata and never asks a registry, so it cannot say whether a newer release of a blocking extension already allows the target. Only `typo3/cms-core` is evaluated, not other `typo3/cms-*` requirements. Then run `typo3-extension-scanner` for the code that has to change.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "target": "14.3",
    "summary": {
      "blocking": 0,
      "unknown": 1,
      "compatible": 3
    },
    "extensions": [
      {
        "extension": "sitepackage",
        "package": "test/sitepackage",
        "origin": "own",
        "constraint": null,
        "source": null,
        "status": "unknown",
        "reason": "Neither composer.json nor ext_emconf.php declares a typo3/cms-core constraint."
      },
      {
        "extension": "typo3_ai_mate",
        "package": "konradmichalik/typo3-ai-mate",
        "origin": "own",
        "constraint": "^13.4 || ^14.3",
        "source": "composer.json",
        "status": "compatible"
      },
      "…"
    ]
  }
}
```

</details>

## `typo3-upgrade-wizards`

List pending and completed upgrade wizards — outstanding DB/config migrations.

<details>
<summary>See what an upgrade still owes you</summary>

```bash
vendor/bin/mate tools:call typo3-upgrade-wizards
```

Read-only. Never run wizards autonomously on someone's installation.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "wizards": [
      {
        "identifier": "backendGroupsExplicitAllowDenyMigration",
        "title": "Migrate backend groups \"explicit_allowdeny\" field to simplified format.",
        "description": "Backend groups field \"explicit_allowdeny\" storage format has been simplified. This updates all be_groups records.",
        "status": "DONE",
        "updateNecessary": false
      },
      {
        "identifier": "backendModulePermission",
        "title": "Migrate backend user and groups to new module names.",
        "description": "Update backend user and groups to migrate to possible new module names.",
        "status": "DONE",
        "updateNecessary": false
      },
      "…"
    ]
  }
}
```

</details>

## `typo3-extension-scanner`

Statically scan an extension — or all non-core extensions — against the core breaking/deprecation matchers. Returns a compact summary by default (matches grouped by message with strong/weak counts and the affected files, plus a per-origin rollup when scanning all); pass `mode=full` for individual matches with line content, and `ownOnly=true` to skip third-party (vendor) packages when scanning all extensions (ignored when an extension key is given).

<details>
<summary>Start an LTS jump here</summary>

```bash
vendor/bin/mate tools:call typo3-extension-scanner --extension=my_ext
vendor/bin/mate tools:call typo3-extension-scanner --ownOnly=true --mode=full
```

Omit `--extension` to sweep every non-core extension. Feed a hit into `typo3-changelog-search` for the migration path.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "extension": "typo3_ai_mate",
    "origin": "own",
    "statistics": {
      "effectiveCodeLines": 59,
      "ignoredLines": 0,
      "filesScanned": 3,
      "filesSkipped": 0,
      "matchCount": 0,
      "strong": 0,
      "weak": 0
    },
    "matches": [],
    "mode": "summary"
  }
}
```

</details>

## `typo3-changelog-search`

Search the installed `typo3/cms-core` changelog (the Breaking, Deprecation, Feature and Important RST files) for migration guidance. Offline, from the installed core, with no training-data guessing.

<details>
<summary>Turn a scanner hit into a migration path</summary>

```bash
vendor/bin/mate tools:call typo3-changelog-search --query=sys_file_reference
vendor/bin/mate tools:call typo3-changelog-search --query=CType --type=Breaking --version=13
```

The scanner finds *that* an API breaks; this finds *how* to migrate it.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "version": "13",
    "results": [
      {
        "type": "Breaking",
        "issue": 102108,
        "version": "13.0",
        "title": "TCA `[types][bitmask_*]` settings",
        "excerpt": ".. include:: /Includes.rst.txt\n\n.. _breaking-102108-1696618684:\n\n=====================================================\nBreaking: #102108 - T…",
        "path": "Documentation/Changelog/13.0/Breaking-102108-TCATypesbitmask_Settings.rst"
      },
      {
        "type": "Breaking",
        "issue": 102260,
        "version": "13.0",
        "title": "Removed TCA ['softref'] = 'notify'",
        "excerpt": ".. include:: /Includes.rst.txt\n\n.. _breaking-102260-1698252706:\n\n======================================================\nBreaking: #102260 - …",
        "path": "Documentation/Changelog/13.0/Breaking-102260-RemovedTCASoftrefNotify.rst"
      },
      "…"
    ],
    "resultCount": 55,
    "_truncated": true
  }
}
```

</details>

## `typo3-deprecations`

Report runtime deprecation notices, deduplicated and counted, most frequent first. `limit` (default 30) caps the list; `totalDistinct` is the real count and `_truncated: true` says that distinct deprecations were left out or that a log file was larger than the last megabyte that is read. Each one carries `origins` — the likely caller in own code. With deprecation logging enabled, a dev-only log processor records the caller's backtrace at log time for a high-confidence file:line; otherwise it falls back to a class-aware static reverse search across own PHP/Fluid files.

<details>
<summary>See what actually fired, not what might</summary>

```bash
vendor/bin/mate tools:call typo3-render-page --pageId=1
vendor/bin/mate tools:call typo3-deprecations
```

Render first, so runtime notices fire. Check `loggingEnabled`: when it is `false` the channel is off and an empty list means "not measured", not "none".

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "loggingEnabled": true,
    "totalDistinct": 1,
    "deprecations": [
      {
        "message": "Core: Error handler (BE): TYPO3 Deprecation Notice: Since symfony/console 7.4: The \"Symfony\\Component\\Console\\Application::add()\" method is …",
        "component": "TYPO3.CMS.deprecations",
        "count": 242,
        "lastSeen": "Wed, 02 Dec 2026 13:18:48 +0100",
        "exampleRequestId": "d4823e27d19e6",
        "origins": []
      }
    ],
    "_truncated": false
  }
}
```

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

## Clusters that may have nothing to report yet

All `typo3-*` tools are always callable — `mate`'s tool list is fixed at discovery time from the `#[MateTool]` attributes in this extension, nothing here changes it at runtime. Two clusters can still have nothing to report though. `typo3-profiler-latest` and `-triage` answer `{"unsupported": true, "reason": "..."}` while no profile exists, and `-get` and `-compare` do so for an unknown token, whereas `-list` and `-search` answer `{"profiles": []}`. The log tools (`typo3-logs-search`, `-tail`, `-by-level`) answer a normal empty payload (`totalMatched: 0`, `entries: []`) and `typo3-last-error` answers `found: false`.

`typo3-info` reports the current state under `toolClusters` (evaluated fresh on every call, from the filesystem) with a reason for each, so an assistant can check first instead of finding out via a wasted call.
