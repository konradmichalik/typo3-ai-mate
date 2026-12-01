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

use function is_file;
use function is_resource;
use function is_string;

/**
 * ReadableFile.
 *
 * Reads files that may legitimately be missing or unreadable (state files, logs,
 * source files) without "@": the failing call runs under a scoped error handler, so a
 * file that vanishes between the check and the read yields null, not a warning.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class ReadableFile
{
    public static function contents(string $path): ?string
    {
        clearstatcache(true, $path);
        if (!is_file($path)) {
            return null;
        }
        $contents = self::quietly(static fn (): string|false => file_get_contents($path));

        return is_string($contents) ? $contents : null;
    }

    /**
     * @return resource|null
     */
    public static function open(string $path): mixed
    {
        clearstatcache(true, $path);
        if (!is_file($path)) {
            return null;
        }
        $handle = self::quietly(static fn (): mixed => fopen($path, 'r'));

        return is_resource($handle) ? $handle : null;
    }

    private static function quietly(callable $read): mixed
    {
        set_error_handler(static fn (): bool => true);
        try {
            return $read();
        } finally {
            restore_error_handler();
        }
    }
}
