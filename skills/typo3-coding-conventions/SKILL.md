---
name: typo3-coding-conventions
description: TYPO3 13.4/14 coding conventions for this project (DBAL 4 queries, enable-field restrictions, PSR-14 events, Fluid escaping, constructor injection, v14 changes). Use when writing or editing PHP or Fluid code.
---

# TYPO3 coding conventions

**Database access: use DBAL, never raw SQL strings.**
Get a `QueryBuilder` from `TYPO3\CMS\Core\Database\ConnectionPool`
(`getQueryBuilderForTable()`) instead of writing SQL by hand or reaching for
PDO/mysqli directly. Always bind values via `$queryBuilder->createNamedParameter()`,
never interpolate a variable into the query string (SQL injection). Both
v13.4 and v14 ship Doctrine DBAL 4 (introduced in TYPO3 13.0, not a v13/v14
split), which removed `execute()` and changed a few signatures. Write new
code against the current API directly rather than the DBAL 3 style:

| Instead of (DBAL 3 / TYPO3 ≤12)         | Use (DBAL 4 / TYPO3 13.4+)                          |
| ---------------------------------------- | ---------------------------------------------------- |
| `$queryBuilder->execute()` (select)      | `->executeQuery()`                                   |
| `$queryBuilder->execute()` (insert/update/delete) | `->executeStatement()`                      |
| `$queryBuilder->setMaxResults(0)` for "no limit" | `->setMaxResults(null)` (`0` now returns nothing) |
| `$queryBuilder->add('where', $x)` / `resetQueryPart(...)` | the dedicated method: `->where()`, `->resetWhere()`, etc. |

**Enable-field restrictions are automatic for reads only. Do not assume they cover writes.**
A `QueryBuilder` from `getQueryBuilderForTable()` applies the table's
`enablecolumns` restrictions (deleted/hidden/start-and-endtime) by default,
but only to `SELECT`/`COUNT` (`executeQuery()`); `UPDATE`/`DELETE`
(`executeStatement()`) build no such `WHERE` clause and silently affect
every matching row regardless of those flags. Write it explicitly if a
write must respect them. The frontend user-group restriction is not part
of this default either: it only applies once the restriction container is
explicitly swapped to `TYPO3\CMS\Core\Database\Query\Restriction\FrontendRestrictionContainer`
(which also adds the workspace restriction), not merely by running in FE
context. Raw SQL, or a `QueryBuilder` with `->getRestrictions()->removeAll()`
called without a reason, silently shows hidden/deleted/time-restricted rows.
That is a frequent source of "why does this appear in production" bugs. Only call
`removeAll()` deliberately (e.g. a backend admin listing), and say why in a
comment. `typo3-records` shows exactly which flags apply to a given row.

**Prefer PSR-14 events over legacy hooks in new code.**
TYPO3 has migrated most extension points to PSR-14 events; write new
extension points as events and use them instead of registering into an old
hook array. `typo3-events` shows the resolved PSR-14 listener registry for
this installation. Use it to see which listeners are already attached to
an event, not to check whether a legacy hook array still exists (it only
reads the PSR-14 registry, not `SC_OPTIONS` or other hook arrays).

**Fluid escapes output by default. Do not disable that carelessly.**
`{variable}` in a Fluid template is HTML-escaped automatically. Never wrap
user-controlled or otherwise untrusted data in `f:format.raw()` (or set
`escapeOutput = false` on a custom ViewHelper) without a specific,
deliberate reason. That is the direct path to a stored-XSS bug.

*v14 only, Fluid 5 (`Breaking-108148-*`):* ViewHelper argument validation
is stricter (a previously-tolerated but wrong argument type now fails
instead of silently misbehaving); a `null` passed to a tag-based ViewHelper
(`f:form.*`, `f:image`, `f:media`, `f:link.*`, `f:asset.*`, …) now omits the
HTML attribute entirely instead of rendering it empty (`attr=""`); and a
custom ViewHelper's `initializeArguments()` must declare `void` and
`render()` must declare a real return type (`mixed` is acceptable, `void`
for `render()` is not).

**Dependency injection: constructor injection over `GeneralUtility::makeInstance()`, with one exception.**
For your own service classes, declare dependencies as constructor
parameters and let TYPO3's DI container (autowiring, `Services.yaml`)
supply them; do not reach for `GeneralUtility::makeInstance()` in new
service code to get a shared, cached instance. Two on-demand cases remain
correct: objects TYPO3 itself creates outside DI (TCA-referenced classes,
ViewHelpers, hook targets), and a *stateful* service that must get a
genuinely fresh instance per use: constructor-injecting it would silently
turn a per-use object into a de-facto singleton for the lifetime of the
injecting service, a shared-state bug. Only a class implementing
`TYPO3\CMS\Core\SingletonInterface` is safe to hold as a long-lived
injected property; `makeInstance()` on anything else always returns a new
instance.

*v14 only:* the `tt_content.list_type` column is gone: third-party plugins
that used to register under `list_type` now register a dedicated `CType`
instead. Do not write code that reads or writes `list_type` when targeting
v14; check `typo3-tca` before assuming the column exists.

**Version awareness.** `typo3-info` reports the exact installed TYPO3
version and major up front. Read it before writing version-conditional
code instead of guessing from `composer.json`'s constraint range (this
package's own `^13.4 || ^14.3` does not resolve to a single version by
inspection alone).
