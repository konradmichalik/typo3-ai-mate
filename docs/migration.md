# Migration

What to change when updating across a breaking release.

## Upgrading from 0.4 or earlier

Version 0.5.0 followed `symfony/ai-mate` 0.13 in removing the MCP server. Two leftovers need attention, because nothing removes them for you:

1. **Delete the `typo3-ai-mate` entry from `.mcp.json`** (and `opencode.json`, if present). It launches `mate serve`, which no longer exists, so an assistant that still tries to start it reports a broken MCP server.
1. `bin/codex` and `bin/codex.bat` may be left over from an earlier `mate init`. Those Codex CLI launcher shims are no longer written and can be deleted.

Tool responses also changed shape: output captured from the installation is now nested under an `untrusted_data` key. Anything parsing tool output has to unwrap one level. See [Security](background/security.md#untrusted-data).
