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

namespace KonradMichalik\Typo3AiMate\Tests\Unit\Mcp;

use KonradMichalik\Ttt\Assertion\JsonAssertions;
use KonradMichalik\Typo3AiMate\Mate\{ProfileProvider, Typo3CliRunner};
use KonradMichalik\Typo3AiMate\Mcp\LastErrorTool;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * LastErrorToolTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class LastErrorToolTest extends TestCase
{
    use DecodesResponses;
    use JsonAssertions;
    private string $rootDir;

    protected function setUp(): void
    {
        $this->rootDir = sys_get_temp_dir().'/typo3-ai-mate-lasterr-'.bin2hex(random_bytes(8));
        mkdir($this->rootDir.'/vendor/bin', 0o777, true);
        mkdir($this->rootDir.'/var/log/profiles', 0o777, true);
    }

    protected function tearDown(): void
    {
        foreach ([$this->rootDir.'/vendor/bin/typo3', $this->rootDir.'/var/log/profiles/abc123.json'] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        foreach (['/vendor/bin', '/vendor', '/var/log/profiles', '/var/log', '/var', ''] as $dir) {
            rmdir($this->rootDir.$dir);
        }
    }

    #[Test]
    public function addsTheProfileTokenAndResourceUriWhenAProfileExistsForTheRequest(): void
    {
        file_put_contents($this->rootDir.'/var/log/profiles/abc123.json', json_encode(['token' => 'abc123', 'schemaVersion' => 1, 'url' => '/', 'status' => 500], \JSON_THROW_ON_ERROR));

        $result = $this->decode($this->tool(['found' => true, 'request_id' => 'abc123', 'message' => 'Boom'])->lastError());

        self::assertJsonPath($result, 'profile.token', 'abc123');
        self::assertJsonPath($result, 'profile.resource_uri', 'typo3-profiler://profile/abc123');
    }

    #[Test]
    public function omitsTheProfileWhenNoneWasRecordedForTheRequest(): void
    {
        $result = $this->decode($this->tool(['found' => true, 'request_id' => 'nope', 'message' => 'Boom'])->lastError());

        self::assertJsonPath($result, 'found', true);
        self::assertArrayNotHasKey('profile', $result);
    }

    #[Test]
    public function passesFoundFalseThroughUntouched(): void
    {
        $result = $this->decode($this->tool(['found' => false])->lastError());

        self::assertJsonPath($result, 'found', false);
    }

    #[Test]
    public function forwardsTheFullFlagToTheCommand(): void
    {
        $result = $this->decode($this->tool(['found' => false], true)->lastError(true));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:logs:last-error');
        self::assertJsonPath($result, 'args', ['--full']);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function tool(array $payload, bool $echoArgs = false): LastErrorTool
    {
        $body = $echoArgs
            ? "echo json_encode(['command' => \$argv[1] ?? null, 'args' => array_slice(\$argv, 2)]);"
            : 'echo '.var_export(json_encode($payload), true).';';
        file_put_contents($this->rootDir.'/vendor/bin/typo3', '<?php '.$body);

        return new LastErrorTool(new Typo3CliRunner($this->rootDir), new ProfileProvider($this->rootDir));
    }
}
