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

namespace KonradMichalik\Typo3AiMate\Command\Support;

use KonradMichalik\Typo3AiMate\Support\Cast;

use function in_array;

/**
 * LastErrorSelector.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class LastErrorSelector
{
    private const array ERROR_LEVELS = ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'];

    /**
     * The newest entry at level error or above. Entries may come from several
     * files in any file order, so recency is the entry's own timestamp. On equal
     * timestamps the later entry wins, since log files are chronological, and
     * an entry without a parseable timestamp never displaces one that has it.
     *
     * @param iterable<array<string, mixed>> $entries
     *
     * @return array<string, mixed>|null
     */
    public static function select(iterable $entries): ?array
    {
        $best = null;
        $bestTime = false;
        foreach ($entries as $entry) {
            if (!in_array(Cast::string($entry['level'] ?? ''), self::ERROR_LEVELS, true)) {
                continue;
            }
            $time = strtotime(Cast::string($entry['time'] ?? ''));
            if (null === $best || false === $bestTime || (false !== $time && $time >= $bestTime)) {
                $best = $entry;
                $bestTime = $time;
            }
        }

        return $best;
    }
}
