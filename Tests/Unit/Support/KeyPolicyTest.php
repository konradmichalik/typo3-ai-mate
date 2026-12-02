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

use KonradMichalik\Typo3AiMate\Support\KeyPolicy;
use PHPUnit\Framework\Attributes\{DataProvider, Test};
use PHPUnit\Framework\TestCase;

/**
 * KeyPolicyTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class KeyPolicyTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function sensitiveNames(): iterable
    {
        foreach ([
            'password', 'passwd', 'dbPass', 'client_secret', 'secret_token', 'accessToken', 'dbCredentials',
            'encryptionKey', 'privateKeyPath', 'private_key', 'key', 'apiKey', 'api_key', 'api-key', 'authCode',
            'auth_code', 'deeplApiKey', 'googleMapsApiKey', 'licenseKey', 'license.key', 'dsn', 'sentryDsn',
            'PASSWORD', 'ApiKey', 'api key', 'smtpPwd', 'authorization',
        ] as $name) {
            yield $name => [$name];
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function plainNames(): iterable
    {
        foreach (['host', 'port', 'uid', 'header', 'username', 'cacheHash', 'enforceValidation', 'keywords'] as $name) {
            yield $name => [$name];
        }
    }

    #[Test]
    #[DataProvider('sensitiveNames')]
    public function detectsSensitiveNames(string $name): void
    {
        self::assertTrue(KeyPolicy::isSensitive($name));
    }

    #[Test]
    #[DataProvider('plainNames')]
    public function leavesPlainNamesAlone(string $name): void
    {
        self::assertFalse(KeyPolicy::isSensitive($name));
    }

    #[Test]
    public function ignoresABareSuffixInText(): void
    {
        foreach (['key', 'KEY', 'dsn', '_key'] as $name) {
            self::assertFalse(KeyPolicy::isSensitiveInText($name), $name);
        }
        foreach (['apiKey', 'sentry.dsn', 'password', 'smtp_pass'] as $name) {
            self::assertTrue(KeyPolicy::isSensitiveInText($name), $name);
        }
    }
}
