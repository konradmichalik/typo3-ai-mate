# Extending

Add your own `typo3-*` tool that reads TYPO3 through the same runner as the built-in ones.

## Add a tool

[ai-mate](https://symfony.com/doc/current/ai/components/mate.html) provides two native ways, both able to reuse the public `Typo3CliRunner` service (same error handling, `TYPO3_CONTEXT` pass-through, JSON parsing):

- **A) Project-local**: a `#[MateTool]` class in `mate/src` (`App\Mate\`) + `composer dump-autoload`.
- **B) Reusable**: a Composer package with `extra.ai-mate` + `mate discover`.

```php
use KonradMichalik\Typo3AiMate\Mate\{ToolResult, Typo3CliRunner};
use Symfony\AI\Mate\Attribute\MateTool;

final class MyCustomTool
{
    public function __construct(private Typo3CliRunner $typo3) {}

    #[MateTool(name: 'typo3-my-thing', description: '…')]
    public function run(int $pageId): string
    {
        return ToolResult::untrusted($this->typo3->jsonOrError('myext:something', [$pageId]));
    }
}
```

## Pass options

Options are passed as an array of name and value. Each one reaches the command as `--name=value`, so a value starting with `-` stays a value. A `true` value becomes a bare `--flag`, while `false`, `null` and `''` leave the option out, so optional tool parameters can go in unfiltered:

```php
$this->typo3->jsonOrError('myext:something', [$pageId], ['path' => $path, 'full' => $full]);
```

## Handle failures

Use `jsonOrError()` rather than `json()` in a tool: `json()` throws a `RuntimeException` when the command fails, while `jsonOrError()` returns an `{"error": "..."}` envelope that `ToolResult` reports as `unsupported` with the reason, as the built-in tools do.

## Write the backing command

1. A TYPO3 console command that extends `Command\AbstractJsonCommand` and prints **raw JSON** through `emit()`. No `SymfonyStyle`: it decorates the output and breaks parsing. The base class also gives it the Production gate (see [Security](background/security.md)).
1. A `#[MateTool]` class injecting `Typo3CliRunner`, returning its response through `ToolResult::from()`/`::untrusted()` (see [Untrusted data](background/security.md#untrusted-data) for which one).
1. Register it via A or B.

## Document parameters

A method's parameters (plus their `@param` docblock) are reflected into the tool's input schema, so document them there. A `#[MateTool]` argument itself is a PHP compile-time constant (no `outputSchema`, `annotations` or runtime-computed text; see [Tool descriptions are static](background.md#tool-descriptions-are-static)).
