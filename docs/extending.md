# Adding your own tool

[ai-mate](https://symfony.com/doc/current/ai/components/mate.html) provides two native ways, both able to reuse the public `Typo3CliRunner` service (same error handling, `TYPO3_CONTEXT` pass-through, JSON parsing):

- **A) Project-local** — a `#[MateTool]` class in `mate/src` (`App\Mate\`) + `composer dump-autoload`.
- **B) Reusable** — a Composer package with `extra.ai-mate` + `mate discover`.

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

Options are passed as an array of name and value. Each one reaches the command as `--name=value`, so a value starting with `-` stays a value. A `true` value becomes a bare `--flag`, while `false`, `null` and `''` leave the option out, so optional tool parameters can go in unfiltered:

```php
$this->typo3->jsonOrError('myext:something', [$pageId], ['path' => $path, 'full' => $full]);
```

Use `jsonOrError()` rather than `json()` in a tool: `json()` throws a `RuntimeException` when the command fails, while `jsonOrError()` returns an `{"error": "..."}` envelope that `ToolResult` reports as `unsupported` with the reason, as the built-in tools do.

Recipe: (1) a TYPO3 console command that extends `Command\AbstractJsonCommand` and prints **raw JSON** through `emit()` (no `SymfonyStyle` — it decorates the output and breaks parsing), which also gives it the Production gate (see [Security](background/security.md)), (2) a `#[MateTool]` class injecting `Typo3CliRunner`, returning its response through `ToolResult::from()`/`::untrusted()` (see [Untrusted data](background/security.md#untrusted-data) for which one), (3) register via A or B.

A method's parameters (plus their `@param` docblock) are reflected into the tool's input schema, so document them there — a `#[MateTool]` argument itself is a PHP compile-time constant (no `outputSchema`, `annotations` or runtime-computed text; see [Tool descriptions are static](background.md#tool-descriptions-are-static)).
