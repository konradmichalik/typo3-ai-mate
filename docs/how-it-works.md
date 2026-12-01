# How it works

The `typo3-*` tools run in the **Mate process** (its own Symfony DI container, `Configuration/Mate.php`), invoked per call by `vendor/bin/mate tools:call`. They boot no TYPO3; they reach it by shelling out to `vendor/bin/typo3 <command>` (stdout→JSON, see [application context](#application-context)) via the `Typo3CliRunner` service, or by reading profile artifacts directly. The console commands run in the **TYPO3 process** (TYPO3 DI, `Configuration/Services.yaml`) and emit raw JSON.

```mermaid
flowchart LR
    A["AI agent (e.g. Claude)"] -->|"vendor/bin/mate tools:call"| B["Mate process (typo3-* tools)"]
    B -->|shell out| C["TYPO3 process (vendor/bin/typo3)"]
    C -->|JSON| B
```

## Application context

`Typo3CliRunner` passes the `TYPO3_CONTEXT` of the Mate process through to the console, so a `Development/DDEV` installation is inspected as `Development/DDEV` and `typo3-info` reports the full context string. Only an unset or empty variable falls back to `Development`. That differs from TYPO3 itself, which assumes `Production` when no context is set, and it is deliberate: a local setup without an exported context keeps working. A `Production` context reaches the command gate and is refused with an error, `Testing` is allowed.

A project that sets the context only in a `.env` file loaded at boot, or only through the web server (`SetEnv`), has no variable in the Mate process, so the fallback applies and shadows it. On a production host configured that way, the gate does not stop tool calls. Export `TYPO3_CONTEXT` for the Mate process instead, for example `TYPO3_CONTEXT=Development/Local vendor/bin/mate tools:call typo3-info`.

## Caches

Every tool call boots a fresh console process, but that process reads the same caches the site does. TYPO3 core keeps the TCA schemata (`Schema/TcaSchemaFactory.php`) and the site configuration (`Configuration/SiteConfiguration.php`) in the `core` cache, and the compiled DI container in its own cache. After an edit to TCA, a `Services.yaml`, `ext_localconf.php` or site configuration, a tool can therefore describe the state from before the edit, which reads as "the change did not work". Run `vendor/bin/typo3 cache:flush` first, then call the tool again.

There is deliberately no flush tool, because the tools stay read-only, and no staleness detection from file modification times. The assistant instructions carry one line about it instead.

## Tool descriptions are static

A `#[MateTool(description: …)]` argument must be a PHP compile-time constant, and unlike mcp/sdk's old `#[McpTool]`, ai-mate v0.13's discovery classes (`ReflectionDiscoverer`, `CapabilityRegistry`) are `final` with no interface — there is no seam left to decorate discovery and splice runtime state into a description or hide a tool from the list, the way `Mate\DescriptionAwareDiscoverer` (removed) used to for the profiler/logs clusters.

State that used to live in a description suffix (e.g. "no profiles exist yet") now lives only in two places:

- **`typo3-info`'s `toolClusters`** (`Command\InfoCommand::describeToolClusters()`, backed by `Support\ToolClusterGate`/`Support\RuntimeArtifacts`) reports whether the profiler/logs clusters currently have anything to report, evaluated fresh on every call. Purely advisory — every tool stays registered and callable regardless.
- **The tool's own runtime response.** Calling a tool with nothing behind it (e.g. `typo3-profiler-latest` before any profile exists) answers `ToolResult::from(['error' => '...'])`/`::untrusted(...)`, which `ToolResult` turns into `{"unsupported": true, "reason": "..."}` — an honest miss rather than a wasted guess.

If you add a tool whose usefulness depends on runtime state, follow this pattern: keep the `#[MateTool]` description static and general, and have the method itself report `unsupported`/`reason` when its precondition is not met.
