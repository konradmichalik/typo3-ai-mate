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

use KonradMichalik\Typo3AiMate\Command\Support\{LastErrorFormatter, LogFileReader};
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
    private const string TRACE = "#0 /var/www/Classes/Bar.php(7): Foo->run()\n#1 {main}";

    #[Test]
    public function extractsExceptionClassCodeFileAndLine(): void
    {
        $result = LastErrorFormatter::format(self::fileWriterEntry('Something broke'), false);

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
        $result = LastErrorFormatter::format(self::entryFromLine(self::fileWriterLine('Boom', file: '/srv/jane@example.org/x.php')), false);

        self::assertStringNotContainsString('jane@example.org', $result['exception']['file'] ?? '');
    }

    #[Test]
    public function parsesTheFileWriterFormatWithTheStackTraceFromTheJsonContext(): void
    {
        $result = LastErrorFormatter::format(self::fileWriterEntry('Something broke'), false);

        self::assertSame(['#0 /var/www/Classes/Bar.php(7): Foo->run()', '#1 {main}'], $result['frames']);
        self::assertStringEndsWith('in file /var/www/Classes/Foo.php:42', $result['message']);
        self::assertStringNotContainsString('Stack trace', $result['message']);
    }

    #[Test]
    public function keepsAMultiLineExceptionMessageAndTakesTheFramesFromTheJsonContext(): void
    {
        $result = LastErrorFormatter::format(self::fileWriterEntry("First line\nSecond line"), false);

        self::assertSame(['#0 /var/www/Classes/Bar.php(7): Foo->run()', '#1 {main}'], $result['frames']);
        self::assertStringContainsString("First line\nSecond line", $result['message']);
        self::assertStringNotContainsString('Stack trace', $result['message']);
        self::assertSame(1476107295, $result['exception']['code'] ?? null);
    }

    #[Test]
    public function fullKeepsTheCompleteMultiLineMessageIncludingTheJsonContext(): void
    {
        $line = self::fileWriterLine("First line\nSecond line");

        $result = LastErrorFormatter::format(self::entryFromLine($line), true);

        self::assertSame(strstr($line, 'Core: Exception handler'), $result['message']);
        self::assertCount(2, $result['frames']);
    }

    #[Test]
    public function splitsTheContextAfterAMessageThatContainsTheSeparator(): void
    {
        $result = LastErrorFormatter::format(self::fileWriterEntry('bad value - {foo}'), false);

        self::assertSame(['#0 /var/www/Classes/Bar.php(7): Foo->run()', '#1 {main}'], $result['frames']);
        self::assertStringContainsString('bad value - {foo}', $result['message']);
        self::assertStringNotContainsString('"mode"', $result['message']);
    }

    #[Test]
    public function keepsANonNumericExceptionCodeAsString(): void
    {
        $result = LastErrorFormatter::format(self::entryFromLine(self::fileWriterLine('Base table not found', class: 'PDOException', code: '42S02')), false);

        $exception = $result['exception'] ?? null;
        self::assertNotNull($exception);
        self::assertSame('PDOException', $exception['class']);
        self::assertSame('42S02', $exception['code']);
        self::assertSame(42, $exception['line']);
    }

    #[Test]
    public function keepsAnAllDigitSqlStateAsString(): void
    {
        $result = LastErrorFormatter::format(self::entryFromLine(self::fileWriterLine('Connection failure', class: 'PDOException', code: '08006')), false);

        self::assertSame('08006', $result['exception']['code'] ?? null);
    }

    #[Test]
    public function takesTheContextFromTheLastLineWhenTheFirstLineEndsInJson(): void
    {
        $result = LastErrorFormatter::format(self::fileWriterEntry("Invalid - {\"a\":1}\nmore"), false);

        self::assertSame(['#0 /var/www/Classes/Bar.php(7): Foo->run()', '#1 {main}'], $result['frames']);
        self::assertStringContainsString("Invalid - {\"a\":1}\nmore", $result['message']);
    }

    #[Test]
    public function keepsAMultiLineMessageWithoutStackTrace(): void
    {
        $result = LastErrorFormatter::format(self::entryFromLine(self::fileWriterLine("First line\nSecond line", stackTrace: false)), false);

        self::assertSame([], $result['frames']);
        self::assertStringEndsWith("line 42: First line\nSecond line", $result['message']);
        self::assertSame(1476107295, $result['exception']['code'] ?? null);
    }

    #[Test]
    public function takesTheFramesFromAStackTraceInTheMessageWhenTheContextHasNone(): void
    {
        $line = 'Mon, 15 Jun 2026 16:16:25 +0200 [ERROR] request="abc123" component="App": Failed: RuntimeException: boom in /var/www/a.php:3'
            ."\nStack trace:\n#0 /var/www/b.php(5): foo()\n#1 {main} - {\"uid\":5}";

        $result = LastErrorFormatter::format(self::entryFromLine($line), false);

        self::assertSame(['#0 /var/www/b.php(5): foo()', '#1 {main}'], $result['frames']);
        self::assertStringNotContainsString('uid', $result['message']);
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
        $entry = self::entry('Boom') + ['trace' => $trace."\n"];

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
        $result = LastErrorFormatter::format(self::fileWriterEntry('Boom') + ['user' => 5, 'ip' => '10.0.0.1'], true);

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

    /**
     * @return array<string, mixed>
     */
    private static function fileWriterEntry(string $message): array
    {
        return self::entryFromLine(self::fileWriterLine($message));
    }

    /**
     * Read a written line back through LogFileReader, which keeps the first line
     * as the entry's message and appends every further line to its trace.
     *
     * @return array<string, mixed>
     */
    private static function entryFromLine(string $line): array
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'last-error');
        file_put_contents($file, $line."\n");
        try {
            $entries = (new LogFileReader())->read($file)['entries'];
        } finally {
            unlink($file);
        }
        self::assertCount(1, $entries);

        return $entries[0];
    }

    /**
     * One line as TYPO3's FileWriter writes the record of
     * AbstractExceptionHandler::writeLogEntries() (identical in v13 and v14):
     * interpolated message, formatException() when the stack trace is logged,
     * and " - " with the JSON context.
     */
    private static function fileWriterLine(string $message, string $class = 'RuntimeException', int|string $code = 1476107295, string $file = '/var/www/Classes/Foo.php', bool $stackTrace = true): string
    {
        $context = [
            'mode' => 'WEB',
            'application_mode' => 'FE',
            'exception_class' => $class,
            'exception_code' => $code,
            'file' => $file,
            'line' => 42,
            'message' => $message,
            'request_url' => 'https://example.test/page',
            'exception' => $stackTrace ? sprintf("%s: %s in %s:42\nStack trace:\n%s", $class, $message, $file, self::TRACE) : null,
        ];
        $interpolated = sprintf('Core: Exception handler (WEB: FE): %s, code #%s, file %s, line 42: %s', $class, $code, $file, $message);
        if ($stackTrace) {
            $interpolated .= sprintf('- %s: %s, in file %s:42', substr((string) strrchr('\\'.$class, '\\'), 1), $message, $file);
        }

        return sprintf('Mon, 15 Jun 2026 16:16:25 +0200 [CRITICAL] request="abc123" component="TYPO3.CMS.Core.Error": %s - %s', $interpolated, json_encode($context, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES));
    }
}
