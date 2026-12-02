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

namespace KonradMichalik\Typo3AiMate\Tests\Unit\Support;

use KonradMichalik\Typo3AiMate\Support\Redactor;
use PHPUnit\Framework\Attributes\{DataProvider, Test};
use PHPUnit\Framework\TestCase;

/**
 * RedactorTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class RedactorTest extends TestCase
{
    #[Test]
    public function redactsEmailAddresses(): void
    {
        $result = Redactor::redact('Login failed for john.doe@example.com from the form');

        self::assertStringNotContainsString('john.doe@example.com', $result);
        self::assertStringContainsString('[redacted-email]', $result);
    }

    #[Test]
    public function redactsIpv4Addresses(): void
    {
        $result = Redactor::redact('Request from 192.168.10.24 blocked');

        self::assertStringNotContainsString('192.168.10.24', $result);
        self::assertStringContainsString('[redacted-ip]', $result);
    }

    #[Test]
    public function redactsSecretKeyValuePairsKeepingTheKey(): void
    {
        self::assertSame('password=[redacted]', Redactor::redact('password=hunter2'));
        self::assertSame('api_key: [redacted]', Redactor::redact('api_key: abc123def'));
        self::assertStringContainsString('access_token=[redacted]', Redactor::redact('access_token=eyJhbGciOi&next=1'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function secretKeyShapes(): iterable
    {
        yield 'colon, fragment inside the key' => ['smtp_pass: hunter2', 'smtp_pass: [redacted]'];
        yield 'env style' => ['DB_PASS=hunter2', 'DB_PASS=[redacted]'];
        yield 'var_export' => ["'password' => 'hunter2'", "'password' => '[redacted]'"];
        yield 'print_r' => ['[password] => hunter2', '[password] => [redacted]'];
        yield 'json, quoted value with a space' => ['{"smtpPassword":"hunter 2"}', '{"smtpPassword":"[redacted]"}'];
        yield 'quoted value with the other quote inside' => ['secret = "it\'s"', 'secret = "[redacted]"'];
        yield 'suffix key' => ['licenseKey=abc123', 'licenseKey=[redacted]'];
        yield 'suffix dsn' => ['sentry.dsn: abc123', 'sentry.dsn: [redacted]'];
        yield 'separated fragment' => ['auth-code=123456', 'auth-code=[redacted]'];
        yield 'typoscript' => ['plugin.tx_foo.settings.encryptionKey = abc123', 'plugin.tx_foo.settings.encryptionKey = [redacted]'];
        yield 'query string' => ['GET /api?client_secret=abc&page=2', 'GET /api?client_secret=[redacted]&page=2'];
        yield 'pair inside the value of a harmless key' => ['url: https://example.com/?token=abc123', 'url: https://example.com/?token=[redacted]'];
        yield 'unterminated quote runs to the line end' => ["password: \"abc def\nnext", "password: \"[redacted]\nnext"];
        yield 'escaped quote inside the value' => ['{"password":"ab\"cd","x":1}', '{"password":"[redacted]","x":1}'];
        yield 'php array access' => ["\$conf['DB']['password'] = 'hunter2';", "\$conf['DB']['password'] = '[redacted]';"];
        yield 'var_dump' => ["[\"password\"]=>\n  string(7) \"hunter2\"", "[\"password\"]=>\n  string(7) \"[redacted]\""];
        yield 'value on the next, indented line' => ["password:\n  hunter2", "password:\n  [redacted]"];
        yield 'value on the next line' => ["password:\nhunter2", "password:\n[redacted]"];
        yield 'value on the next line after CRLF' => ["password:\r\nhunter2", "password:\r\n[redacted]"];
        yield 'space before the line break' => ["password: \nhunter2", "password: \n[redacted]"];
        yield 'line break before the separator' => ["password\n= hunter2", "password\n= [redacted]"];
        // A leak costs more than a lost word, so a value on the next line always counts.
        yield 'next word after a trailing separator' => ["Invalid password:\nStack trace", "Invalid password:\n[redacted] trace"];
        yield 'double equals, as on main' => ['password==hunter2', 'password=[redacted]'];
    }

    #[Test]
    #[DataProvider('secretKeyShapes')]
    public function redactsSecretKeyShapesKnownToKeyPolicy(string $input, string $expected): void
    {
        self::assertSame($expected, Redactor::redact($input));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function proseWithKeyWords(): iterable
    {
        yield 'bare key with colon' => ['cache key: pages_123'];
        yield 'bare key in prose' => ['the key is missing'];
        yield 'bare dsn' => ['dsn: see the manual'];
        yield 'array key without separator' => ['Undefined array key "password" in Foo.php line 42'];
        yield 'mysql duplicate key' => ["Duplicate entry '1' for key 'PRIMARY'"];
        yield 'static call' => ['#0 Foo\TokenValidator::validate()'];
        yield 'secret word without separator' => ['The secret token expired'];
    }

    #[Test]
    #[DataProvider('proseWithKeyWords')]
    public function leavesProseWithKeyWordsUntouched(string $text): void
    {
        self::assertSame($text, Redactor::redact($text));
    }

    #[Test]
    public function staysLinearOnLongPathologicalInput(): void
    {
        $inputs = [
            str_repeat('password', 200000).' password=hunter2',
            str_repeat('a', 400000).'key x password=hunter2',
            str_repeat('pass_', 100000).' password=hunter2',
            str_repeat('password: ', 50000).'"'.str_repeat('x', 200000).' password=hunter2',
            str_repeat('a=', 200000).' password=hunter2',
            str_repeat('password=', 100000).'"'.str_repeat('x', 200000).' password=hunter2',
        ];

        $start = microtime(true);
        foreach ($inputs as $input) {
            self::assertStringNotContainsString('hunter2', Redactor::redact($input));
        }

        self::assertLessThan(2.0, microtime(true) - $start);
    }

    #[Test]
    public function masksTheCredentialAfterBearerAndBasicKeepingTheScheme(): void
    {
        self::assertSame('Authorization: Bearer [redacted]', Redactor::redact('Authorization: Bearer eyJhbGciOiJIUzI1NiJ9.abc.def'));
        self::assertSame('Authorization: Basic [redacted]', Redactor::redact('Authorization: Basic dXNlcjpwYXNzd29yZA=='));
        self::assertSame('sent Bearer [redacted] to api', Redactor::redact('sent Bearer abcdef123456 to api'));
        self::assertSame('Basic [redacted]', Redactor::redact('Basic dXNlcjpwYXNzd29yZA=='));
    }

    #[Test]
    public function leavesProseContainingAuthSchemeWordsUntouched(): void
    {
        foreach (['Basic authentication is disabled', 'Bearer authentication is required'] as $text) {
            self::assertSame($text, Redactor::redact($text));
        }
    }

    #[Test]
    public function masksUserinfoOfSchemeUrls(): void
    {
        self::assertSame('redis://[redacted]@redis:6379/0', Redactor::redact('redis://:s3cr3t@redis:6379/0'));
        self::assertSame('mysql://[redacted]@db:3306/db', Redactor::redact('mysql://db:dbpass@db:3306/db'));
        self::assertSame('see https://[redacted]@example.com/x?a=1 now', Redactor::redact('see https://u:p@example.com/x?a=1 now'));
    }

    #[Test]
    public function leavesUrlsWithoutUserinfoUntouched(): void
    {
        $text = 'GET https://example.com/path?a=b@c failed';

        self::assertSame($text, Redactor::redact($text));
    }

    #[Test]
    public function leavesOrdinaryTextUntouched(): void
    {
        $text = 'Undefined array key "foo" in GeneralUtility.php line 42';

        self::assertSame($text, Redactor::redact($text));
    }
}
