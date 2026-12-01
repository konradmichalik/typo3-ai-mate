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

namespace KonradMichalik\Typo3AiMate\Mate;

use JsonException;
use RuntimeException;
use Symfony\Component\Process\Process;

use function is_array;
use function is_string;
use function sprintf;

/**
 * Typo3CliRunner.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final readonly class Typo3CliRunner
{
    private const TIMEOUT_SECONDS = 120;

    public function __construct(private string $rootDir) {}

    /**
     * Run a TYPO3 console command and decode its stdout as a JSON array.
     *
     * @param list<string|int>           $arguments positional arguments
     * @param array<string, scalar|null> $options   --key=value pairs; a true bool becomes a bare --flag, null, '' and false are left out
     *
     * @return array<mixed>
     */
    public function json(string $command, array $arguments = [], array $options = []): array
    {
        $output = $this->run($command, $arguments, $options);

        $decoded = $this->decodeJson($output);
        if (!is_array($decoded)) {
            throw new RuntimeException(sprintf('Command "%s" did not return valid JSON: %s', $command, $this->excerpt($output)), 1718000101);
        }

        // Only a bare {"error": "..."} means the command could not run at all (bad
        // bootstrap, missing argument, ...). A response that pairs "error" with
        // other keys is a domain miss with context (e.g. FlexFormCommand's
        // dataStructureResolved=false + table/uid/field) - {@see ToolResult}
        // relies on that same sole-key shape to report it as "unsupported", so it
        // must reach jsonOrError() unthrown and intact here.
        if (['error'] === array_keys($decoded) && is_string($decoded['error'])) {
            throw new RuntimeException(sprintf('Command "%s" reported an error: %s', $command, $decoded['error']), 1718000102);
        }

        return $decoded;
    }

    /**
     * Like {@see json()}, but never throws: on failure it returns a structured
     * {"error": "..."} envelope. The MCP tools use this so a command failure
     * (bad bootstrap, missing argument, polluted output) surfaces to the
     * assistant as a readable cause instead of an opaque protocol-level error.
     *
     * @param list<string|int>           $arguments
     * @param array<string, scalar|null> $options
     *
     * @return array<mixed>
     */
    public function jsonOrError(string $command, array $arguments = [], array $options = []): array
    {
        try {
            return $this->json($command, $arguments, $options);
        } catch (RuntimeException $exception) {
            return ['error' => $exception->getMessage()];
        }
    }

    /**
     * @param list<string|int>           $arguments
     * @param array<string, scalar|null> $options
     */
    public function run(string $command, array $arguments = [], array $options = []): string
    {
        $process = new Process(
            $this->buildCommandLine($command, $arguments, $options),
            $this->rootDir,
            self::buildEnvironment(getenv('TYPO3_CONTEXT')),
        );
        $process->setTimeout(self::TIMEOUT_SECONDS);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new RuntimeException(sprintf('TYPO3 command "%s" failed (exit %s): %s', $command, (string) $process->getExitCode(), trim($process->getErrorOutput()) ?: $this->excerpt($process->getOutput())), 1718000103);
        }

        return $process->getOutput();
    }

    /**
     * The application context of the Mate process is passed through, so a
     * Development/DDEV installation is inspected as exactly that and a
     * Production context still reaches AbstractJsonCommand's gate. Only an unset
     * or empty context falls back to Development. A context that a project sets
     * solely in a .env file loaded at boot is invisible here and gets shadowed by
     * the fallback; export TYPO3_CONTEXT for the Mate process in that case.
     *
     * @internal public for unit testing only
     *
     * @return array<string, string>
     */
    public static function buildEnvironment(string|false $parentContext): array
    {
        return [
            'TYPO3_CONTEXT' => false === $parentContext || '' === $parentContext ? 'Development' : $parentContext,
            // XDEBUG_MODE=off spares each spawned TYPO3 boot the Xdebug overhead
            // (a 3-10x slowdown on debug-enabled dev machines).
            'XDEBUG_MODE' => 'off',
        ];
    }

    /**
     * Decode the command's stdout as JSON, tolerating leading noise. The booted
     * TYPO3 may print PHP warnings, notices or deprecations (e.g. a missing
     * encryptionKey) before the JSON document — those would otherwise corrupt the
     * stream and surface as an opaque MCP error. Our commands emit a single JSON
     * document last, so we retry from its first `{`/`[` if the raw decode fails.
     */
    private function tryDecode(string $json): mixed
    {
        try {
            return json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }
    }

    private function decodeJson(string $output): mixed
    {
        $decoded = $this->tryDecode($output);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Retry from the first `{`/`[`, skipping any leading noise.
        $offsets = array_filter(
            [strpos($output, '{'), strpos($output, '[')],
            static fn (int|false $offset): bool => false !== $offset,
        );

        return [] === $offsets ? null : $this->tryDecode(substr($output, min($offsets)));
    }

    /**
     * @param list<string|int>           $arguments
     * @param array<string, scalar|null> $options
     *
     * @return list<string>
     */
    private function buildCommandLine(string $command, array $arguments, array $options): array
    {
        $line = [\PHP_BINARY, $this->rootDir.'/vendor/bin/typo3', $command];

        foreach ($options as $name => $value) {
            if (null === $value || '' === $value || false === $value) {
                continue;
            }
            if (true === $value) {
                $line[] = '--'.$name;
                continue;
            }
            // The "=" binds a value that starts with "-" to its option, where a
            // separate token would be parsed as another option.
            $line[] = '--'.$name.'='.$value;
        }

        // End-of-options separator before the positional arguments: a value that
        // happens to start with "-"/"--" (e.g. a table or page id from the MCP
        // client) is then always parsed as an argument, never as a CLI option.
        if ([] !== $arguments) {
            $line[] = '--';
            foreach ($arguments as $argument) {
                $line[] = (string) $argument;
            }
        }

        return $line;
    }

    private function excerpt(string $value): string
    {
        $value = trim($value);

        return mb_strlen($value) > 500 ? mb_substr($value, 0, 500).'…' : $value;
    }
}
