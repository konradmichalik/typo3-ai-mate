# Connecting an assistant

`vendor/bin/typo3 typo3-ai-mate:install` runs `mate init` and `mate discover`, and nothing else. It exists so `composer require`/`composer update` has one command to point at. `--dry-run` reports every planned step without running anything.

There is no server process. An assistant calls a tool by running a shell command:

```bash
vendor/bin/mate tools:call typo3-tca --table=tt_content --format=toon
```

Always pass `--format=toon`, on `tools:call` and on `tools:list`. Neither has a compact default any more; see [tool surface](background/tool-surface.md).

## What gets written

`mate discover` aggregates the instructions of every installed Mate extension (this one contributes `INSTRUCTIONS.md`) into `mate/AGENT_INSTRUCTIONS.md`, which documents every tool and its parameters. It then maintains a managed block pointing at that file:

- `AGENTS.md` gets a `<!-- BEGIN AI_MATE_INSTRUCTIONS --> … <!-- END AI_MATE_INSTRUCTIONS -->` block.
- `CLAUDE.md` gets an `@AGENTS.md` import, because Claude Code reads `CLAUDE.md` and not `AGENTS.md`.

Any assistant that reads only its own client-specific file, such as `.cursor/rules`, needs the same kind of import added by hand.

Re-run the install command after every `composer update`, so changed tool descriptions and parameters reach `mate/AGENT_INSTRUCTIONS.md` before the next session.

## Agent Skills

`mate discover` also installs the Agent Skills that installed Mate extensions ship, as real copies under `.agents/skills/mate-<name>/`, with relative symlinks mirrored into `.claude/skills/`. They come from `symfony/ai-mate`, not from this extension.

The generated folders are deliberately not gitignored: because they are plain copies, committing them turns an upstream skill change into a reviewable diff.

```bash
vendor/bin/mate skills:list          # what is installed, and its state
vendor/bin/mate skills:disable <name>  # switch one off
vendor/bin/mate skills:prune           # remove folders no skill claims any more
```

## Why there is no MCP server any more

> [!NOTE]
> This was an upstream decision in `symfony/ai-mate` 0.13, not one this extension made. The reasoning is worth knowing, because it explains why the agent instructions above matter so much more than they used to.
>
> Mate previously shipped as an MCP server. Upstream replaced it with a plain CLI **plus a discovery layer**, and argued that the two only work together: in their controlled comparison the bare CLI was invoked **0 out of 30 times**. It was installed, working and invisible, performing no better than not having Mate at all. With the materialised agent instructions and skills on top, the same CLI became clearly effective.
>
> Upstream states plainly that this was one task family with small samples and should be read as a direction rather than as figures to quote. Taken as a direction it is the important part for you: the CLI is not self-advertising the way an MCP tool list was. If the managed `AGENTS.md`/`CLAUDE.md` block does not reach your assistant, the tools exist and nothing will call them.

## Upgrading from 0.4 or earlier

Version 0.5.0 followed `symfony/ai-mate` 0.13 in removing the MCP server. Two leftovers need attention, because nothing removes them for you:

1. **Delete the `typo3-ai-mate` entry from `.mcp.json`** (and `opencode.json`, if present). It launches `mate serve`, which no longer exists, so an assistant that still tries to start it reports a broken MCP server.
2. `bin/codex` and `bin/codex.bat` may be left over from an earlier `mate init`. Those Codex CLI launcher shims are no longer written and can be deleted.

Tool responses also changed shape: output captured from the installation is now nested under an `untrusted_data` key. Anything parsing tool output has to unwrap one level. See [Security](background/security.md#untrusted-data).

# Use cases

Concrete, tool-by-tool flows an assistant can follow against the **resolved runtime state** of an installation. Each flow ends at the `request_id` anchor, which ties a profile, a page and its log lines back to one and the same request.

## Slow page

_"This page is slow — find the performance problem."_

1. **`typo3-profiler-latest`** — read the most recent request profile. It surfaces the SQL the request ran, normalised N+1 patterns (the same query shape repeated dozens of times), the cache state (`hit` / `cacheable`) and the overall timing.
2. **`resources:read`** — the summary carries a `resource_uri`; read one section of it for the detail, e.g. `vendor/bin/mate resources:read typo3-profiler://profile/<token>/duplicate_queries --format=toon`. Other sections: `queries`, `slow_queries`, `timing`, `cache`.
3. **`typo3-page`** — for the page in question, inspect its composition: content elements, `colPos`, and the cache signals that explain *why* it was (not) cached — `no_cache`, a low `cache_timeout`, or a `USER_INT` plugin forcing an uncached render.
4. **Correlate** via `request_id`: the profile's `token` is the same id that appears in the matching log lines, so the slow query, the uncached block and the page that produced them line up.

Typical outcome: "Element X on this page runs a `USER_INT` plugin that fires the same query per row → N+1; either cache it or batch the lookup."

## Error page

A page throws, or behaves wrongly, and you need the actual exception — not a guess.

1. **`typo3-logs-search`** / **`typo3-logs-by-level`** — search the TYPO3 logs (filter by level, component or a free-text query). The default is a compact summary (distinct messages with occurrence counts and `lastSeen`); pass `mode=full` for the individual entries with their stack traces, and `since` (e.g. `1h`) to focus on the latest run. So the assistant sees the real failure instead of inferring it from source.
2. **`typo3-page`** — pull the composition of the page that produced the error for context: which content elements and plugins are involved, and whether caching masked or amplified the problem.
3. **Correlate** via `request_id`: the log line carries `request="…"`, which matches the profile and the page of that exact request.

Typical outcome: "The 500 on this page comes from plugin Y dereferencing a null record; here is the trace and the element that renders it."

## Major upgrade (any LTS jump, e.g. v13 → v14)

*Which of my own code breaks* is answered from the installation's real state, not the core changelog — that question is about your code, and the changelog does not know it. *How do I migrate a specific hit*, once a matching entry is found, can be answered from the changelog itself: it ships migration guidance offline, so that step should not fall back to training-data guessing. Each tool defaults to a compact, token-efficient summary:

1. **[`typo3-upgrade-compatibility`](reference.md#typo3-upgrade-compatibility)**: *which installed extensions rule out the target version at all?* For every non-core extension, its `typo3/cms-core` constraint (from `composer.json`, or `ext_emconf.php` when `composer.json` has none) checked against `target`, split into own and third-party, with blocking extensions first. An extension without any constraint is `unknown`, not compatible. Offline, from the installed metadata: it does not know whether a newer release of a blocking extension exists.
2. **`typo3-extension-scanner`** — *which of my own code breaks?* A static scan against the core's breaking/deprecation matchers. Defaults to a summary: matches grouped by message with `strong`/`weak` counts and the affected files, plus a per-origin rollup when scanning all extensions. Pass `ownOnly=true` to focus on your own packages and skip third-party vendors, or `mode=full` for the individual matches with line content.
3. **`typo3-changelog-search`** — *and how do I migrate this specific hit?* Search the installed core's shipped `Documentation/Changelog/` (Breaking/Deprecation/Feature/Important RST files) by the class, method or hook name a scan or deprecation surfaced. Scoped to the installed major by default — the core ships every historical version, so an unscoped search would return irrelevant hits from majors you are not touching. Each result carries the issue number, title and a bounded excerpt around the first match, plus the path to read the full file.
4. **`typo3-upgrade-wizards`** — *which DB/config migrations are still outstanding?* Lists pending and completed upgrade wizards with identifier, title, description and status.
5. **`typo3-render-page`** — *trigger the runtime.* Deprecations only fire on real requests, so render the page(s) you care about via an internal HTTP request — no manual `curl` / Playwright detour. Returns the HTTP status plus the log entries written during that request.
6. **`typo3-deprecations`** — *what did the running installation actually flag — and where do I fix it?* Runtime deprecation notices, deduplicated and counted, complementing the static scan. Each one carries `origins`: the likely caller in your own code (a backtrace frame when available, otherwise a static reverse search for the deprecated symbol across your PHP/Fluid files). Note: the deprecation log channel is disabled by default — the tool reports when logging is off so an empty result is not mistaken for "no deprecations". Feed a hit back into `typo3-changelog-search` to close the loop: scan finds it, changelog explains the fix, scan/deprecations verify it is gone.

Typical outcome: "Packages: one third-party extension does not allow 14.3 yet. Code: 4 strong hits in `Classes/` (own code only). Changelog: issue #103141 explains the TCA `type=uuid` migration. Migrations: 2 wizards still pending. Rendered the homepage → 12 distinct runtime deprecations, the top one hit 37× and traces back to `Classes/JsCheck.php:42`."

## Correlation anchor `request_id`

`request_id` (= the profile's `token` = `Core\RequestId`, also written into every log line as `request="…"`) is the join key across all three flows. Given any one of a profile, a page render or a log entry, the assistant can pull the other two for the same request — which is what turns separate facts into a single diagnosis.
