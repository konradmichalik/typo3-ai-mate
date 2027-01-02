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
     * A key and its separator, any whitespace around it, so a value on the next
     * line still counts. `::` is a static call in traces. Possessive, so linear.
     */
    private const string KEY = '/(?<![\w.\-])([\w.\-]++)["\']?\]?\s*+(?:=>|=|:(?!:))\s*+/i';

    /**
     * The value at the given offset (group 2). A quoted one runs to its closing
     * quote, escapes included, or to the line end.
     */
    private const string VALUE = '/\G(?:string\(\d++\)[ \t]++)?(["\'])?(?:(?:Bearer|Basic)[ \t]+)?((?(1)(?:\\\\.|(?!\1)[^\\\\\r\n])++|[^\s"\'&,;]++))/i';

    /**
     * The credential after an HTTP auth scheme, keeping the scheme. The token
     * must contain a digit or a token symbol, so prose such as "Basic
     * authentication" stays readable. A purely alphabetic credential after a
     * bare scheme is not caught, one behind `Authorization:` is.
     */
    private const string BEARER = '/\b(Bearer[ \t]+)(?=[A-Za-z0-9\-._~+\/]*[\d.\-_~+\/=])[A-Za-z0-9\-._~+\/]{8,}=*/i';

    private const string BASIC = '/\b(Basic[ \t]+)(?=[A-Za-z0-9+\/]*[\d+\/=])[A-Za-z0-9+\/]{8,}=*/i';

    /**
     * The userinfo of a `scheme://user:pass@host` URL (DSNs, connection URLs).
     */
    private const string URL_USERINFO = '#\b([a-z][a-z0-9+.\-]*://)[^\s/?\#]+@#i';

    private const string EMAIL = '/[\p{L}\p{N}._%+\-]+@[\p{L}\p{N}.\-]+\.[\p{L}]{2,}/u';

    /**
     * Four dotted octets. Version strings are rarely four-part, so the small
     * over-redaction risk is acceptable for a privacy default.
     */
    private const string IPV4 = '/\b(?:\d{1,3}\.){3}\d{1,3}\b/';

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
     * quotes and auth scheme. A harmless key consumes only itself and its
     * separator, so `url: https://host/?token=x` still reaches `token`.
     */
    private static function maskSecretValues(string $value): string
    {
        $masked = '';
        $cursor = 0;
        $offset = 0;
        while (1 === preg_match(self::KEY, $value, $key, \PREG_OFFSET_CAPTURE, $offset)) {
            $offset = $key[0][1] + strlen($key[0][0]);
            if (!KeyPolicy::isSensitiveInText($key[1][0]) || 1 !== preg_match(self::VALUE, $value, $secret, \PREG_OFFSET_CAPTURE, $offset)) {
                continue;
            }

            [$text, $start] = $secret[2];
            $masked .= substr($value, $cursor, $start - $cursor).'[redacted]';
            $cursor = $offset = $start + strlen($text);
        }

        return $masked.substr($value, $cursor);
    }
}
