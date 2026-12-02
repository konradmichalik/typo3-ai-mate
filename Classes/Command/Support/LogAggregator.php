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
use SplMinHeap;

use function array_slice;
use function array_values;
use function count;

/**
 * LogAggregator.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final readonly class LogAggregator
{
    public function __construct(private int $messageLimit) {}

    /**
     * @param iterable<array<string, mixed>> $entries
     *
     * @return array{mode: string, totalMatched: int, distinct: int, entries: list<array<string, mixed>>}
     */
    public function summary(iterable $entries, int $limit): array
    {
        $grouped = [];
        $total = 0;
        foreach ($entries as $entry) {
            ++$total;
            $grouped = $this->accumulate($grouped, $entry);
        }
        $summaries = $this->sortSummaries($grouped);

        return [
            'mode' => 'summary',
            'totalMatched' => $total,
            'distinct' => count($summaries),
            'entries' => array_slice($summaries, 0, $limit),
        ];
    }

    /**
     * The newest $limit entries by their own timestamp, oldest first, since entries
     * arrive file by file. Ties go to the later entry, as in {@see LastErrorSelector}.
     *
     * @param iterable<array<string, mixed>> $entries
     *
     * @return array{mode: string, totalMatched: int, entries: list<array<string, mixed>>}
     */
    public function recent(iterable $entries, int $limit, int $traceLimit): array
    {
        /** @var SplMinHeap<array{int, int, array<string, mixed>}> $newest */
        $newest = new SplMinHeap();
        $total = 0;
        foreach ($entries as $entry) {
            $newest->insert([self::timestamp(Cast::string($entry['time'] ?? '')), $total++, $entry]);
            if (count($newest) > $limit) {
                $newest->extract();
            }
        }

        $window = [];
        foreach ($newest as [, , $entry]) {
            $window[] = LogTrimmer::entry($entry, $this->messageLimit, $traceLimit);
        }

        return [
            'mode' => 'full',
            'totalMatched' => $total,
            'entries' => $window,
        ];
    }

    /**
     * Deduplicated summaries only (no payload wrapper), for callers that already
     * hold a bounded entry list.
     *
     * @param iterable<array<string, mixed>> $entries
     *
     * @return list<array{message: string, level: string, component: string, count: int, lastSeen: string, exampleRequestId: string}>
     */
    public function summaries(iterable $entries): array
    {
        $grouped = [];
        foreach ($entries as $entry) {
            $grouped = $this->accumulate($grouped, $entry);
        }

        return $this->sortSummaries($grouped);
    }

    /**
     * Fold one entry into the message-keyed summary map. Grouping by the capped
     * message means near-identical entries whose only difference is deep in an
     * inlined trace collapse into one.
     *
     * @param array<string, array{message: string, level: string, component: string, count: int, lastSeen: string, exampleRequestId: string}> $grouped
     * @param array<string, mixed>                                                                                                            $entry
     *
     * @return array<string, array{message: string, level: string, component: string, count: int, lastSeen: string, exampleRequestId: string}>
     */
    private function accumulate(array $grouped, array $entry): array
    {
        $message = LogTrimmer::message(Cast::string($entry['message'] ?? ''), $this->messageLimit);
        if ('' === $message) {
            return $grouped;
        }
        $grouped[$message] ??= [
            'message' => $message,
            'level' => Cast::string($entry['level'] ?? ''),
            'component' => Cast::string($entry['component'] ?? ''),
            'count' => 0,
            'lastSeen' => '',
            'exampleRequestId' => Cast::string($entry['request_id'] ?? ''),
        ];
        ++$grouped[$message]['count'];
        $time = Cast::string($entry['time'] ?? '');
        if (self::timestamp($time) >= self::timestamp($grouped[$message]['lastSeen'])) {
            $grouped[$message]['lastSeen'] = $time;
        }

        return $grouped;
    }

    /**
     * An unparseable timestamp ranks below every parseable one.
     */
    private static function timestamp(string $time): int
    {
        $timestamp = strtotime($time);

        return false === $timestamp ? \PHP_INT_MIN : $timestamp;
    }

    /**
     * @param array<string, array{message: string, level: string, component: string, count: int, lastSeen: string, exampleRequestId: string}> $grouped
     *
     * @return list<array{message: string, level: string, component: string, count: int, lastSeen: string, exampleRequestId: string}>
     */
    private function sortSummaries(array $grouped): array
    {
        $summaries = array_values($grouped);
        usort($summaries, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        return $summaries;
    }
}
