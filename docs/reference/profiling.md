[Docs](../README.md) › [Reference](../reference.md) › Info and profiling

# Info and profiling

Session entry point and the request profiler: reading, comparing and controlling profiles. Example outputs are abridged, see [Reference](../reference.md).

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
      "konradmichalik/typo3-ai-mate": "dev-main",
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
<summary>Example output: `typo3-profiler-get` (same shape from `-latest`)</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "token": "60a341cd9299d",
    "time": "2026-10-05T13:34:07+02:00",
    "url": "https://example.ddev.site/",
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
<summary>Example output: `typo3-profiler-list` (same shape from `-search`)</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "profiles": [
      {
        "token": "60a341cd9299d",
        "time": "2026-10-05T13:34:07+02:00",
        "url": "https://example.ddev.site/",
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
      "token": "25dc9eae8c0a9",
      "url": "https://example.ddev.site/",
      "status": 200,
      "resource_uri": "typo3-profiler://profile/25dc9eae8c0a9"
    },
    "b": {
      "token": "1fbd63bd931cc",
      "url": "https://example.ddev.site/",
      "status": 200,
      "resource_uri": "typo3-profiler://profile/1fbd63bd931cc"
    },
    "metrics": {
      "timing.total_ms": {
        "a": 55.4,
        "b": 1.88,
        "delta": -53.52,
        "change_pct": -96.6
      },
      "memory.peak_mb": {
        "a": 20,
        "b": 20.2,
        "delta": 0.2,
        "change_pct": 1
      },
      "queries.count": {
        "a": 38,
        "b": 30,
        "delta": -8,
        "change_pct": -21.1
      },
      "queries.total_ms": {
        "a": 7.95,
        "b": 1.65,
        "delta": -6.3,
        "change_pct": -79.2
      },
      "log.count": {
        "a": 12,
        "b": 9,
        "delta": -3,
        "change_pct": -25
      },
      "php.included_files": {
        "a": 1013,
        "b": 723,
        "delta": -290,
        "change_pct": -28.6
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
    "largest_differences": [
      {
        "metric": "timing.total_ms",
        "a": 55.4,
        "b": 1.88,
        "delta": -53.52,
        "change_pct": -96.6
      },
      {
        "metric": "queries.total_ms",
        "a": 7.95,
        "b": 1.65,
        "delta": -6.3,
        "change_pct": -79.2
      },
      "…"
    ],
    "contributors": {
      "duplicate_queries": [
        {
          "sql": "SELECT title FROM pages WHERE uid = ? AND deleted = ?",
          "origin": null,
          "a_count": 25,
          "b_count": 25,
          "delta_count": 0,
          "delta_ms": -0.06
        }
      ],
      "log_components": [
        {
          "component": "TYPO3.CMS.Core.PageTitle.PageTitleProviderManager",
          "a": 6,
          "b": 3,
          "delta": -3
        }
      ]
    }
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
        "url": "https://example.ddev.site/",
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

Enable request profiling for a bounded window (`duration` e.g. `15m`, which is also the default, capped at 60 minutes), disable it again, and report the remaining time, so an agent can turn profiling on, exercise the site and read the resulting profiles in one session. Writes go through the profiler's own `profiler:activate`/`:deactivate` commands and therefore require those to be registered as console commands; `-status` reads the state file directly and therefore reflects only this window, not the Development context or the per-request header trigger (a profile's `activation_mode` records which mode actually applied).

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
