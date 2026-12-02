# Changelog

All notable changes to this project are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). While the version is below 1.0.0 a minor bump may contain breaking changes, and this file marks them explicitly.

## [0.10.0] - 2026-12-02

### Added

- The tool reference (`docs/tools.md`) shows an abridged example output for most tools, taken from a TYPO3 v13 test instance. Tools that share a shape share one example, and tools without a representative output on a fresh instance have none.

### Changed

- The descriptions of `typo3-profiler-profile`, `typo3-profiler-profile-section`, `typo3-logs-search`, `typo3-logs-tail`, `typo3-logs-by-level`, `typo3-page` and `typo3-config` name the neighbouring tool for the question they do not answer, for example `typo3-backend-log` for backend events and `typo3-route` for the page a URL hits. Look-alike tools can be told apart without relying on the name. `tools:list --format=toon` grows by about 0.5 kB.
- **Breaking:** the resource templates `typo3-profile` and `typo3-profile-section` are renamed to `typo3-profiler-profile` and `typo3-profiler-profile-section`, so they share the prefix of the profiler tools. The URIs `typo3-profiler://profile/{token}` and `typo3-profiler://profile/{token}/{section}` are unchanged. Only a client that addresses a resource by its name has to switch.
- **Breaking:** three tools are renamed so the name says what the tool does. `typo3-last-error` is now `typo3-logs-last-error` and joins the `typo3-logs-*` family, `typo3-syslog` is now `typo3-backend-log` because it reads backend and DataHandler events from `sys_log`, and `typo3-overrides` is now `typo3-xclasses`. Arguments, output and the console commands are unchanged. A prompt, skill or permission rule that calls a tool by its name has to use the new one, and the `sys_log` hint of `typo3-records` names `typo3-backend-log`.

## [0.9.0] - 2026-12-02

### Added

- New tool `typo3-last-error`: the newest log entry at level error, critical, alert or emergency, across all log files, in one call. The newest entry is decided by the entry's own timestamp. It returns level, time, component, `request_id`, the redacted message, the exception (class, code, file, line) and the first five stack frames, and `full=true` returns the whole message and every frame. When a request profile exists for the `request_id`, the answer carries its `token` and `resource_uri`. It reads the file writer format that TYPO3 13 and 14 share.
- New tool `typo3-ordering-lint`: `before` and `after` references of middlewares and event listeners that TYPO3 ignores without a message. A finding's `reason` is `no-match` when the reference points to an identifier that does not exist, and `not-a-list` when a middleware declares `before` or `after` as a string instead of an array. Middlewares are checked per stack, listeners per event and method. The console command `typo3-ai-mate:ordering:lint` takes `--strict` to exit non-zero when it finds something. Listeners added at runtime through `ListenerProvider::addListener()` have no ordering and are not checked.
- The extension ships two on-demand skills through `extra.ai-mate.skills`: `typo3-coding-conventions` and `typo3-major-upgrade`. ai-mate installs them with a `mate-` prefix, as `mate-typo3-coding-conventions` and `mate-typo3-major-upgrade`.
- PHP 8.6 is supported and part of the CI matrix.

### Changed

- **Breaking:** `Typo3CliRunner` passes the `TYPO3_CONTEXT` of the Mate process through to the spawned TYPO3 console and uses `Development` only when the variable is unset or empty. Before, the console always ran as `Development`, so the production check never applied to `mate tools:call`. A `Production` context is now refused, a context such as `Development/DDEV` is reported as it is. A context set only in a boot-time `.env` file is invisible to the Mate process, so export `TYPO3_CONTEXT` for it. Unlike TYPO3 itself, which assumes `Production` when nothing is set, the Mate process then assumes `Development`.
- The log tools read only the last 1 MiB of each log file, so a large `var/log` no longer slows every call down. `typo3-logs-search`, `typo3-logs-tail`, `typo3-logs-by-level` and `typo3-last-error` add `_truncated: true` when a file was cut, and `typo3-render-page` reports it as `logs._truncated` and skips files that were last modified more than an hour before the render, which leaves room for clock drift between host and container. Output for small logs is unchanged.
- `typo3-deprecations` returns at most 30 deprecations by default, the most frequent first, where it returned every one before. It takes `limit` to change that and returns `totalDistinct` and `_truncated`. `totalDistinct` is a lower bound when a log file was cut.
- `INSTRUCTIONS.md` is cut from about 14.0 to 6.4 kB, so assistants load fewer tokens up front. The upgrade walkthrough and the coding conventions moved into the two skills. It gains a note that tool answers follow TYPO3's caches (flush with `vendor/bin/typo3 cache:flush` after editing TCA, `Services.yaml`, `ext_localconf.php` or site configuration) and a pointer on how to read a profiler `resource_uri` with `vendor/bin/mate resources:read`. A unit test keeps the file under 6,500 bytes.
- The minimum versions of `composer/semver` (now `^3.6.0`) and `nikic/php-parser` (now `^5.10.0`) are raised.
- `typo3-page` returns `user_int_plugins: null` together with `user_int_plugins_error` when the TypoScript cannot be resolved, instead of a bare `null`. The error names only the exception class, because the message can quote a line of a broken site configuration.
- The Composer and TER packages no longer contain development files: `AGENTS.md`, `CLAUDE.md`, `phpunit.functional.xml`, `.gitleaks.toml`, `version-bumper.yaml`, `packaging_exclude.php`, `CODEOWNERS` and `SECURITY.md`. An `AGENTS.md` or `CLAUDE.md` under `vendor/` could otherwise reach the coding agent of a project that installs the extension.

### Removed

- **Breaking:** the public constants `Configuration::EXT_KEY` and `Configuration::EXT_NAME` are removed, nothing in the extension used them. Code outside the extension that reads them has to use the extension key `typo3_ai_mate` directly.

### Fixed

- `typo3-site` with an identifier reported every failure as an unknown site identifier, and the site listing gave no cause at all. An unknown identifier is now told apart from a failed load, and both failures name the exception class, as in `Could not load site configuration (<ExceptionClass>)`. Only the class is shown, because the YAML loader quotes the offending line, which can hold a credential.
- `typo3-extension-scanner` reported any package error as an unknown extension. Only a missing package does now, other failures carry a redacted message.
- `typo3-labels` no longer lets the core XLIFF parser raise a PHP warning for a malformed label file. The file is still reported on its own reference.
- One invalid UTF-8 byte in a log line made the log tools answer with a generic JSON error until a newer entry was logged. The byte is now replaced while reading, and an email address in such a line is redacted, which it was not before.
- `typo3-logs-tail` and `mode=full` of the log tools kept the last entries in file name order, so the deprecations log could crowd out newer errors of the main log. They now keep the newest entries by their own timestamp across all log files. `lastSeen` in the summary is the newest occurrence of a message.
- `typo3-route` reports an unexpected exception as `unsupported` with its reason instead of "no match". Only a malformed URL still means no match.
- The descriptions of `typo3-logs-search` (`level` is a minimum severity) and `typo3-service` (`shared`, not `public`) now match the tools.
- The TER package dropped `docs/security.md`, which the README links, because an exclude rule for the root `SECURITY.md` matched it regardless of case.

### Security

- One shared policy decides which names hold a secret for `typo3-config`, `typo3-records` and `typo3-typoscript`. It replaces three lists that disagreed. Names containing `pass`, `pwd`, `authorization`, `secret`, `token`, `credential`, `encryption`, `private`, `apikey` or `authcode`, and names ending in `key` or `dsn`, are masked. The policy is broad on purpose and can mask harmless names that merely contain one of these, such as `passthrough`.
- Values below a secret-named key are masked too. `typo3-config` checks every segment of `--path`, so `myext/apiKeys/production` no longer returns the value. `typo3-typoscript` and `typo3-tsconfig` mask a secret-named object with all its children, such as `settings.apiKeys.production` or a stdWrap `password.value`, and check every segment of a flat key such as a constant. The core objects `key.` (in `CASE` and `stdWrap.cache`), `returnKey.` (in `split`) and `layoutKey.` (in `IMAGE`) stay readable under those parents only, and so do a plain `key` under `CASE`, `layoutKey` under `IMAGE` and `key` under a `cache` that also sets `lifetime` or `tags`. Harmless objects with a matching name, such as `TCEFORM.fe_users.password.`, are now masked as a whole. In `typo3-records`, `entry_key` of `sys_registry` and `softref_key` of `sys_refindex` stay readable despite the `key` suffix.
- Free text, such as log and exception messages, is masked for the values of the same key names as the shared policy, written as `key=value`, `key: value`, `'key' => 'value'`, print_r `[key] => value`, JSON or with the value on the next line. Before, only a few names such as `password` were recognised, so `smtp_pass: x` or `DB_PASS=x` came through. A bare `key` or `dsn` in prose is left alone, `key::value` is not treated as a pair because `::` appears in every stack trace, and a word containing a secret name before a separator loses the next word, as in `Tests passed: 5`.
- Free text is masked for `Bearer` and `Basic` credentials and for the user and password in `scheme://user:pass@host` URLs. A bare `Basic <base64>` without a digit or padding is not recognised, because it cannot be told apart from prose.
- `typo3-records` returns `***` for the columns that `typo3-syslog` and `typo3-scheduler` already withhold: `userid`, `IP`, `workspace`, `log_data` and `data` of `sys_log`, `serialized_task_object`, `serialized_executions` and `parameters` of `tx_scheduler_task`, `mfa` and `uc` of backend and frontend users, and `felogin_forgotHash` of `fe_users`. It also withholds columns that held personal data or credentials through other tables: `history_data`, `userid` and `originaluserid` of `sys_history`, `configuration` of `sys_file_storage` (the access keys of remote FAL drivers), `entry_value` of `sys_registry` (each backend user's form protection token) and, on TYPO3 14, `user_settings` of `be_users`. `typo3-flexform` shows the field names of a storage configuration but not their values. A `_hint` names the withheld columns that were selected. The `filter` and `orderBy` parameters can still filter and sort on a masked column.

## [0.8.0] - 2026-11-12

### Added

- New tool `typo3-route`: which page a frontend URL hits, resolved through the site router. Returns the matched site, language and page (id, slug, doktype), the route enhancer arguments split into static, dynamic and query arguments, and a matching `sys_redirect` entry (source, target, status code) checked before the page as the frontend does. Absolute URLs and plain paths both work. A miss answers `outcome: no-match` with a reason and the closest configured site base. Redirects are only checked when EXT:redirects is installed, which `redirectsAvailable` states.
- New tool `typo3-viewhelpers`: whether Fluid ViewHelpers such as `f:link.page` exist, the class each resolves to and its registered arguments with type, required flag, default and description. A miss carries the closest ViewHelper names of the same namespace as suggestions, an unknown prefix the closest global prefixes. With `namespace` it lists the ViewHelper names of one global prefix. Resolution goes through the runtime `ViewHelperResolver`.
- New tool `typo3-be-permissions`: the effective permissions of a backend user or group as the backend computes them, with the group chain, tables allowed for select and modify, granted exclude fields, explicit allow/deny values, allowed languages, webmounts and file mounts. With `pageId` it reports whether the page lies inside a webmount and the effective page permission bits, with `table` which fields the user can edit, which are exclude fields without a grant and which `TCEFORM` TSconfig disables. Admin users are reported as such. Only uids and group titles are returned, never personal fields.
- New tool `typo3-scheduler`: scheduler task status with type, group, last and next execution, last failure message and flags for disabled, failed, running, stale-running and invalid tasks, plus when the scheduler itself last ran. `uid` returns one task with its recurrence. Task arguments are never returned. Answers `installed: false` without EXT:scheduler, which is now a suggested package.
- New tool `typo3-overrides`: every XCLASS registration with original class, replacement class, the class effectively instantiated when XCLASSes chain, and the extension owning the replacement, determined from the replacement's class file or, as a fallback, its PSR-4 namespace. `class` answers for one class from either side. DI service decorators are not listed, because the compiled container keeps no mapping from a decorated service to its decorator.
- New tool `typo3-syslog`: backend and DataHandler events from `sys_log` (permission errors, failed file operations, workspace errors), filtered by `error`, `table`, `recordUid`, `type` and `since`, newest first, deduplicated with counts and the details placeholders filled. Rows of the PSR-3 `DatabaseWriter` are included with their message, level, component and request id, filterable by `requestId`. User ids, IP addresses, workspace ids and PSR-3 context data are never returned.
- New tool `typo3-profiler-compare`: the delta between two request profiles (timing, memory, queries, duplicate queries, HTTP calls, log entries by level), the largest differences first, the cache state of both and the duplicate queries, log components and events that changed most.
- New tool `typo3-profiler-triage`: a short ranked list of recent request profiles worth a look (5xx, exceptions, error-level log entries, deprecations, duration or query count far above the median, N+1 suspects), each with its reasons and token.
- New tool `typo3-upgrade-compatibility`: which installed extensions block an upgrade to a `target` TYPO3 version. For every active non-core extension it checks the `typo3/cms-core` constraint from `composer.json`, or `depends.typo3` from `ext_emconf.php` when `composer.json` has none, and reports its source, own or third-party origin and status (`blocking`, `unknown`, `compatible`), blocking extensions first. Offline, from the installed package metadata only.
- `typo3-service` takes `tag` to list every service carrying a DI tag, with its tag attributes and public flag, private services included. The tag map is recorded by a compiler pass while TYPO3 builds the container, because the compiled container keeps no tags, so the lookup resolves no service.

### Changed

- **Breaking:** `Typo3CliRunner` leaves out options whose value is `null` or an empty string, as it already did for `false`. Third-party tools no longer need to filter optional parameters themselves. A tool that relied on passing `--name ''` to a command has to handle the missing option in the command instead.
- `composer/semver` is now a direct dependency. TYPO3 v14 pulls it in through `typo3/cms-core`, v13 does not.

### Fixed

- Tool parameters whose value starts with `-`, such as a `typo3-service` tag `-foo`, were parsed as another option by the console and failed with a raw console error instead of JSON. `Typo3CliRunner` now passes options as `--name=value`.
- `typo3-page --url` resolved any URL under a site base to the site's root page, and a relative path such as `/products/widget` to nothing. It now uses the same resolver as `typo3-route` and reports the page the URL actually hits.
- `typo3-extension-scanner` reported no matches on TYPO3 14.3.11 and later, where the core moved its `CodeStatistics` and `GeneratorClassesResolver` visitors into the `Php\Visitor` namespace. Both locations are supported now.

## [0.7.0] - 2026-10-05

### Added

- New tool `typo3-labels`: whether `LLL:` label references resolve to a defined key, with the default text and, given a `locale`, whether the label is translated. A missing key carries the closest keys of the same file as suggestions, a missing file the label files the extension has. On v14 translation domain references (`core.common:cancel`) are resolved too. With `extension` it lists an extension's label files with key count, translation locales and v14 domain.

## [0.6.0] - 2026-09-29

### Added

- `typo3-config` reports, for any `--path`, which layer set the effective value (`default`, `settings.php`, or `beyond-settings-php` for anything that changed it after that: `additional.php`, an extension, or other runtime code) and the full override chain.
- New tool `typo3-service`: class, constructor argument types, and public/shared flags for one DI service, read from the already-running container rather than a rebuilt one. Public services only, and determining `shared` resolves the service (twice for a non-shared one), which really constructs it.

### Changed

- **Breaking:** bumped `symfony/ai-mate` to `^0.14`. `tools:list`'s default table now embeds every tool's argument list and is the single most expensive way to see the catalogue, the opposite of the previous recommendation to leave it at its default. Pass `--format=toon` there too, not only on `tools:call`. `tools:call`'s default `pretty` format no longer pads to an ASCII table and instead auto-falls back to indented JSON for large results.
- **Breaking:** renamed five tool arguments for consistency across the surface: `typo3-events`' `event` to `pattern`, `typo3-extension-scanner`'s `ownCode` to `ownOnly`, `typo3-records`' `where` to `filter`, `typo3-profiler-search`'s `url` to `urlContains`, `typo3-logs-by-level`'s `level` to `minLevel`.
- `symfony/dotenv` is now a hard dependency, pulled in by `symfony/ai-mate` itself.
- Widened `konradmichalik/typo3-request-profiler` to also allow `^1.0`.
- Corrected several tool argument docblocks that never stated a default value, or what omitting an argument does.

### Upgrading from 0.5.0

1. Run `composer update`, then `vendor/bin/mate init`/`discover` again to refresh the materialized agent instructions.
2. If anything scripts a tool call directly rather than through an assistant, rename the five arguments listed above.
3. Nothing else changes shape: existing `--format=toon` usage keeps working exactly as documented.

## [0.5.0] - 2026-08-31

### Changed

- **Breaking:** migrated to `symfony/ai-mate` 0.13, which removed the MCP server and the `mcp/sdk` dependency. Tools are no longer MCP tools. They are discovered from the native `#[MateTool]`, `#[MateResource]` and `#[MateResourceTemplate]` attributes and invoked as a plain CLI: `vendor/bin/mate tools:call <name> --<param>=<value>`.
- **Breaking:** `typo3-ai-mate:install` no longer writes an MCP server entry to `.mcp.json` or `opencode.json`, because the `mate serve` command it pointed at no longer exists. The options `--agent` and `--skip-mcp-json` are gone with it. The command is now a wrapper around `mate init` and `mate discover`, which write the agent instructions themselves.
- **Breaking:** tool responses that carry data captured from the inspected installation are now nested under an `untrusted_data` key alongside a `_security_notice`. This covers records, logs, TCA, profiler data, rendered pages, site and icon identifiers, extension keys and everything else read from installed code. Only `typo3-profiler-start`, `-stop` and `-status` answer unwrapped, since profiler activation state is the one thing this package computes entirely by itself. Anything parsing tool output has to unwrap one level.
- Tool descriptions are static again. `symfony/ai-mate` 0.13 offers no seam to rewrite them at discovery time, so the profiler and logs clusters are no longer suppressed when they have nothing to report. Every tool is always registered and always callable, and a cluster with nothing behind it answers `{"unsupported": true, "reason": "..."}` instead. `typo3-info` reports the current state under `toolClusters`.
- Widened `konradmichalik/typo3-request-profiler` to `^0.5 || ^0.6`, so an installation already on the profiler's 0.6 line can take this release.

### Removed

- The `ddev mcp-inspect` command and its MCP Inspector wrapper. There is no protocol left to inspect. `ddev mcp-smoke` is replaced by `ddev mate-smoke`, which sweeps every tool through `mate tools:call` and additionally asserts the SSRF guard, profile-token validation, PII redaction and the untrusted-data envelope.
- `outputSchema` and `readOnlyHint`/`destructiveHint`/`openWorldHint` annotations on every tool. The native `#[MateTool]` attribute has no parameter to carry them. The read-only nature of the tool surface is unchanged and documented in the README instead.

### Fixed

- Tool handlers are registered so `mate` can resolve them. Declaring a tool class in `Configuration/Mate.php` replaced the public definition that `ContainerFactory` had already created, the compiler dropped it, and every call failed with "Handler ... is not registered as a service". This affected the package used as the root project, for instance when developing it; an installed extension loads in the opposite order and was not affected.

- Rewrote the tool reference as one section per tool with a table of contents and a short use case per tool, and added the six tools the old README table never listed (`typo3-info`, `typo3-site`, `typo3-commands`, `typo3-config`, `typo3-db-schema`, `typo3-changelog-search`).
- Restructured the documentation: the README is an entry point again, and reference material moved into `docs/` (`tools.md`, `connecting-an-assistant.md`, `how-it-works.md`, `security.md`, `extending.md`, `tool-surface.md`, `use-cases.md`). `DEVELOPMENT.md` is dissolved into those pages. `INSTRUCTIONS.md` stays at the root, since `mate discover` reads it from there.

### Upgrading from 0.4.0

1. Run `vendor/bin/typo3 typo3-ai-mate:install` again.
2. **Remove the stale `typo3-ai-mate` entry from `.mcp.json` and, if present, `opencode.json` by hand.** Nothing removes it for you, and it points at `mate serve`, which no longer exists. An assistant that still tries to start it will report a broken MCP server.
3. Make sure your assistant reads the instructions `mate init` writes. It maintains a managed block in `AGENTS.md` and a `CLAUDE.md` that imports it. An assistant reading only its own file, such as `.cursor/rules`, needs that import added by hand.

## [0.4.0] - 2026-08-25

### Added

- `typo3-flexform`, reconciling a record's stored FlexForm against the data structure currently valid for it, and reporting when it resolves to a different structure than expected.
- Argument-free question tools: `typo3-fluid-namespaces`, `typo3-icons` and `typo3-backend-modules`.
- The MCP server is registered per assistant harness, with `--agent=<claude|opencode|all>` and project autodetection.

### Changed

- A miss is an answer rather than an empty structure. A lookup that finds nothing reports `registered: false` or `found: false` with context, instead of an empty result that reads like a failed call.
- The profiler and logs tool clusters are only registered when they have something to report, and `typo3-info` reports which clusters are currently available and why.
- Tool output is budgeted, `typo3-tca` first, so a broad question no longer returns kilobytes that every later turn re-reads.

### Fixed

- `typo3-changelog-search` is callable again.
- Two defects found while auditing for the release.

## [0.3.0] - 2026-08-14

### Added

- `typo3-info` as the session entry point, reporting version, context, database, extensions and package versions.
- `typo3-changelog-search` for offline migration guidance from the installed core's own changelog.
- `typo3-site`, `typo3-config` (with secret masking), `typo3-db-schema` and `typo3-commands`.
- Tools for controlling request profiling within a bounded time window.
- `typo3-ai-mate:install` for one-command onboarding.
- Tool annotations on every tool, so a client can tell read-only diagnostics from the few tools that write.

### Changed

- **Breaking:** `typo3-tca` is built on the core Schema API rather than on raw TCA.
- Tool descriptions carry runtime state, so a precondition is visible before a call rather than only in its result.
- The profiler and logs clusters are disambiguated, each tool naming when to use it instead of its siblings.

## [0.2.0] - 2026-07-08

### Added

- `typo3-records`, a read-only structured record query.
- `typo3-tsconfig` and `typo3-fluid-resolve`.

### Changed

- Log parsing streams with bounded memory and capped traces.
- Deprecation origins read own-code files lazily; the extension scanner preloads matcher configs and reuses read content.

### Security

- Personal data and secrets are redacted from logs, TypoScript and resolved records, and the record query blocks session tables and secret-named columns.
- Console commands are blocked in the Production application context.
- `typo3-render-page` is restricted to the installation's configured site hosts, closing an SSRF vector.
- Profile tokens are validated against path traversal before the file-based lookup.

## [0.1.0] - 2026-06-19

Initial release.

[Unreleased]: https://github.com/konradmichalik/typo3-ai-mate/compare/0.10.0...HEAD
[0.10.0]: https://github.com/konradmichalik/typo3-ai-mate/compare/0.9.0...0.10.0
[0.9.0]: https://github.com/konradmichalik/typo3-ai-mate/compare/0.8.0...0.9.0
[0.8.0]: https://github.com/konradmichalik/typo3-ai-mate/compare/0.7.0...0.8.0
[0.7.0]: https://github.com/konradmichalik/typo3-ai-mate/compare/0.6.0...0.7.0
[0.6.0]: https://github.com/konradmichalik/typo3-ai-mate/compare/0.5.0...0.6.0
[0.5.0]: https://github.com/konradmichalik/typo3-ai-mate/compare/0.4.0...0.5.0
[0.4.0]: https://github.com/konradmichalik/typo3-ai-mate/compare/0.3.0...0.4.0
[0.3.0]: https://github.com/konradmichalik/typo3-ai-mate/compare/0.2.0...0.3.0
[0.2.0]: https://github.com/konradmichalik/typo3-ai-mate/compare/0.1.0...0.2.0
[0.1.0]: https://github.com/konradmichalik/typo3-ai-mate/releases/tag/0.1.0
