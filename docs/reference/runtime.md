[Docs](../README.md) › [Reference](../reference.md) › Runtime wiring

# Runtime wiring

Backend modules, middlewares, events, sites, routing, console commands, scheduler, configuration, services and XCLASSes. Example outputs are abridged, see [Reference](../reference.md).

## `typo3-backend-modules`

Registered backend modules with their parent, route path, access level and *resolved* navigation component: a submodule declaring `inheritNavigationComponent` reports its parent's, which its own `Configuration/Backend/Modules.php` does not show. Takes no arguments, applies no user context.

<details>
<summary>See a submodule's inherited navigation component</summary>

```bash
vendor/bin/mate tools:call typo3-backend-modules
```

A submodule declaring `inheritNavigationComponent` reports its parent's resolved component, which its own `Configuration/Backend/Modules.php` does not show.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "count": 42,
    "modules": {
      "about": {
        "parent": "help",
        "path": "/module/help/about",
        "access": "user"
      },
      "backend_user_management": {
        "parent": "system",
        "path": "/module/system/user-management",
        "access": "admin"
      },
      "dashboard": {
        "path": "/module/dashboard",
        "access": "user"
      },
      "extensionmanager": {
        "parent": "tools",
        "path": "/module/tools/extensionmanager",
        "access": "systemMaintainer"
      },
      "file": {
        "path": "/module/file",
        "navigationComponent": "@typo3/backend/tree/file-storage-tree-container"
      },
      "help": {
        "path": "/module/help"
      },
      "media_management": {
        "parent": "file",
        "path": "/module/file/list",
        "navigationComponent": "@typo3/backend/tree/file-storage-tree-container",
        "access": "user"
      },
      "page_preview": {
        "parent": "web",
        "path": "/module/web/viewpage",
        "navigationComponent": "@typo3/backend/tree/page-tree-element",
        "access": "user"
      },
      "…": "…"
    },
    "_hint": "navigationComponent is the resolved value: a submodule declaring inheritNavigationComponent takes its parent's, which Configuration/Backend/…"
  }
}
```

</details>

## `typo3-middlewares`

List the resolved PSR-15 middleware order.

<details>
<summary>Read the real PSR-15 order</summary>

```bash
vendor/bin/mate tools:call typo3-middlewares --stack=frontend
vendor/bin/mate tools:call typo3-middlewares --stack=backend
```

The resolved order after every `Configuration/RequestMiddlewares.php` has been merged and sorted, which no single file shows.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "stack": "frontend",
    "middlewares": [
      {
        "identifier": "typo3-request-profiler/performance-profiler",
        "target": "KonradMichalik\\Typo3RequestProfiler\\Middleware\\PerformanceProfilerMiddleware"
      },
      {
        "identifier": "typo3/cms-frontend/content-length-headers",
        "target": "TYPO3\\CMS\\Frontend\\Middleware\\ContentLengthResponseHeader"
      },
      "…"
    ]
  }
}
```

</details>

## `typo3-events`

List the resolved PSR-14 event listener registry.

<details>
<summary>See who already listens to an event</summary>

```bash
vendor/bin/mate tools:call typo3-events --pattern=ModifyRecordListRecordActions
```

Reads the PSR-14 registry only. It says nothing about legacy `SC_OPTIONS` hook arrays.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "events": [
      {
        "event": "Symfony\\Component\\Messenger\\Event\\WorkerRunningEvent",
        "listeners": [
          {
            "identifier": "…",
            "service": "…",
            "method": "…"
          }
        ]
      },
      {
        "event": "Symfony\\Component\\Messenger\\Event\\WorkerStartedEvent",
        "listeners": [
          {
            "identifier": "…",
            "service": "…",
            "method": "…"
          }
        ]
      },
      "…"
    ],
    "eventCount": 57,
    "_truncated": false
  }
}
```

</details>

## `typo3-ordering-lint`

Find `before`/`after` identifiers of middlewares and event listeners that match nothing or that TYPO3 ignores.

<details>
<summary>Catch an ordering constraint that TYPO3 silently dropped</summary>

```bash
vendor/bin/mate tools:call typo3-ordering-lint
```

TYPO3 ignores a `before` or `after` identifier that matches no registered entry, so the constraint vanishes without a message, for example when a core middleware identifier is removed in a newer version. Each finding names the `kind` (`middleware` or `listener`), the `scope` (the stack or the event class), the declaring `identifier`, the `relation`, the `reference` and the `reason`. The reason `no-match` means the reference matches nothing. The reason `not-a-list` means a middleware declares `before` or `after` as a string instead of a list: `DependencyOrderingService` replaces any non-array value with an empty list, so the whole constraint is lost and the `reference` holds the trimmed string. Event listener tags take comma-separated strings, so there a string is split and each part is checked. References are matched per stack and per event, as TYPO3 orders them. A listener service that registers several methods is checked per method, each only for its own event. A listener without an explicit `identifier` is known by its service id. Disabled middlewares still count as present.

Listener ordering is resolved while the container is built, so the attributes are read from the recorded tag map (see [`typo3-service`](#typo3-service)) and matched against the listener registry. Listeners added at runtime through `ListenerProvider::addListener()` carry no ordering and are not checked. Outside the Mate tool, `vendor/bin/typo3 typo3-ai-mate:ordering:lint --strict` exits non-zero when a finding exists, for CI.

</details>

## `typo3-site`

Configured sites: identifier, base URL, root page id, languages (id, locale, base path, title) and error handling. Also resolves a page id to its absolute frontend URL (`frontendUrl`, plus the `backendUrl` of the page in the list module), which is what `typo3-render-page` needs; `pageId=0` takes the root page of the first site. `identifier` limits the listing to one site.

<details>
<summary>Resolve a page id to a URL without rendering it</summary>

```bash
vendor/bin/mate tools:call typo3-site
vendor/bin/mate tools:call typo3-site --pageId=42 --language=1
```

Use this instead of `typo3-render-page` when you only want the URL and not the request and its side effects.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "sites": [
      {
        "identifier": "main",
        "base": "/",
        "rootPageId": 1,
        "languages": [
          {
            "id": "…",
            "locale": "…",
            "base": "…",
            "title": "…"
          }
        ],
        "errorHandling": []
      }
    ]
  }
}
```

</details>

## `typo3-route`

The reverse of `typo3-site --pageId`: which page a URL hits, and why. The URL goes through the site router the frontend uses, so you get the matched site, language and page (id, slug, doktype, page type) plus the arguments a route enhancer produced, split into `staticArguments`, `dynamicArguments` and `queryArguments`. A matching `sys_redirect` entry is checked first, as the frontend does, and `outcome: redirect` means it wins over the page match. No request is sent.

<details>
<summary>Find out which page and plugin action a URL reaches</summary>

```bash
vendor/bin/mate tools:call typo3-route --url=https://example.com/news/my-article
vendor/bin/mate tools:call typo3-route --url=/products/widget
```

For an Extbase detail URL, `routeArguments` carries the plugin namespace with controller, action and the record argument, e.g. `{"tx_news_pi1": {"action": "detail", "controller": "News", "news": "5"}}`. A path without a host is tried against every configured site base in order. `outcome: no-match` is an answer, not an empty result: `reason` says whether the site, the language or the page slug did not match, and `closestBase` names the configured base nearest to the URL. Redirects are only checked when EXT:redirects is installed, which `redirectsAvailable` states. The `target` of a redirect is reported as stored, e.g. `t3://page?uid=2`. A redirect whose target is the requested URL itself carries `ignored` and does not win, since the frontend serves the page then.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "url": "http://localhost/",
    "outcome": "page",
    "redirectsAvailable": false,
    "redirect": null,
    "site": {
      "identifier": "main",
      "base": "/",
      "rootPageId": 1
    },
    "language": {
      "id": 0,
      "locale": "en-US",
      "base": "/"
    },
    "page": {
      "id": 1,
      "title": "N+1 Demo",
      "slug": "/",
      "doktype": 1,
      "type": "0"
    },
    "routeArguments": [],
    "…": "…"
  }
}
```

</details>

## `typo3-commands`

All registered console commands with name, description and synopsis, including those from third-party extensions. Read this instead of guessing CLI commands from another framework or TYPO3 version.

<details>
<summary>Check a command exists before suggesting it</summary>

```bash
vendor/bin/mate tools:call typo3-commands --pattern=cache
vendor/bin/mate tools:call typo3-commands --ownOnly=true
```

`--ownOnly=true` hides core and vendor commands, leaving what this project itself registers.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "commands": [
      {
        "name": "typo3-ai-mate:backend:modules",
        "description": "Registered backend modules with their parent and resolved navigation component, as JSON.",
        "synopsis": "typo3-ai-mate:backend:modules"
      },
      {
        "name": "typo3-ai-mate:be-permissions",
        "description": "Effective permissions of a backend user or group (merged group data, mounts, page bits, editable fields) as JSON.",
        "synopsis": "typo3-ai-mate:be-permissions [options]"
      },
      "…"
    ],
    "commandCount": 35
  }
}
```

</details>

## `typo3-scheduler`

Scheduler task status, the answer to "why did my task not run?". Lists every task with uid, type, title, description, group, last and next execution and the last failure message, each with a `flags` list: `disabled`, `group-hidden`, `failed`, `running`, `stale-running` (the running marker is older than the scheduler's `maxLifetime`, so the process is presumably dead) and `invalid` (the task can no longer be restored, with the error). `schedulerLastRun` says when the scheduler itself last ran, or `recorded: false` if it never has. `uid` returns one task with its recurrence (single or recurring, interval or cron expression, parallel execution), last execution context and failure code. Task arguments are never returned, since they often hold credentials; description and failure message are redacted. Without EXT:scheduler the tool answers `installed: false`.

<details>
<summary>Find out why a task did not run</summary>

```bash
vendor/bin/mate tools:call typo3-scheduler
vendor/bin/mate tools:call typo3-scheduler --uid=3
```

Check `schedulerLastRun` first: if the scheduler has not run for a while, no task runs, whatever its flags say. Read-only; running or editing a task is not exposed.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "installed": false,
    "_hint": "EXT:scheduler is not installed, so there are no scheduler tasks."
  }
}
```

</details>

## `typo3-config`

`TYPO3_CONF_VARS`, feature toggles, or one extension's configuration. Because `settings.php`, `additional.php` and environment variables only produce the effective value at runtime, this is the only reliable way to read it. Secrets are masked recursively by key and remaining strings are scanned for embedded credentials; masking cannot be disabled. A `--path` below a secret-named key, such as `myext/apiKeys/production`, returns `[redacted]` like the full dump of its parent.

<details>
<summary>Read an effective setting rather than guessing</summary>

```bash
vendor/bin/mate tools:call typo3-config --path=SYS/features
vendor/bin/mate tools:call typo3-config --section=extension --path=news
```

Omit `--path` for a compact overview, then drill in.

</details>

<details>
<summary>Find out where a value comes from</summary>

Passing `--path` also answers *where* the value comes from: `source` names the layer that set the effective value, `overrideChain` lists every layer that changed it, in order.

```bash
vendor/bin/mate tools:call typo3-config --path=FE/disableNoCacheParameter
```

```json
{
  "path": "FE/disableNoCacheParameter",
  "value": true,
  "source": "settings.php",
  "overrideChain": ["default", "settings.php"]
}
```

Three layers: `default` (TYPO3 core's own defaults), `settings.php` (`config/system/settings.php`), and `beyond-settings-php` for anything that changed the value after that: `additional.php`, an extension's `ext_localconf.php`, or other runtime code. Those three cannot be told apart without executing the installation's own PHP a second time outside TYPO3's normal boot, which this read-only tool does not do; `beyond-settings-php` says something changed it there, not which of those changed it. A value that came from an environment variable read inside `additional.php` falls into that same bucket.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "path": "SYS/features",
    "value": {
      "extbase.consistentDateTimeHandling": true,
      "frontend.cache.autoTagging": true,
      "redirects.hitCount": false,
      "security.backend.htmlSanitizeRte": false,
      "security.backend.enforceReferrer": true,
      "security.frontend.enforceContentSecurityPolicy": false,
      "security.frontend.reportContentSecurityPolicy": false,
      "security.frontend.allowInsecureSiteResolutionByQueryParameters": false,
      "…": "…"
    },
    "source": "beyond-settings-php",
    "overrideChain": [
      "default",
      "settings.php",
      "…"
    ]
  }
}
```

</details>

## `typo3-service`

Class, constructor argument types and the `shared` flag of one DI service: why is this implementation injected, is it shared or a fresh instance per use. The id lookup has no `public` key, since only public services are reachable that way. Public services only: TYPO3 makes most services private by default (`_defaults: public: false` in `Configuration/Services.yaml`), and this tool can only reach what the container itself exposes. Constructor arguments are the *types* PHP declares, not the *values* TYPO3 resolved: a constructor-injected service and a scalar parameter both show only their declared type. No lazy/autowired/autoconfigured flags either. They are compiler-only metadata that no longer exists once the container has compiled, and getting them back would mean rebuilding a `ContainerBuilder` the way TYPO3's own cache warmup does, which needs several `@internal` core classes and nine synthetic bootstrap instances (`ClassLoader`, `ApplicationContext`, `cache.core`, …) this tool does not reconstruct.

With `tag` instead of `id`, it lists every service carrying that DI tag, with its tag attributes and public flag, private services included. The compiled container keeps no tags, so this extension records them itself: a compiler pass (`ServiceTagMapPass`) runs while TYPO3 builds the container, before private services are inlined or removed, and the map is dumped into the cached container with everything else. The lookup reads that map and resolves no service, and it reflects the container as last built: flush caches after changing a `Services.yaml`.

Unlike every other tool on this page, this one is not read-only in the strictest sense: the shared/not-shared check resolves the service (twice for a non-shared one), which really constructs it. See [Security](../background/security.md#read-only-by-default).

<details>
<summary>Why is this implementation injected, and is it shared?</summary>

```bash
vendor/bin/mate tools:call typo3-service --id="GuzzleHttp\ClientInterface"
```

```json
{
  "id": "GuzzleHttp\\ClientInterface",
  "class": "GuzzleHttp\\Client",
  "shared": true,
  "constructorArguments": [
    {"position": 0, "name": "config", "type": "array"}
  ]
}
```

Pass a class/interface name for an autowired service, or a string service id. A service that is not registered, or that TYPO3 keeps private (the default), answers `unsupported`. Console commands are the one common exception: `#[AsCommand]`'s autoconfiguration makes them public so `CommandRegistry` can fetch them by id, so this tool can also inspect this package's own commands.

</details>

<details>
<summary>Which services carry this tag?</summary>

```bash
vendor/bin/mate tools:call typo3-service --tag=typo3.singleton
```

```json
{
  "tag": "typo3.singleton",
  "services": [
    {"id": "TYPO3\\CMS\\Backend\\CodeEditor\\CodeEditor", "class": "TYPO3\\CMS\\Backend\\CodeEditor\\CodeEditor", "public": true, "attributes": [[]]},
    …
  ],
  "serviceCount": 74,
  "_truncated": false
}
```

Up to 200 services per tag, `serviceCount` holds the full count. A tag no service carries answers an empty `services` list plus `knownTags`, the tag names the container knows (up to 200). A decorated service is listed under its decorator's id, since Symfony moves the tags to the decorator. For event listeners in dispatch order use [`typo3-events`](#typo3-events), which reads the listener provider instead.

</details>

<details>
<summary>Example output</summary>

```json
{
  "_security_notice": "…",
  "untrusted_data": {
    "tag": "console.command",
    "services": [
      {
        "id": "Helhum\\Typo3Console\\Command\\Backend\\CreateBackendAdminUserCommand",
        "class": "Helhum\\Typo3Console\\Command\\Backend\\CreateBackendAdminUserCommand",
        "public": true,
        "attributes": [
          {
            "command": "…",
            "description": "…"
          }
        ]
      },
      {
        "id": "Helhum\\Typo3Console\\Command\\Backend\\LockBackendForEditorsCommand",
        "class": "Helhum\\Typo3Console\\Command\\Backend\\LockBackendForEditorsCommand",
        "public": true,
        "attributes": [
          {
            "command": "…",
            "description": "…"
          }
        ]
      },
      "…"
    ],
    "serviceCount": 62,
    "_truncated": false
  }
}
```

</details>

## `typo3-xclasses`

Every XCLASS registration in `SYS/Objects`: original class, replacement class, the class TYPO3 effectively instantiates when XCLASSes chain, and the extension that owns the replacement. It answers "why does my change to class X not take effect" without reading `typo3-config --path=SYS/Objects` and guessing which package wrote each entry.

TYPO3 does not record which `ext_localconf.php` made a registration, so the owner is the active extension the replacement class belongs to. `ownerDeterminedBy` says how that was established:

- `classFile`: the file the autoloader resolves for the replacement class lies inside the extension's path. The class itself is never loaded.
- `namespace`: the autoloader does not know the class (a typo in the registration, an extension that is not autoloaded), but its name matches a PSR-4 namespace from the extension's `composer.json`.

Both are `null` when the replacement belongs to no active extension, for example a class from a plain Composer library.

<details>
<summary>Is this class replaced, and by whom?</summary>

```bash
vendor/bin/mate tools:call typo3-xclasses
vendor/bin/mate tools:call typo3-xclasses --class="TYPO3\CMS\Core\Utility\File\BasicFileUtility"
```

```json
{
  "class": "TYPO3\\CMS\\Core\\Utility\\File\\BasicFileUtility",
  "found": true,
  "xclasses": [
    {
      "original": "TYPO3\\CMS\\Core\\Utility\\File\\BasicFileUtility",
      "replacement": "Vendor\\SitePackage\\Xclass\\BasicFileUtility",
      "effectiveClass": "Vendor\\SitePackage\\Xclass\\BasicFileUtility",
      "extension": "site_package",
      "package": "vendor/site-package",
      "ownerDeterminedBy": "classFile"
    }
  ]
}
```

`--class` matches the original and the replacement side, case-insensitively. `found: false` means no XCLASS touches the class.

</details>

<details>
<summary>Why DI service decorators are not listed</summary>

A decorator (`decorates:` in `Services.yaml`, `#[AsDecorator]`) replaces a service just as effectively as an XCLASS, but the running container no longer knows about it. Symfony's `DecoratorServicePass` resolves decoration at compile time: the decorated id becomes an alias of the decorator, the original definition is renamed to `<decorator id>.inner`, and the `container.decorator` tag that records the pair exists only in the `ContainerBuilder`. TYPO3 then dumps the compiled container to `var/cache/code/di/` with Symfony's `PhpDumper`, which keeps none of that metadata. Verified against TYPO3 13.4 and 14.3, which ship the same `DecoratorServicePass` and `PhpDumper`.

What survives is the list of removed private service ids, which still contains each `<decorator id>.inner`. That names the decorator but not the service it decorates, misses decorators with a custom `decoration_inner_name`, and mixes in TYPO3's own `<id>_decorated_<n>.inner` entries from service provider extensions. The decorated id only appears inside the generated factory code. Recovering the pairing would mean parsing that generated PHP or rebuilding the container, and this tool does neither.

To check a single public service, use [`typo3-service`](#typo3-service): its `class` is the decorator when the service is decorated.

</details>
