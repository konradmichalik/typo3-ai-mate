---
name: typo3-major-upgrade
description: Plan a TYPO3 major upgrade (v13 to v14) from the installed extensions and code. Use when asked what blocks or breaks on upgrade, which migrations are outstanding or how to migrate a hit. Not for day-to-day debugging.
---

# Planning a major upgrade (v13 to v14)

*Which of my own code breaks* comes from the installation, not the changelog.
The changelog does not know your code. *How do I migrate this hit* comes from the
changelog.

1. `typo3-upgrade-compatibility target=<major.minor>`: which installed
   extensions do not allow the target version at all (`blocking` first, `unknown`
   when no constraint is declared). Offline, so it cannot tell whether a newer
   release of a blocking extension exists.
1. `typo3-extension-scanner extension=<key>`: which of your lines break or are
   deprecated in the installed target version. Omit `extension` to sweep every
   non-core extension at once.
1. `typo3-changelog-search query="<the affected class/method/hook>"`: the
   migration path for a hit from `typo3-extension-scanner`, read from the installed core's own changelog.
1. `typo3-upgrade-wizards`: which migrations are still `AVAILABLE`. Read-only;
   never run wizards autonomously.
1. `typo3-deprecations`: what logged a deprecation at runtime. Feed a hit back
   into `typo3-changelog-search`.
