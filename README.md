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

> [!IMPORTANT]
> This package is **disabled in the Production application context** (`Environment::getContext()->isProduction()`) for every tool that shells out to the console and for direct console calls. The 9 profiler tools and the profiler resources do not pass this gate. Development, including sub-contexts like `Development/DDEV`, and Testing are allowed. Tool calls see the `TYPO3_CONTEXT` of the Mate process. When it is not set there, they assume `Development`, unlike TYPO3 itself, which assumes `Production`. See [application context](https://github.com/konradmichalik/typo3-ai-mate/blob/main/docs/background.md#application-context).

## ✨ Features

- **45 diagnostic tools** over the resolved runtime state: TCA, page composition, records, TypoScript, TSconfig, Fluid resolution, PSR-15 and PSR-14 chains, logs, per-request profiles, DI services and more. All but three are [read-only](https://github.com/konradmichalik/typo3-ai-mate/blob/main/docs/background/security.md#read-only-by-default). See the [tool reference](https://github.com/konradmichalik/typo3-ai-mate/blob/main/docs/reference.md).
- **Answers, not empty structures.** A miss reports `registered: false` or `unsupported` with a reason, so an assistant stops instead of retrying with different arguments.
- **Prompt-injection aware.** Output captured from the installation arrives wrapped as [untrusted data](https://github.com/konradmichalik/typo3-ai-mate/blob/main/docs/background/security.md#untrusted-data), never as instructions.
- **Diagnose without booting TYPO3 twice.** The tools shell out to the installation's own console, so they report what it actually computed. See [how it works](https://github.com/konradmichalik/typo3-ai-mate/blob/main/docs/background.md#how-it-works).
- **Upgrade support**: static breaking-change scan, outstanding wizards, runtime deprecations with own-code origins, and offline changelog search. See [Prepare a major upgrade](https://github.com/konradmichalik/typo3-ai-mate/blob/main/docs/usage.md#prepare-a-major-upgrade).

## 🔥 Installation

> [!WARNING]
> This package is in early development stage and may change significantly in the future. I am working steadily to release a stable version as soon as possible.

### Requirements

- TYPO3 13.4 LTS & 14.3 LTS
- PHP 8.2+
- Composer mode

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

It runs `mate init` and `mate discover`. Re-run it after every `composer update`, then reload your assistant. Assistants that read only their own file, such as `.cursor/rules`, need the import added by hand. Details in [Connect an assistant](https://github.com/konradmichalik/typo3-ai-mate/blob/main/docs/usage.md#connect-an-assistant); upgrading from 0.4 or earlier needs a [cleanup](https://github.com/konradmichalik/typo3-ai-mate/blob/main/docs/migration.md).

## 📚 Documentation

| Chapter | What's inside |
| --- | --- |
| [Usage](https://github.com/konradmichalik/typo3-ai-mate/blob/main/docs/usage.md) | Connecting an assistant, Agent Skills, and the flows for a slow page, an error page and a major upgrade |
| [Reference](https://github.com/konradmichalik/typo3-ai-mate/blob/main/docs/reference.md) | Every tool, what it answers, and the console commands behind them |
| [Extending](https://github.com/konradmichalik/typo3-ai-mate/blob/main/docs/extending.md) | Writing your own `typo3-*` tool against `Typo3CliRunner` |
| [Migration](https://github.com/konradmichalik/typo3-ai-mate/blob/main/docs/migration.md) | Upgrading from 0.4 or earlier |
| [Background](https://github.com/konradmichalik/typo3-ai-mate/blob/main/docs/background.md) | How it works, security, tool surface and comparison with related projects |

## 🧑‍💻 Contributing

Please have a look at [`CONTRIBUTING.md`](CONTRIBUTING.md). Changes worth knowing about are recorded in [`CHANGELOG.md`](CHANGELOG.md).

## ⭐ License

This project is licensed under [GNU General Public License 2.0 (or later)](LICENSE.md).
