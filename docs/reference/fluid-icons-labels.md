[Docs](../README.md) › [Reference](../reference.md) › Fluid, icons and labels

# Fluid, icons and labels

Template resolution, Fluid namespaces and ViewHelpers, icon and label lookups. Example outputs are abridged, see [Reference](../reference.md).

## `typo3-fluid-resolve`

Resolve the `templateRootPaths`/`partialRootPaths`/`layoutRootPaths` override chain for a plugin/view (e.g. `plugin.tx_news_pi1`) and report which physical template/partial/layout file wins: ordered candidate directories with `exists` flags plus the resolved file.

<details>
<summary>Find out which template file actually wins</summary>

```bash
vendor/bin/mate tools:call typo3-fluid-resolve --pageId=1 --plugin=plugin.tx_news_pi1 --template=List
```

Returns the ordered candidate directories with `exists` flags plus the resolved file, which is the answer to "my override is being ignored".

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "viewPath": "page",
    "viewPathFound": false,
    "candidateCount": 1,
    "candidates": [
      "plugin.tx_felogin_login"
    ],
    "_hint": "\"page\" declares no view.templateRootPaths/partialRootPaths/layoutRootPaths in the resolved TypoScript of page 1. candidates lists the view p…",
    "resolved": [],
    "templateRootPaths": [],
    "partialRootPaths": [],
    "…": "…"
  }
}
```

</details>

## `typo3-fluid-namespaces`

Which ViewHelper prefixes a template may use without declaring them, mapped to the PHP namespaces they resolve to in order. Takes no arguments. Read from the `ViewHelperResolver`, so on v14 it already reflects the merge of every package's `Configuration/Fluid/Namespaces.php` with the deprecated `TYPO3_CONF_VARS` registration and any `ModifyNamespacesEvent` listener.

<details>
<summary>Check a ViewHelper prefix before using it</summary>

```bash
vendor/bin/mate tools:call typo3-fluid-namespaces
```

Read from the `ViewHelperResolver`, so on v14 it already reflects every package's `Configuration/Fluid/Namespaces.php` merged with the deprecated registration and any `ModifyNamespacesEvent` listener.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "count": 3,
    "namespaces": {
      "core": [
        "TYPO3\\CMS\\Core\\ViewHelpers"
      ],
      "f": [
        "TYPO3Fluid\\Fluid\\ViewHelpers",
        "TYPO3\\CMS\\Fluid\\ViewHelpers"
      ],
      "formvh": [
        "TYPO3\\CMS\\Form\\ViewHelpers"
      ]
    },
    "_hint": "These prefixes resolve in every template without being declared, so a template knows which ones it may use. Every other namespace has to be …"
  }
}
```

</details>

## `typo3-viewhelpers`

Whether Fluid ViewHelpers such as `f:link.page` exist, which class each resolves to, and its registered arguments with type, required flag, default and description. `exists: false` is the answer, not an empty result: an unresolvable ViewHelper makes the whole template fail to parse. A miss carries the closest ViewHelper names of the same namespace as suggestions, an unknown prefix the closest global prefixes. Resolved through the runtime `ViewHelperResolver`, so global namespaces of every package and `ModifyNamespacesEvent` listeners apply.

<details>
<summary>Check a ViewHelper and its arguments before writing the tag</summary>

```bash
vendor/bin/mate tools:call typo3-viewhelpers --names=f:link.page,f:format.date
vendor/bin/mate tools:call typo3-viewhelpers --namespace=f
```

`acceptsUndeclaredArguments: true` marks a tag-based ViewHelper, which renders any argument it does not declare as a tag attribute. With `namespace` instead of `names` you get the ViewHelper names of that prefix only, derived from the classes the autoloader finds below its PHP namespaces. A namespace served by a resolver delegate cannot enumerate its ViewHelpers and is reported under `unlisted`. Only global namespaces are known; one a template declares with `xmlns` is outside the tool's reach.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "checked": 2,
    "viewHelpers": {
      "f:link.page": {
        "exists": true,
        "class": "TYPO3\\CMS\\Fluid\\ViewHelpers\\Link\\PageViewHelper",
        "arguments": {
          "absolute": {
            "type": "…",
            "required": "…",
            "description": "…"
          },
          "addQueryString": {
            "type": "…",
            "required": "…",
            "default": "…",
            "description": "…"
          },
          "additionalAttributes": {
            "type": "…",
            "required": "…",
            "description": "…"
          },
          "additionalParams": {
            "type": "…",
            "required": "…",
            "description": "…"
          },
          "argumentsToBeExcludedFromQueryString": {
            "type": "…",
            "required": "…",
            "description": "…"
          },
          "aria": {
            "type": "…",
            "required": "…",
            "description": "…"
          },
          "data": {
            "type": "…",
            "required": "…",
            "description": "…"
          },
          "language": {
            "type": "…",
            "required": "…",
            "description": "…"
          },
          "…": "…"
        },
        "acceptsUndeclaredArguments": true
      },
      "f:link.pag": {
        "exists": false,
        "suggestions": [
          "f:link.page",
          "f:link.email",
          "…"
        ],
        "_hint": "<f:link.pag> does not resolve to a ViewHelper class, so the template fails to parse."
      }
    }
  }
}
```

</details>

## `typo3-icons`

Whether icon identifiers are registered and which extension provides them. `registered: false` is the answer, not an empty result: an unregistered identifier renders no icon at all. A miss carries the closest registered identifiers as suggestions, so a half-remembered name is answered rather than denied; without arguments you get the identifier count grouped by leading segment.

<details>
<summary>Verify an icon identifier exists</summary>

```bash
vendor/bin/mate tools:call typo3-icons --identifiers=actions-add,actions-edit
vendor/bin/mate tools:call typo3-icons
```

`registered: false` is the answer, not an empty result: an unregistered identifier renders no icon at all. A miss carries the closest registered identifiers as suggestions.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "checked": 1,
    "identifiers": {
      "actions-add": {
        "registered": true,
        "providedBy": "core",
        "provider": "SvgSpriteIconProvider",
        "source": "EXT:core/Resources/Public/Icons/T3Icons/sprites/actions.svg#actions-plus"
      }
    }
  }
}
```

</details>

## `typo3-labels`

Whether label references resolve to a defined key, with the default text. `exists: false` is the answer, not an empty result: an `LLL:` reference to an undefined key renders as an empty string. A missing key carries the closest keys of the same file as suggestions, a missing file the label files the extension actually has. Labels are read through the `LocalizationFactory`, so `locallangXMLOverride` overrides apply. On v14 a translation domain reference such as `core.common:cancel` works too; on v13 it is answered with a hint.

<details>
<summary>Verify label keys and their translation</summary>

```bash
vendor/bin/mate tools:call typo3-labels --references=LLL:EXT:my_ext/Resources/Private/Language/locallang.xlf:plugin.title --locale=de
vendor/bin/mate tools:call typo3-labels --extension=my_ext
```

With `locale`, each label reports `translated` and the text the locale yields. A label counts as translated when that text differs from the default one, so a translation identical to the source reads as `translated: false`. With `extension` instead of `references` you get the extension's label files with their key count, translation locales and, on v14, their domain.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "checked": 1,
    "references": {
      "LLL:EXT:core/Resources/Private/Language/locallang_common.xlf:cancel": {
        "exists": true,
        "file": "EXT:core/Resources/Private/Language/locallang_common.xlf",
        "default": "Cancel",
        "translation": {
          "locale": "de",
          "translated": false,
          "value": "Cancel",
          "_hint": "Falls back to the default text: no \"de\" translation, or one identical to it."
        }
      }
    }
  }
}
```

</details>
