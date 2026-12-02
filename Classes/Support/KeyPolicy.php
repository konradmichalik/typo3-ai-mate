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

use function in_array;
use function str_contains;
use function str_ends_with;
use function str_replace;
use function strtolower;

/**
 * KeyPolicy.
 *
 * The single decision whether a configuration key, TypoScript key or column
 * name denotes a secret. Deliberately broad: the output lands in assistant
 * conversation logs, so a false-positive mask costs little and a leak a lot.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class KeyPolicy
{
    /**
     * Substring match on the normalized name.
     */
    private const FRAGMENTS = ['pass', 'pwd', 'authorization', 'secret', 'token', 'credential', 'encryption', 'private', 'apikey', 'authcode'];

    /**
     * Suffix match on the normalized name, so `licenseKey` and `deeplApiKey`
     * are caught without flagging every name that merely contains "key".
     */
    private const SUFFIXES = ['key', 'dsn'];

    public static function isSensitive(string $name): bool
    {
        $normalized = self::normalize($name);

        foreach (self::FRAGMENTS as $fragment) {
            if (str_contains($normalized, $fragment)) {
                return true;
            }
        }

        foreach (self::SUFFIXES as $suffix) {
            if (str_ends_with($normalized, $suffix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The same decision for a key found in free text (log message, exception).
     * A bare suffix ("key", "dsn") is too common in prose, as in "cache key:
     * pages_1" or "array key: foo", so only a name with a prefix counts there.
     */
    public static function isSensitiveInText(string $name): bool
    {
        return !in_array(self::normalize($name), self::SUFFIXES, true) && self::isSensitive($name);
    }

    private static function normalize(string $name): string
    {
        return str_replace([' ', '_', '-', '.'], '', strtolower($name));
    }
}
