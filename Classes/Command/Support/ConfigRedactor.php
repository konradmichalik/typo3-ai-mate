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

namespace KonradMichalik\Typo3AiMate\Command\Support;

use KonradMichalik\Typo3AiMate\Support\{KeyPolicy, Redactor};

use function is_array;
use function is_string;

/**
 * ConfigRedactor.
 *
 * Recursively masks a TYPO3_CONF_VARS subtree before it reaches an assistant.
 * Two passes: any key that looks like a secret masks its whole value outright
 * (SYS/encryptionKey, a DB connection's password, …), since {@see Redactor}
 * is a string filter that cannot see array keys at all. {@see Redactor} then
 * runs over the remaining string leaves, for a credential embedded inside a
 * value rather than named by its key (a DSN, a connection string).
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class ConfigRedactor
{
    public static function redact(mixed $value): mixed
    {
        if (is_array($value)) {
            $redacted = [];
            foreach ($value as $key => $item) {
                $redacted[$key] = KeyPolicy::isSensitive((string) $key) ? '[redacted]' : self::redact($item);
            }

            return $redacted;
        }

        return is_string($value) ? Redactor::redact($value) : $value;
    }
}
