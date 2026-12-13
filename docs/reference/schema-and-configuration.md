[Docs](../README.md) › [Reference](../reference.md) › Schema and configuration

# Schema and configuration

TCA, database schema, FlexForms, TypoScript, TSconfig and backend permissions as TYPO3 resolved them. Example outputs are abridged, see [Reference](../reference.md).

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

Reconcile a record's stored FlexForm against the data structure currently valid for it, resolved through `FlexFormTools` from the record's own pointer field. Reports `orphaned` values (stored but no longer declared, so silently ignored at runtime, which is what a renamed field looks like) and `missing` fields (declared but not stored, so the default applies). A record without a FlexForm answers `hasFlexForm: false` rather than an empty structure. When the table has several FlexForm columns, name one with `field`. Sections and containers are not descended into and show a placeholder. Values of a column that `typo3-records` withholds, such as `sys_file_storage.configuration`, come back as `***` with their field names kept.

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

Dump the resolved Page TSconfig (rootline-merged: `mod.*`, `TCEFORM`, `TCEMAIN`, RTE) or User TSconfig: the backend configuration layer that no single file reveals. Scope large output with a dotted path, e.g. `mod.web_layout`. Secrets are masked like in [`typo3-typoscript`](#typo3-typoscript).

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
