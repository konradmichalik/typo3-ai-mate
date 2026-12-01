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

namespace KonradMichalik\Typo3AiMate\Tests\Unit\Mate;

use KonradMichalik\Typo3AiMate\Mate\Typo3CliRunner;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function dirname;

/**
 * Typo3CliRunnerTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class Typo3CliRunnerTest extends TestCase
{
    private string $rootDir;

    protected function setUp(): void
    {
        $this->rootDir = sys_get_temp_dir().'/typo3-ai-mate-'.bin2hex(random_bytes(8));
        mkdir($this->rootDir.'/vendor/bin', 0o777, true);

        // Fake CLI: branches on the first argument (the command name).
        $script = <<<'PHP_WRAP'
        <?php
        $command = $argv[1] ?? '';
        switch ($command) {
            case 'ok':       echo json_encode(['hello' => 'world', 'args' => array_slice($argv, 2)]); break;
            case 'list':     echo json_encode(['a', 'b', 'c']); break;
            case 'notjson':  echo 'this is not json'; break;
            case 'warned':   echo "PHP Warning:  Undefined array key \"encryptionKey\" in HashService.php on line 43\n"; echo json_encode(['extension' => 'ext', 'matches' => []]); break;
            case 'errfield': echo json_encode(['error' => 'something broke']); break;
            case 'errwithcontext': echo json_encode(['table' => 'tt_content', 'dataStructureResolved' => false, 'error' => 'no such plugin']); break;
            case 'fail':     fwrite(STDERR, 'boom'); exit(1);
            case 'parsed':
                require AUTOLOAD;
                $definition = new Symfony\Component\Console\Input\InputDefinition([
                    new Symfony\Component\Console\Input\InputArgument('command'),
                    new Symfony\Component\Console\Input\InputOption('tag', null, Symfony\Component\Console\Input\InputOption::VALUE_REQUIRED),
                ]);
                $input = new Symfony\Component\Console\Input\ArgvInput($argv, $definition);
                echo json_encode(['tag' => $input->getOption('tag')]);
                break;
        }
        PHP_WRAP;
        $autoload = var_export(dirname(__DIR__, 3).'/vendor/autoload.php', true);
        file_put_contents($this->rootDir.'/vendor/bin/typo3', str_replace('AUTOLOAD', $autoload, $script));
    }

    protected function tearDown(): void
    {
        @unlink($this->rootDir.'/vendor/bin/typo3');
        @rmdir($this->rootDir.'/vendor/bin');
        @rmdir($this->rootDir.'/vendor');
        @rmdir($this->rootDir);
    }

    #[Test]
    public function jsonDecodesStdoutObjectAndForwardsArguments(): void
    {
        $result = (new Typo3CliRunner($this->rootDir))->json('ok', ['tt_content'], ['list' => true, 'skip' => false]);

        self::assertSame('world', $result['hello']);
        // Options first, then the end-of-options separator, then positional args.
        self::assertSame(['--list', '--', 'tt_content'], $result['args']);
    }

    #[Test]
    public function jsonSkipsOptionsWithoutAValueButKeepsZero(): void
    {
        $result = (new Typo3CliRunner($this->rootDir))->json('ok', [], [
            'missing' => null,
            'empty' => '',
            'zero' => 0,
            'zero-string' => '0',
            'off' => false,
            'on' => true,
        ]);

        self::assertSame(['--zero=0', '--zero-string=0', '--on'], $result['args']);
    }

    #[Test]
    public function jsonPassesOptionValuesStartingWithADashAsTheValue(): void
    {
        $result = (new Typo3CliRunner($this->rootDir))->json('parsed', [], ['tag' => '-foo']);

        self::assertSame(['tag' => '-foo'], $result);
    }

    #[Test]
    public function jsonPassesOptionLikeArgumentValuesAfterTheSeparator(): void
    {
        $result = (new Typo3CliRunner($this->rootDir))->json('ok', ['--help']);

        // The "--help" value stays a positional argument (after "--"), so it can
        // never be interpreted as an option of the target command.
        self::assertSame(['--', '--help'], $result['args']);
    }

    #[Test]
    public function jsonDecodesStdoutList(): void
    {
        self::assertSame(['a', 'b', 'c'], (new Typo3CliRunner($this->rootDir))->json('list'));
    }

    #[Test]
    public function jsonToleratesPhpWarningsPrintedBeforeTheJsonDocument(): void
    {
        $result = (new Typo3CliRunner($this->rootDir))->json('warned');

        self::assertSame('ext', $result['extension']);
        self::assertSame([], $result['matches']);
    }

    #[Test]
    public function jsonThrowsOnInvalidJson(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/did not return valid JSON/');

        (new Typo3CliRunner($this->rootDir))->json('notjson');
    }

    #[Test]
    public function jsonThrowsWhenCommandReportsErrorField(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/something broke/');

        (new Typo3CliRunner($this->rootDir))->json('errfield');
    }

    #[Test]
    public function jsonPassesThroughADomainMissThatPairsErrorWithOtherFields(): void
    {
        // A bare {"error": "..."} means the command could not run at all. An
        // "error" key alongside other fields is a domain miss with context (e.g.
        // FlexFormCommand's dataStructureResolved=false), which must reach the
        // caller intact rather than being collapsed to a bare error.
        $result = (new Typo3CliRunner($this->rootDir))->json('errwithcontext');

        self::assertSame('tt_content', $result['table']);
        self::assertFalse($result['dataStructureResolved']);
        self::assertSame('no such plugin', $result['error']);
    }

    #[Test]
    public function jsonThrowsOnNonZeroExitCode(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/failed \(exit 1\): boom/');

        (new Typo3CliRunner($this->rootDir))->json('fail');
    }

    #[Test]
    public function jsonOrErrorReturnsDecodedDataOnSuccess(): void
    {
        $result = (new Typo3CliRunner($this->rootDir))->jsonOrError('ok');

        self::assertSame('world', $result['hello']);
    }

    #[Test]
    public function jsonOrErrorReturnsAnErrorEnvelopeInsteadOfThrowing(): void
    {
        $result = (new Typo3CliRunner($this->rootDir))->jsonOrError('fail');

        self::assertArrayHasKey('error', $result);
        self::assertIsString($result['error']);
        self::assertStringContainsString('failed (exit 1): boom', $result['error']);
    }

    #[Test]
    public function buildEnvironmentPassesTheParentApplicationContextThroughUnchanged(): void
    {
        $environment = Typo3CliRunner::buildEnvironment('Development/DDEV');

        self::assertSame('Development/DDEV', $environment['TYPO3_CONTEXT']);
    }

    #[Test]
    public function buildEnvironmentKeepsAProductionContextSoTheCommandGateCanRefuseIt(): void
    {
        $environment = Typo3CliRunner::buildEnvironment('Production/Staging');

        self::assertSame('Production/Staging', $environment['TYPO3_CONTEXT']);
    }

    #[Test]
    public function buildEnvironmentFallsBackToDevelopmentWhenTheContextIsUnset(): void
    {
        $environment = Typo3CliRunner::buildEnvironment(false);

        self::assertSame('Development', $environment['TYPO3_CONTEXT']);
        self::assertSame('off', $environment['XDEBUG_MODE']);
    }

    #[Test]
    public function buildEnvironmentFallsBackToDevelopmentWhenTheContextIsEmpty(): void
    {
        self::assertSame('Development', Typo3CliRunner::buildEnvironment('')['TYPO3_CONTEXT']);
    }
}
