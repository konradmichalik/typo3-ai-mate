# Reference

Every tool this extension registers, what it answers, and a short use case for each. The routing table an assistant reads at session start lives in `INSTRUCTIONS.md`, which `mate discover` materializes into `mate/AGENT_INSTRUCTIONS.md`; this page is the version for humans.

All of them are read-only except `typo3-profiler-start`, `-stop` and `typo3-render-page`. See [Security](background/security.md).

The examples on the reference pages omit `--format=toon` for readability. An assistant should pass it on every call: see [tool surface](background/tool-surface.md) for what the default format costs.

The example outputs come from the TYPO3 v13 test instance and are abridged: long lists and strings are cut and marked with `…`, the `_security_notice` text is shortened to `…`, and the host name and the extension's commit hash are replaced with placeholders. Each example is a separate call with its own arguments, so it can differ from the commands above it and from the other examples. Where sibling tools share a shape, one example stands for them. `typo3-records`, `typo3-logs-last-error`, `typo3-logs-search`, `typo3-backend-log`, `typo3-ordering-lint`, `typo3-xclasses`, `typo3-render-page`, `typo3-profiler-start` and `typo3-profiler-stop` have none: they return nothing representative on the test instance or change state.

| Page | Tools |
| --- | --- |
| [Info and profiling](reference/profiling.md) | `typo3-info` (start here), the request profiler |
| [Pages, records and logs](reference/pages-and-logs.md) | Page composition, records, logs, backend log, rendering |
| [Schema and configuration](reference/schema-and-configuration.md) | TCA, database schema, FlexForm, TypoScript, TSconfig, backend permissions |
| [Fluid, icons and labels](reference/fluid-icons-labels.md) | Template resolution, namespaces, ViewHelpers, icons, labels |
| [Runtime wiring](reference/runtime.md) | Backend modules, middlewares, events, sites, routes, commands, scheduler, configuration, services, XCLASSes |
| [Upgrade](reference/upgrade.md) | Compatibility, wizards, extension scanner, changelog, deprecations |

## Clusters that may have nothing to report yet

All `typo3-*` tools are always callable: `mate`'s tool list is fixed at discovery time from the `#[MateTool]` attributes in this extension, nothing here changes it at runtime. Two clusters can still have nothing to report though. `typo3-profiler-latest` and `-triage` answer `{"unsupported": true, "reason": "..."}` while no profile exists, and `-get` and `-compare` do so for an unknown token, whereas `-list` and `-search` answer `{"profiles": []}`. The log tools (`typo3-logs-search`, `-tail`, `-by-level`) answer a normal empty payload (`totalMatched: 0`, `entries: []`) and `typo3-logs-last-error` answers `found: false`.

`typo3-info` reports the current state under `toolClusters` (evaluated fresh on every call, from the filesystem) with a reason for each, so an assistant can check first instead of finding out via a wasted call.

## Console commands

The tools shell out to the installation's own console through `Typo3CliRunner`. The `typo3-ai-mate:*` commands behind them print raw JSON and refuse to run in a Production context. They exist for the tools; `typo3-ai-mate:ordering:lint --strict` is also meant for CI. The profiler read tools and resources read profiles through the request profiler's `ProfileReader`, `typo3-profiler-status` reads the activation state file, and `typo3-profiler-start`/`-stop` call the profiler's own `profiler:activate`/`profiler:deactivate` commands.

| Tool | Command |
| --- | --- |
| `typo3-backend-modules` | `typo3-ai-mate:backend:modules` |
| `typo3-be-permissions` | `typo3-ai-mate:be-permissions` |
| `typo3-changelog-search` | `typo3-ai-mate:changelog:search` |
| `typo3-commands` | `typo3-ai-mate:commands:list` |
| `typo3-config` | `typo3-ai-mate:config:dump` |
| `typo3-db-schema` | `typo3-ai-mate:db-schema:dump` |
| `typo3-deprecations` | `typo3-ai-mate:upgrade:deprecations` |
| `typo3-events` | `typo3-ai-mate:events:list` |
| `typo3-extension-scanner` | `typo3-ai-mate:upgrade:scan` |
| `typo3-flexform` | `typo3-ai-mate:flexform:diff` |
| `typo3-fluid-namespaces` | `typo3-ai-mate:fluid:namespaces` |
| `typo3-fluid-resolve` | `typo3-ai-mate:fluid:resolve` |
| `typo3-icons` | `typo3-ai-mate:icons:lookup` |
| `typo3-info` | `typo3-ai-mate:info:dump` |
| `typo3-labels` | `typo3-ai-mate:labels:lookup` |
| `typo3-logs-last-error` | `typo3-ai-mate:logs:last-error` |
| `typo3-logs-search`<br>`typo3-logs-tail`<br>`typo3-logs-by-level` | `typo3-ai-mate:logs:search` |
| `typo3-middlewares` | `typo3-ai-mate:middlewares:list` |
| `typo3-ordering-lint` | `typo3-ai-mate:ordering:lint` |
| `typo3-xclasses` | `typo3-ai-mate:overrides:list` |
| `typo3-page` | `typo3-ai-mate:page:info` |
| `typo3-records` | `typo3-ai-mate:records:query` |
| `typo3-render-page` | `typo3-ai-mate:fe:render` |
| `typo3-route` | `typo3-ai-mate:route:resolve` |
| `typo3-scheduler` | `typo3-ai-mate:scheduler:tasks` |
| `typo3-service` | `typo3-ai-mate:service:detail` |
| `typo3-site` | `typo3-ai-mate:site:dump` |
| `typo3-backend-log` | `typo3-ai-mate:syslog:search` |
| `typo3-tca` | `typo3-ai-mate:tca:dump` |
| `typo3-tsconfig` | `typo3-ai-mate:tsconfig:dump` |
| `typo3-typoscript` | `typo3-ai-mate:typoscript:dump` |
| `typo3-upgrade-compatibility` | `typo3-ai-mate:upgrade:compatibility` |
| `typo3-upgrade-wizards` | `typo3-ai-mate:upgrade:wizards` |
| `typo3-viewhelpers` | `typo3-ai-mate:fluid:viewhelpers` |

## `typo3-ai-mate:install`

One-command onboarding: runs `mate init` and `mate discover`, see [Connect an assistant](usage.md#connect-an-assistant).

| Option | Effect |
| --- | --- |
| `--dry-run` | Report every planned step without running anything |

```bash
vendor/bin/typo3 typo3-ai-mate:install
```
