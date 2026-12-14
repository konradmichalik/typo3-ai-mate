[Docs](../README.md) › [Reference](../reference.md) › Upgrade

# Upgrade

Compatibility, outstanding wizards, the extension scanner, the changelog and runtime deprecations. Example outputs are abridged, see [Reference](../reference.md).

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

List pending and completed upgrade wizards: outstanding DB/config migrations.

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

Statically scan an extension (or all non-core extensions) against the core breaking/deprecation matchers. Returns a compact summary by default (matches grouped by message with strong/weak counts and the affected files, plus a per-origin rollup when scanning all); pass `mode=full` for individual matches with line content, and `ownOnly=true` to skip third-party (vendor) packages when scanning all extensions (ignored when an extension key is given).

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

Report runtime deprecation notices, deduplicated and counted, most frequent first. `limit` (default 30) caps the list; `totalDistinct` is the real count and `_truncated: true` says that distinct deprecations were left out or that a log file was larger than the last megabyte that is read. Each one carries `origins`: the likely caller in own code. With deprecation logging enabled, a dev-only log processor records the caller's backtrace at log time for a high-confidence file:line; otherwise it falls back to a class-aware static reverse search across own PHP/Fluid files.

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
