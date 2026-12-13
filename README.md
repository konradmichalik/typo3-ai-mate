<div align="center">

![Extension icon](Resources/Public/Icons/Extension.png)

# TYPO3 extension `typo3_ai_mate`

[![Packagist](https://img.shields.io/packagist/v/konradmichalik/typo3-ai-mate?label=version&logo=packagist)](https://packagist.org/packages/konradmichalik/typo3-ai-mate)
![TYPO3](https://img.shields.io/badge/TYPO3-13.4%20%7C%2014.3-orange.svg)
[![Supported PHP Versions](https://img.shields.io/packagist/dependency-v/konradmichalik/typo3-ai-mate/php?logo=php)](https://packagist.org/packages/konradmichalik/typo3-ai-mate)
[![CGL](https://img.shields.io/github/actions/workflow/status/konradmichalik/typo3-ai-mate/cgl.yml?label=cgl&logo=github)](https://github.com/konradmichalik/typo3-ai-mate/actions/workflows/cgl.yml)
[![Coverage](https://coveralls.io/repos/github/konradmichalik/typo3-ai-mate/badge.svg?branch=main)](https://coveralls.io/github/konradmichalik/typo3-ai-mate)
[![Tests](https://img.shields.io/github/actions/workflow/status/konradmichalik/typo3-ai-mate/tests.yml?label=tests&logo=github)](https://github.com/konradmichalik/typo3-ai-mate/actions/workflows/tests.yml)
[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE.md)

</div>

AI assistants normally read your raw source and config files and guess at the result. But the state that actually matters, the merged TCA, the resolved TypoScript of a page, the real PSR-15 middleware order, whether a request was cached, is computed at runtime and cannot be reliably inferred from files alone.

This _dev-only_ extension hands the assistant that already-resolved state instead, through [`symfony/ai-mate`](https://github.com/symfony/ai-mate)'s `mate` CLI. It is usually cheaper too: a compact resolved summary costs far fewer tokens than having the assistant read and reason over the raw sources.

> [!WARNING]
> This package is in early development stage and may change significantly in the future. I am working steadily to release a stable version as soon as possible.

> [!IMPORTANT]
> This package is **disabled in the Production application context** (`Environment::getContext()->isProduction()`) for every tool that shells out to the console and for direct console calls. The 9 profiler tools and the profiler resources do not pass this gate. Development, including sub-contexts like `Development/DDEV`, and Testing are allowed. Tool calls see the `TYPO3_CONTEXT` of the Mate process. When it is not set there, they assume `Development`, unlike TYPO3 itself, which assumes `Production`. See [application context](docs/background.md#application-context).

## ✨ Features

- **45 diagnostic tools** over the resolved runtime state: TCA, page composition, records, TypoScript, TSconfig, Fluid resolution, PSR-15 and PSR-14 chains, logs, per-request profiles, DI services and more. All but three are [read-only](docs/background/security.md#read-only-by-default). See the [tool reference](docs/reference.md).
- **Answers, not empty structures.** A miss reports `registered: false` or `unsupported` with a reason, so an assistant stops instead of retrying with different arguments.
- **Prompt-injection aware.** Output captured from the installation arrives wrapped as [untrusted data](docs/background/security.md#untrusted-data), never as instructions.
- **Diagnose without booting TYPO3 twice.** The tools shell out to the installation's own console, so they report what it actually computed. See [how it works](docs/background.md).
- **Upgrade support**: static breaking-change scan, outstanding wizards, runtime deprecations with own-code origins, and offline changelog search. See [use cases](docs/usage.md).

## 🔥 Installation

### Requirements

* TYPO3 13.4 LTS & 14.3 LTS
* PHP 8.2+
* Composer mode

### Composer

[![Packagist](https://img.shields.io/packagist/v/konradmichalik/typo3-ai-mate?label=version&logo=packagist)](https://packagist.org/packages/konradmichalik/typo3-ai-mate)
[![Packagist Downloads](https://img.shields.io/packagist/dt/konradmichalik/typo3-ai-mate?color=brightgreen)](https://packagist.org/packages/konradmichalik/typo3-ai-mate)

```bash
composer require --dev konradmichalik/typo3-ai-mate
```

> [!NOTE]
> Requiring `typo3-ai-mate` automatically pulls in `symfony/ai-mate` (the `mate` CLI) and [`konradmichalik/typo3-request-profiler`](https://packagist.org/packages/konradmichalik/typo3-request-profiler) (the profile source for the `typo3-profiler-*` tools). No separate installs needed.

### TER

[![TER version](https://typo3-badges.dev/badge/typo3_ai_mate/version/shields.svg)](https://extensions.typo3.org/extension/typo3_ai_mate)
[![TER downloads](https://typo3-badges.dev/badge/typo3_ai_mate/downloads/shields.svg)](https://extensions.typo3.org/extension/typo3_ai_mate)

Download the zip file from [TYPO3 extension repository (TER)](https://extensions.typo3.org/extension/typo3_ai_mate).

## 🚀 Quick start

One command scaffolds the Mate workspace and materializes the agent instructions:

```bash
vendor/bin/typo3 typo3-ai-mate:install
```

That is all it does: it runs `mate init` and `mate discover`. Re-run it after every `composer update` so changed tool descriptions reach `mate/AGENT_INSTRUCTIONS.md`, then reload your assistant.

There is no server process to connect to. Your assistant calls the tools by running `vendor/bin/mate tools:call <name> --<param>=<value> --format=toon` as a shell command, guided by a managed `CLAUDE.md`/`AGENTS.md` block that `mate init` writes. An assistant that reads only its own file, such as `.cursor/rules`, needs that import added by hand.

See [connecting an assistant](docs/usage.md) for what exactly gets written, the Agent Skills that come along, and what to clean up when upgrading from 0.4 or earlier.

## 📖 How it works

The `typo3-*` tools run in the Mate process, invoked per call by `vendor/bin/mate tools:call`. They boot no TYPO3: they reach it by shelling out to `vendor/bin/typo3 <command>` and reading its JSON, or by reading profile artifacts directly.

```mermaid
flowchart LR
    A["AI agent (e.g. Claude)"] -->|"vendor/bin/mate tools:call"| B["Mate process (typo3-* tools)"]
    B -->|shell out| C["TYPO3 process (vendor/bin/typo3)"]
    C -->|JSON| B
```

Details, including why tool descriptions cannot carry runtime state, are in [how it works](docs/background.md).

## 📚 Documentation

| Page | What is inside |
| --- | --- |
| [Tool reference](docs/reference.md) | Every tool, what it answers, and which clusters can come back empty |
| [Connecting an assistant](docs/usage.md) | What `mate init`/`discover` write, Agent Skills, upgrading from 0.4 |
| [How it works](docs/background.md) | The two-process architecture and why descriptions are static |
| [Security](docs/background/security.md) | Trust boundary, guards, and the untrusted-data envelope |
| [Use cases](docs/usage.md) | Slow page, error page, major upgrade, and the `request_id` anchor |
| [Extending](docs/extending.md) | Writing your own `typo3-*` tool against `Typo3CliRunner` |
| [Tool surface](docs/background/tool-surface.md) | What the tool count costs a session, measured rather than argued |
| [Related projects](docs/background/comparison.md) | How this compares to dev-companion, the MCP servers that write content, and other ai-mate bridges |

## 🧑‍💻 Contributing

Please have a look at [`CONTRIBUTING.md`](CONTRIBUTING.md). Changes worth knowing about are recorded in [`CHANGELOG.md`](CHANGELOG.md).

## ⭐ License

This project is licensed under [GNU General Public License 2.0 (or later)](LICENSE.md).
