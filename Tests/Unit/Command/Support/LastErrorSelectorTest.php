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

use KonradMichalik\Typo3AiMate\Command\Support\LastErrorSelector;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * LastErrorSelectorTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class LastErrorSelectorTest extends TestCase
{
    #[Test]
    public function picksTheNewestErrorLevelEntryByTimestamp(): void
    {
        $picked = LastErrorSelector::select([
            self::entry('ERROR', 'Mon, 15 Jun 2026 16:00:00 +0200', 'older'),
            self::entry('CRITICAL', 'Mon, 15 Jun 2026 16:10:00 +0200', 'newest'),
            self::entry('ERROR', 'Mon, 15 Jun 2026 16:05:00 +0200', 'middle'),
        ]);

        self::assertSame('newest', $picked['message'] ?? null);
    }

    #[Test]
    public function picksTheNewestAcrossFilesEvenWhenAnEarlierFileIsNewer(): void
    {
        $fileA = [self::entry('ERROR', 'Mon, 15 Jun 2026 17:00:00 +0200', 'from file a')];
        $fileB = [self::entry('ERROR', 'Mon, 15 Jun 2026 16:00:00 +0200', 'from file b')];

        $picked = LastErrorSelector::select([...$fileA, ...$fileB]);

        self::assertSame('from file a', $picked['message'] ?? null);
    }

    #[Test]
    public function ignoresEntriesBelowErrorSeverity(): void
    {
        $picked = LastErrorSelector::select([
            self::entry('ERROR', 'Mon, 15 Jun 2026 16:00:00 +0200', 'the error'),
            self::entry('WARNING', 'Mon, 15 Jun 2026 16:30:00 +0200', 'newer warning'),
            self::entry('INFO', 'Mon, 15 Jun 2026 16:40:00 +0200', 'newer info'),
        ]);

        self::assertSame('the error', $picked['message'] ?? null);
    }

    #[Test]
    public function returnsNullWithoutAnyErrorLevelEntry(): void
    {
        self::assertNull(LastErrorSelector::select([self::entry('WARNING', 'Mon, 15 Jun 2026 16:00:00 +0200', 'w')]));
        self::assertNull(LastErrorSelector::select([]));
    }

    #[Test]
    public function aLaterEntryWinsOnEqualOrUnparseableTimestamps(): void
    {
        $same = LastErrorSelector::select([
            self::entry('ERROR', 'Mon, 15 Jun 2026 16:00:00 +0200', 'first'),
            self::entry('ERROR', 'Mon, 15 Jun 2026 16:00:00 +0200', 'second'),
        ]);
        $garbled = LastErrorSelector::select([
            self::entry('ERROR', 'not a date', 'first'),
            self::entry('ERROR', 'not a date', 'second'),
        ]);

        $mixed = LastErrorSelector::select([
            self::entry('ERROR', 'Mon, 15 Jun 2026 16:00:00 +0200', 'dated'),
            self::entry('ERROR', 'not a date', 'undated'),
        ]);

        self::assertSame('dated', $mixed['message'] ?? null);
        self::assertSame('second', $same['message'] ?? null);
        self::assertSame('second', $garbled['message'] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    private static function entry(string $level, string $time, string $message): array
    {
        return ['level' => $level, 'time' => $time, 'message' => $message, 'component' => 'TYPO3.CMS', 'request_id' => 'r'];
    }
}
