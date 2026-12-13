# AGENTS.md

Guidance for coding agents working in this repository.

## Project overview

`konradmichalik/typo3-ai-mate` is a dev-only TYPO3 extension and `symfony/ai-mate` bridge. It exposes the resolved runtime state of a TYPO3 installation (TCA, pages, TypoScript, middlewares, logs, request profiles) to AI coding assistants through the `symfony/ai-mate` CLI. Extension key: `typo3_ai_mate`.

- PHP: `~8.2.0 || ~8.3.0 || ~8.4.0 || ~8.5.0 || ~8.6.0`
- TYPO3: `^13.4 || ^14.3` (core, backend, fluid, install)
- `symfony/ai-mate`: `^0.15`
- License: GPL-2.0-or-later

## Structure

```text
Classes/
  Mcp/            Tool and resource classes exposed through ai-mate (scan dir in composer.json)
  Command/        TYPO3 CLI commands backing the tools
  Service/        Resolvers (Fluid, site URL, TypoScript)
  Support/        Helpers (redaction, tree building, cluster gate)
  Log/            Log processors
  DependencyInjection/  Compiler passes (service tag map for typo3-service --tag)
  Mate/           Providers and CLI runner for the Mate container
  Configuration.php
Configuration/    Services.yaml, Services.php (compiler passes), Mate.php
Tests/
  Unit/           Unit tests (phpunit.xml)
  Functional/     Functional tests (phpunit.functional.xml)
  Acceptance/     Fixtures for the DDEV test instances
  CGL/            Separate composer project for code style, static analysis and rector
INSTRUCTIONS.md   Tool instructions shipped to assistants via extra.ai-mate.instructions (always loaded, size budget enforced by a unit test)
skills/           On-demand Agent Skills shipped via extra.ai-mate.skills (coding conventions, major upgrade)
docs/             Documentation on the repo-docs chapter catalog, indexed in docs/README.md
.ddev/            DDEV setup with multi-version TYPO3 instances under .Build/
```

The `Classes/Mcp` tools are read-only views of runtime state, except `typo3-profiler-start`, `-stop` and `typo3-render-page`. Application-derived output is wrapped as untrusted data, `typo3-records` redacts backend user PII, `typo3-backend-log` never returns user ids or IP addresses and `typo3-render-page` guards against SSRF. Keep these guarantees when changing or adding tools.

A change to a tool, its output or a command updates the matching page under `docs/` in the same commit.

`INSTRUCTIONS.md` is loaded into every session and capped by `Tests/Unit/InstructionsBudgetTest.php` (6,500 bytes). Put detail that only matters for one task into a skill under `skills/<name>/SKILL.md` (front matter `name` equal to the directory, description under 250 characters), not into `INSTRUCTIONS.md`. Check with `vendor/bin/mate skills:list`.

## Development commands

Setup needs DDEV (see `CONTRIBUTING.md`):

```bash
composer install
ddev add-on get konradmichalik/ddev-typo3-multi-version-extension
ddev restart
ddev install all          # TYPO3 v13 and v14 under .Build/
ddev mate-setup           # register the tools in each instance
ddev mate-smoke 13        # call every tool through vendor/bin/mate (13 or 14)
```

Code quality runs in the separate `Tests/CGL` project. Its `composer.lock` is committed and updated by Renovate, so tool releases only reach CI through a Renovate PR:

```bash
composer cgl install
composer cgl lint          # composer normalize, editorconfig, PHP-CS-Fixer (dry run)
composer cgl fix
composer cgl sca           # PHPStan
composer cgl migration     # Rector
composer cgl analyze       # composer-dependency-analyser
```

Release: `composer bump-version <version>` updates `composer.json`, `composer.lock` and `ext_emconf.php`. Edit `CHANGELOG.md` by hand (see `CONTRIBUTING.md`).

## Testing

```bash
composer test:unit                  # unit tests, no coverage
ddev composer test:functional       # functional tests, need a database, run inside DDEV
composer test                       # unit and functional
ddev composer test:coverage         # merged coverage in .Build/coverage (pcov)
```

- Unit tests use `phpunit.xml`, functional tests use `phpunit.functional.xml` (database defaults inside, CI overrides them).
- CI runs the tests through a reusable workflow on PHP 8.2 to 8.6, TYPO3 13.4 and 14.3, with highest and lowest dependencies.
- Add tests for every change and keep the suite green.

## Code style and static analysis

- PHP-CS-Fixer with `konradmichalik/php-cs-fixer-preset` (`Tests/CGL/.php-cs-fixer.php`).
- PHPStan at level max with `konradmichalik/phpstan-typo3-preset` and a baseline (`Tests/CGL/phpstan.neon`, `phpstan-baseline.neon`).
- Dead code detection: `shipmonk/dead-code-detector` with `konradmichalik/phpstan-typo3-dead-code` and the ttt rules from `konradmichalik/ttt-phpstan`, included by hand in `Tests/CGL/phpstan.neon` (no extension installer). `sca` passes `--autoload-file=../../vendor/autoload.php`, which the detector needs to see the project's dependencies
- Usages from `Tests/` do not keep code alive (`usageExcluders.tests`), so a method that only a test calls is reported. Entry points that Mate calls through reflection are marked by `Tests/CGL/phpstan/MateEntrypointProvider.php`: methods with a Mate attribute (`MateTool`, `MateResource`, `MateResourceTemplate`) and all cases of the enums in `Classes/Mcp/Enum`. A new attribute type or enum location needs an update there, not a baseline entry
- Dead code findings are fixed by deleting the code, by `@api` in the PHPDoc for a method that is public API of the extension, or by a provider. The baseline holds no `shipmonk.dead*` entries, a new one needs a reason in the pull request. `deadProperties.neverRead` stays on, a value object that is only read by serialisation gets a read in its test instead of an ignore
- Rector (`Tests/CGL/rector.php`) and `composer-dependency-analyser`.
- `.editorconfig` is enforced via `ec`. `composer.json` is normalized with `ergebnis/composer-normalize`.
- CI runs CGL, the security workflow and the tests through reusable workflows.
- Read the current time with `Command\Support\Clock::now()`, which uses the TYPO3 date aspect. `time()`, `date()` without a timestamp and `new DateTimeImmutable()` without an argument are disallowed in `Classes/` by `konradmichalik/phpstan-typo3-preset`, tests are exempt. `Classes/Mate/ProfilerStateProvider.php` is the only baselined `time()`, because Mate runs outside the TYPO3 request and has no `Context`. Tests that reach this code need `#[FreezeTime('now')]` from `konradmichalik/ttt`, otherwise TYPO3 reports `Undefined global variable $EXEC_TIME`
- PHPStan policy (decided locally, upstream `typo3-extension-template#2` is still open): level stays `max`, and `Tests/CGL/phpstan.neon` sets no overrides of the preset limits (cognitive complexity and others). Refactor instead of raising a limit.
- Baseline policy: `Tests/CGL/phpstan-baseline.neon` is only for what cannot be fixed cheaply, every entry or group of entries carries a one-line reason as a neon comment, new production code never adds an entry. Today: the `time()` in `ProfilerStateProvider` and the `@unlink`/`@rmdir` cleanup in `Tests/Unit`. Regenerating with `--generate-baseline` drops the comments, so restore them from this list afterwards. Read files that may be missing through `Support\ReadableFile` instead of `@file_get_contents`.
- Exception codes are checked by `konradmichalik/phpstan-exception-codes`: every `throw` needs a code between `1000000000` and `2147483647`, and a code is thrown in one place only

## Git workflow

- Commit format: `<type>: <description>`
- The type is mandatory on commits and on PR titles. `.github/workflows/pr-labels.yml` turns it into a label and `.github/release.yml` sorts the generated release notes by it: `feat` and `perf` are Improved, `fix` is Fixed, `docs` is Documentation, `chore(deps)` is Dependencies, the rest is Changed. The scope `security` (`fix(security):`) marks a security fix, a `!` (`feat!:`) a breaking change
- Types: `feat`, `fix`, `refactor`, `docs`, `test`, `chore`, `perf`, `ci`
- Releases have no branch and no pull request: commit `release: version <x.y.z>` directly on `main`, tag exactly that commit, push both.
- No co-author trailers
- One commit per logical change
- Create a feature branch and open a pull request with a clear description.
