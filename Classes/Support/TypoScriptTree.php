<?php

declare(strict_types=1);

/*
 * This file is part of the "typo3_ai_mate" TYPO3 CMS extension.
 *
 * (c) 2026 Konrad Michalik <hej@konradmichalik.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KonradMichalik\Typo3AiMate\Support;

use function array_key_exists;
use function array_shift;
use function array_slice;
use function count;
use function explode;
use function in_array;
use function is_array;
use function is_scalar;
use function mb_strlen;
use function mb_substr;
use function sprintf;
use function str_contains;

/**
 * TypoScriptTree.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class TypoScriptTree
{
    private const int PREVIEW_LIMIT = 80;

    /**
     * Cap for the sibling list a miss reports. A branch like tt_content carries
     * one key per record type, and the point is to orient the caller, not to
     * dump the branch it did not ask for.
     */
    private const int SIBLING_LIMIT = 40;

    private const string MASK = '***';

    /**
     * Core properties that {@see KeyPolicy} flags by their "key" suffix, mapped to the parent name or
     * object type they belong to. Below a parent matched by name only they stay readable as an object,
     * so an extension's `settings.cache.key` value stays masked. Below a parent confirmed by its type,
     * or a `cache` with another stdWrap cache property, their value stays readable too.
     */
    private const array STRUCTURAL_OBJECTS = ['key' => ['CASE', 'cache'], 'returnKey' => ['split'], 'layoutKey' => ['IMAGE']];

    private const array STDWRAP_CACHE_PROPERTIES = ['lifetime', 'lifetime.', 'tags', 'tags.'];

    /**
     * A shallow, top-level overview of a resolved tree: each key mapped to a
     * short descriptor (child count for branches, a capped preview for scalars).
     * A full setup/TSconfig tree is often hundreds of kB; this keeps the default
     * output token-cheap while pointing the caller at how to drill in.
     *
     * @param array<mixed> $tree
     *
     * @return array<string, string>
     */
    public static function summarize(array $tree): array
    {
        $out = [];
        foreach ($tree as $key => $value) {
            $out[(string) $key] = is_array($value)
                ? sprintf('{%d keys}', count($value))
                : self::previewScalar($value);
        }
        $out['_hint'] = 'Top-level overview only. Pass a dotted path to drill into a branch, or full=true for the entire tree.';

        return $out;
    }

    /**
     * Recursively mask every value below a key that names a secret, so resolved
     * credentials never reach the AI client. Whole objects are masked, since
     * `apiKeys.production` or a stdWrap `password.value` has a harmless leaf name.
     *
     * @param array<mixed> $tree
     *
     * @return array<mixed>
     */
    public static function redactSecrets(array $tree): array
    {
        return self::redactNode($tree, null, null);
    }

    /**
     * Resolve a dotted path within a resolved tree, returning null when the path
     * does not exist (or descends into a scalar).
     *
     * @param array<mixed> $tree
     */
    public static function get(array $tree, string $path): mixed
    {
        $walk = self::walk($tree, $path);

        return $walk['complete'] ? $walk['node'] : null;
    }

    /**
     * Like {@see get()} but a miss is an answer rather than an empty result: it
     * names how far the path resolved and which keys live there, so the caller
     * can correct the path instead of spending another turn guessing.
     *
     * @param array<mixed> $tree
     * @param string       $label what was searched, for the hint prose
     */
    public static function scope(array $tree, string $path, string $label = 'resolved TypoScript'): mixed
    {
        $walk = self::walk($tree, $path);
        if ($walk['complete']) {
            return $walk['node'];
        }

        $resolvedUpTo = '' === $walk['resolved'] ? null : $walk['resolved'];
        $siblings = self::childKeys($walk['node']);

        return [
            'path' => $path,
            'found' => false,
            'resolvedUpTo' => $resolvedUpTo,
            'siblingCount' => count($siblings),
            'siblings' => array_slice($siblings, 0, self::SIBLING_LIMIT),
            '_hint' => self::missHint($path, $label, $resolvedUpTo, $walk['node'], count($siblings)),
        ];
    }

    /**
     * @param array<mixed> $tree
     *
     * @return array<mixed>
     */
    private static function redactNode(array $tree, ?string $parentName, mixed $parentType): array
    {
        $out = [];
        $stdWrapCache = 'cache' === $parentName && [] !== array_intersect_key($tree, array_flip(self::STDWRAP_CACHE_PROPERTIES));
        foreach ($tree as $key => $value) {
            if (self::namesSecret((string) $key, $parentName, $parentType, $stdWrapCache)) {
                $out[$key] = self::MASK;
            } elseif (is_array($value)) {
                $name = rtrim((string) $key, '.');
                $out[$key] = self::redactNode($value, $name, $tree[$name] ?? null);
            } else {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    /**
     * Checks each dot-separated segment, because flat keys such as constants
     * (`plugin.tx_foo.licenseKey.production`) carry their parents in the name.
     */
    private static function namesSecret(string $key, ?string $parentName, mixed $parentType, bool $stdWrapCache): bool
    {
        $segments = explode('.', $key);
        $last = count($segments) - 1;
        foreach ($segments as $index => $segment) {
            $context = self::STRUCTURAL_OBJECTS[$segment] ?? [];
            $byName = in_array($parentName, $context, true);
            $confirmed = in_array($parentType, $context, true) || ($stdWrapCache && $byName);
            if (!$confirmed && !($byName && $index < $last) && KeyPolicy::isSensitive($segment)) {
                return true;
            }
            $parentName = $segment;
            $parentType = null;
            $stdWrapCache = false;
        }

        return str_contains(rtrim($key, '.'), '.') && KeyPolicy::isSensitive($key);
    }

    /**
     * Walk a dotted path as far as it resolves, reporting the deepest node
     * reached and whether every segment matched.
     *
     * Where both spellings exist, an exact literal match of the whole remaining
     * path wins over descending into a node of the same name: it is the more
     * specific answer. A path that reaches past such a key still descends.
     *
     * @param array<mixed> $tree
     *
     * @return array{node: mixed, resolved: string, complete: bool}
     */
    private static function walk(array $tree, string $path): array
    {
        $node = $tree;
        $resolved = [];
        $segments = explode('.', trim($path, '.'));
        while ([] !== $segments) {
            // A key can carry dots itself — site settings arrive as one flat
            // `vendor.setting` key — and childKeys() offers those verbatim as the
            // next step, so the whole remainder is tried before its first
            // segment. Without this the answer names a sibling and then refuses
            // the very path it just handed out.
            $remainder = implode('.', $segments);
            [$found, $value] = self::child($node, $remainder);
            if ($found) {
                $resolved[] = $remainder;

                return ['node' => $value, 'resolved' => implode('.', $resolved), 'complete' => true];
            }

            $segment = array_shift($segments);
            [$found, $value] = self::child($node, $segment);
            if (!$found) {
                return ['node' => $node, 'resolved' => implode('.', $resolved), 'complete' => false];
            }
            $node = $value;
            $resolved[] = $segment;
        }

        // Unreachable: on the last iteration $remainder equals $segment, so the
        // lookup above has already returned. PHP still requires the return.
        // @codeCoverageIgnoreStart
        return ['node' => $node, 'resolved' => implode('.', $resolved), 'complete' => true];
        // @codeCoverageIgnoreEnd
    }

    /**
     * The value behind a key, honouring TypoScript's trailing object dot, and
     * whether the key is there at all — `null` is a legitimate value.
     *
     * @return array{0: bool, 1: mixed}
     */
    private static function child(mixed $node, string $key): array
    {
        if (!is_array($node)) {
            return [false, null];
        }

        foreach ([$key.'.', $key] as $candidate) {
            if (array_key_exists($candidate, $node)) {
                return [true, $node[$candidate]];
            }
        }

        return [false, null];
    }

    /**
     * Child keys of a node with TypoScript's trailing object dot stripped, so
     * they can be appended to a dotted path verbatim. An object and a scalar of
     * the same name (foo. and foo) collapse into one entry.
     *
     * @return list<string>
     */
    private static function childKeys(mixed $node): array
    {
        if (!is_array($node)) {
            return [];
        }

        $unique = [];
        foreach (array_keys($node) as $key) {
            $unique[rtrim((string) $key, '.')] = true;
        }

        $keys = array_map(strval(...), array_keys($unique));
        sort($keys, \SORT_NATURAL | \SORT_FLAG_CASE);

        return $keys;
    }

    private static function missHint(string $path, string $label, ?string $resolvedUpTo, mixed $node, int $siblingCount): string
    {
        if (null !== $resolvedUpTo && self::MASK === $node) {
            return sprintf('"%s" is masked: "%s" names a secret, so nothing below it is shown.', $path, $resolvedUpTo);
        }

        if (null !== $resolvedUpTo && !is_array($node)) {
            return sprintf('"%s" does not exist in the %s: "%s" is a value, not a branch.', $path, $label, $resolvedUpTo);
        }

        $hint = null === $resolvedUpTo
            ? sprintf('"%s" does not exist in the %s. siblings are the top-level keys — pick one and drill in with a dotted path.', $path, $label)
            : sprintf('"%s" does not exist in the %s, but "%s" does. siblings are the keys directly below it.', $path, $label, $resolvedUpTo);

        return $siblingCount > self::SIBLING_LIMIT
            ? $hint.sprintf(' Showing the first %d of %d.', self::SIBLING_LIMIT, $siblingCount)
            : $hint;
    }

    private static function previewScalar(mixed $value): string
    {
        $string = is_scalar($value) ? (string) $value : '';

        return mb_strlen($string) > self::PREVIEW_LIMIT ? mb_substr($string, 0, self::PREVIEW_LIMIT).'…' : $string;
    }
}
