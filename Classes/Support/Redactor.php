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

use function strlen;

/**
 * Redactor.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class Redactor
{
    /**
     * Any `key: value` pair: the key (group 1, optionally quoted or in print_r
     * brackets), a separator `:`, `=` or `=>` (`::` and `==` are code), and in a
     * lookahead the value (group 3) after an optional quote and auth scheme. A
     * quoted value runs to its closing quote or the line end. Only key and
     * separator are consumed, so a pair inside the value of a harmless key
     * (`https://host/?token=x`) is still found. Possessive, so it stays linear.
     */
    private const KEY_VALUE = '/(?<![\w.\-])([\w.\-]++)["\'\]]?[ \t]*+(?:=>|=(?!=)|:(?!:))[ \t]*+'
        .'(?=(["\'])?(?:(?:Bearer|Basic)[ \t]+)?((?(2)(?:(?!\2)[^\r\n])++|[^\s"\'&,;]++)))/i';

    /**
     * The credential after an HTTP auth scheme, keeping the scheme. The token
     * must contain a digit or a token symbol, so prose such as "Basic
     * authentication" stays readable. A purely alphabetic credential after a
     * bare scheme is not caught, one behind `Authorization:` is.
     */
    private const BEARER = '/\b(Bearer[ \t]+)(?=[A-Za-z0-9\-._~+\/]*[\d.\-_~+\/=])[A-Za-z0-9\-._~+\/]{8,}=*/i';

    private const BASIC = '/\b(Basic[ \t]+)(?=[A-Za-z0-9+\/]*[\d+\/=])[A-Za-z0-9+\/]{8,}=*/i';

    /**
     * The userinfo of a `scheme://user:pass@host` URL (DSNs, connection URLs).
     */
    private const URL_USERINFO = '#\b([a-z][a-z0-9+.\-]*://)[^\s/?\#]+@#i';

    private const EMAIL = '/[\p{L}\p{N}._%+\-]+@[\p{L}\p{N}.\-]+\.[\p{L}]{2,}/u';

    /**
     * Four dotted octets. Version strings are rarely four-part, so the small
     * over-redaction risk is acceptable for a privacy default.
     */
    private const IPV4 = '/\b(?:\d{1,3}\.){3}\d{1,3}\b/';

    /**
     * Strip personal data and credentials from a free-text string (log message,
     * stack trace) before it reaches the AI client or its conversation log.
     */
    public static function redact(string $value): string
    {
        $value = self::maskSecretValues($value);
        $value = preg_replace(self::BEARER, '$1[redacted]', $value) ?? $value;
        $value = preg_replace(self::BASIC, '$1[redacted]', $value) ?? $value;
        $value = preg_replace(self::URL_USERINFO, '$1[redacted]@', $value) ?? $value;
        $value = preg_replace(self::EMAIL, '[redacted-email]', $value) ?? $value;

        return preg_replace(self::IPV4, '[redacted-ip]', $value) ?? $value;
    }

    /**
     * Mask the value of every pair whose key `KeyPolicy` flags, keeping key,
     * quotes and auth scheme so the context stays readable.
     */
    private static function maskSecretValues(string $value): string
    {
        if (false === preg_match_all(self::KEY_VALUE, $value, $matches, \PREG_SET_ORDER | \PREG_OFFSET_CAPTURE)) {
            return $value;
        }

        $masked = '';
        $cursor = 0;
        foreach ($matches as $match) {
            [$key, $keyOffset] = $match[1];
            [$secret, $secretOffset] = $match[3];
            if ($keyOffset < $cursor || !KeyPolicy::isSensitiveInText($key)) {
                continue;
            }

            $masked .= substr($value, $cursor, $secretOffset - $cursor).'[redacted]';
            $cursor = $secretOffset + strlen($secret);
        }

        return $masked.substr($value, $cursor);
    }
}
