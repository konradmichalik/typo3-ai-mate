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

namespace KonradMichalik\Typo3AiMate\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function dirname;

/**
 * InstructionsBudgetTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class InstructionsBudgetTest extends TestCase
{
    /**
     * INSTRUCTIONS.md is in every session. Measured at 6,370 bytes (the wayfinder table is about
     * 3.7 kB, the rest are the rules for `unsupported`, `_truncated` and `untrusted_data`), so the
     * limit leaves room for one more table row. Detail belongs in a skill, not here.
     */
    private const int INSTRUCTIONS_BUDGET_BYTES = 6500;

    /**
     * Clients list every skill description against one shared budget and drop whole entries.
     */
    private const int SKILL_DESCRIPTION_MAX_CHARS = 250;

    private string $root;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 2);
    }

    #[Test]
    public function instructionsStayWithinBudget(): void
    {
        $size = filesize($this->root.'/INSTRUCTIONS.md');

        self::assertLessThanOrEqual(self::INSTRUCTIONS_BUDGET_BYTES, $size, 'INSTRUCTIONS.md is always loaded: move detail into a skill.');
    }

    #[Test]
    public function composerDeclaresTheSkillsDirectory(): void
    {
        /** @var array{extra: array{'ai-mate': array{skills: list<string>}}} $composer */
        $composer = json_decode((string) file_get_contents($this->root.'/composer.json'), true, 512, \JSON_THROW_ON_ERROR);

        self::assertSame(['skills'], $composer['extra']['ai-mate']['skills']);
    }

    #[Test]
    public function skillsHaveMatchingNameAndShortDescription(): void
    {
        $skillFiles = glob($this->root.'/skills/*/SKILL.md') ?: [];
        self::assertNotEmpty($skillFiles);

        foreach ($skillFiles as $skillFile) {
            $frontMatter = $this->parseFrontMatter($skillFile);
            $name = $frontMatter['name'];
            $description = $frontMatter['description'];
            self::assertSame(basename(dirname($skillFile)), $name, $skillFile);
            self::assertLessThanOrEqual(self::SKILL_DESCRIPTION_MAX_CHARS, mb_strlen($description), $skillFile);
        }
    }

    #[Test]
    public function instructionsPointToEverySkill(): void
    {
        $instructions = (string) file_get_contents($this->root.'/INSTRUCTIONS.md');

        foreach (glob($this->root.'/skills/*', \GLOB_ONLYDIR) ?: [] as $skillDir) {
            self::assertStringContainsString('`'.basename($skillDir).'`', $instructions);
        }
    }

    /**
     * @return array{name: string, description: string}
     */
    private function parseFrontMatter(string $skillFile): array
    {
        $content = (string) file_get_contents($skillFile);
        preg_match('/\A---\n(.*?)\n---\n/s', $content, $block);
        self::assertSame(1, preg_match('/^name: (.+)$/m', $block[1] ?? '', $name), $skillFile);
        self::assertSame(1, preg_match('/^description: (.+)$/m', $block[1] ?? '', $description), $skillFile);

        return ['name' => $name[1] ?? '', 'description' => $description[1] ?? ''];
    }
}
