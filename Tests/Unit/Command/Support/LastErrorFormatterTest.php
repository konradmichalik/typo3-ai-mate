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

namespace KonradMichalik\Typo3AiMate\Tests\Unit\Command\Support;

use KonradMichalik\Typo3AiMate\Command\Support\LastErrorFormatter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function sprintf;

/**
 * LastErrorFormatterTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class LastErrorFormatterTest extends TestCase
{
    private const MESSAGE = 'Core: Exception handler (WEB): Uncaught TYPO3 Exception: #1476107295: Something broke | RuntimeException thrown in file /var/www/Classes/Foo.php in line 42. Requested URL: https://example.test/page';

    #[Test]
    public function extractsExceptionClassCodeFileAndLine(): void
    {
        $result = LastErrorFormatter::format(self::entry(self::MESSAGE), false);

        $exception = $result['exception'] ?? null;
        self::assertNotNull($exception);
        self::assertSame('RuntimeException', $exception['class']);
        self::assertSame(1476107295, $exception['code']);
        self::assertSame('/var/www/Classes/Foo.php', $exception['file']);
        self::assertSame(42, $exception['line']);
        self::assertSame('CRITICAL', $result['level']);
        self::assertSame('abc123', $result['request_id']);
    }

    #[Test]
    public function redactsPersonalDataInTheExceptionFilePath(): void
    {
        $result = LastErrorFormatter::format(self::entry('Boom | RuntimeException thrown in file /srv/jane@example.org/x.php in line 3.'), false);

        self::assertStringNotContainsString('jane@example.org', $result['exception']['file'] ?? '');
    }

    #[Test]
    public function parsesTheTypo3FourteenFileWriterFormatWithTheStackTraceFromTheJsonContext(): void
    {
        $context = json_encode([
            'mode' => 'WEB',
            'exception' => "RuntimeException: Something broke in /var/www/Classes/Foo.php:42\nStack trace:\n#0 /var/www/Classes/Bar.php(7): Foo->run()\n#1 {main}",
        ], \JSON_UNESCAPED_SLASHES);
        $message = 'Core: Exception handler (WEB: FE): RuntimeException, code #1476107295, file /var/www/Classes/Foo.php, line 42: Something broke'
            .'- RuntimeException: Something broke, in file /var/www/Classes/Foo.php:42 - '.$context;

        $result = LastErrorFormatter::format(self::entry($message), false);

        $exception = $result['exception'] ?? null;
        self::assertNotNull($exception);
        self::assertSame('RuntimeException', $exception['class']);
        self::assertSame(1476107295, $exception['code']);
        self::assertSame('/var/www/Classes/Foo.php', $exception['file']);
        self::assertSame(42, $exception['line']);
        self::assertSame(['#0 /var/www/Classes/Bar.php(7): Foo->run()', '#1 {main}'], $result['frames']);
        self::assertStringNotContainsString('Stack trace', $result['message']);
    }

    #[Test]
    public function fullKeepsTheCompleteMessageIncludingTheJsonContext(): void
    {
        $message = 'Boom- RuntimeException: Boom, in file /a.php:1 - {"exception":"x\n#0 /a.php(1): f()"}';

        $result = LastErrorFormatter::format(self::entry($message), true);

        self::assertSame($message, $result['message']);
        self::assertSame(['#0 /a.php(1): f()'], $result['frames']);
    }

    #[Test]
    public function omitsTheExceptionBlockForAPlainErrorMessage(): void
    {
        $result = LastErrorFormatter::format(self::entry('Could not connect to the thing'), false);

        self::assertArrayNotHasKey('exception', $result);
        self::assertSame('Could not connect to the thing', $result['message']);
    }

    #[Test]
    public function limitsTheStackFramesUnlessFullIsRequested(): void
    {
        $trace = implode("\n", array_map(static fn (int $i): string => sprintf('#%d /file%d.php(1): call()', $i, $i), range(0, 9)));
        $entry = self::entry(self::MESSAGE) + ['trace' => $trace."\n"];

        $short = LastErrorFormatter::format($entry, false);
        $full = LastErrorFormatter::format($entry, true);

        self::assertCount(5, $short['frames']);
        self::assertSame('#0 /file0.php(1): call()', $short['frames'][0]);
        self::assertCount(10, $full['frames']);
    }

    #[Test]
    public function redactsPersonalDataFromTheMessageAndFrames(): void
    {
        $entry = self::entry('Mail to jane@example.org failed from 10.1.2.3')
            + ['trace' => '#0 /a.php(1): send(\'jane@example.org\')'];

        $result = LastErrorFormatter::format($entry, false);

        self::assertStringNotContainsString('jane@example.org', $result['message']);
        self::assertStringNotContainsString('10.1.2.3', $result['message']);
        self::assertStringNotContainsString('jane@example.org', $result['frames'][0]);
    }

    #[Test]
    public function capsALongMessageUnlessFullIsRequested(): void
    {
        $long = 'Boom '.str_repeat('x', 5000);

        $short = LastErrorFormatter::format(self::entry($long), false);
        $full = LastErrorFormatter::format(self::entry($long), true);

        self::assertStringEndsWith('…[truncated]', $short['message']);
        self::assertSame($long, $full['message']);
    }

    #[Test]
    public function neverReturnsUserIdsOrIps(): void
    {
        $result = LastErrorFormatter::format(self::entry(self::MESSAGE) + ['user' => 5, 'ip' => '10.0.0.1'], true);

        self::assertArrayNotHasKey('user', $result);
        self::assertArrayNotHasKey('ip', $result);
    }

    /**
     * @return array<string, mixed>
     */
    private static function entry(string $message): array
    {
        return ['level' => 'CRITICAL', 'time' => 'Mon, 15 Jun 2026 16:16:25 +0200', 'component' => 'TYPO3.CMS.Core.Error', 'request_id' => 'abc123', 'message' => $message];
    }
}
