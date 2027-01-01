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

namespace KonradMichalik\Typo3AiMate\Command;

use KonradMichalik\Typo3AiMate\Command\Support\{LogAggregator, LogFileReader, SinceInput};
use KonradMichalik\Typo3AiMate\Support\Cast;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\{InputInterface, InputOption};
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Core\Environment;

use function is_string;

/**
 * LogsCommand.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
#[AsCommand(
    name: 'typo3-ai-mate:logs:search',
    description: 'Search the TYPO3 logs (level/component/request-id/query) and return matching entries as JSON.',
)]
final class LogsCommand extends AbstractJsonCommand
{
    /**
     * PSR-3 severity order: lower number = more severe. A --level filter keeps
     * entries at or above the given severity.
     */
    private const array SEVERITY = [
        'EMERGENCY' => 0,
        'ALERT' => 1,
        'CRITICAL' => 2,
        'ERROR' => 3,
        'WARNING' => 4,
        'NOTICE' => 5,
        'INFO' => 6,
        'DEBUG' => 7,
    ];

    /**
     * TYPO3's exception handler writes the full stack trace and JSON context
     * into the log *message* itself (tens of kB per entry), which deduplication
     * alone does not bound. Cap the message body so summaries stay token-cheap.
     */
    private const int MESSAGE_LIMIT = 2000;

    /**
     * A file mtime can lag behind the TYPO3 clock (host and container clock skew),
     * the per-entry filter still cuts exactly at the bound.
     */
    private const int MTIME_SLACK_SECONDS = 3600;

    private readonly LogFileReader $reader;

    public function __construct()
    {
        parent::__construct();
        $this->reader = new LogFileReader();
    }

    /**
     * @param array<string, mixed> $entry
     */
    public function entryMatches(array $entry, ?int $minSeverity, ?string $component, ?string $query, ?string $requestId): bool
    {
        if (null !== $minSeverity && (self::SEVERITY[Cast::string($entry['level'] ?? '')] ?? 7) > $minSeverity) {
            return false;
        }
        if (null !== $component && !str_contains(Cast::string($entry['component'] ?? ''), $component)) {
            return false;
        }
        if (null !== $requestId && Cast::string($entry['request_id'] ?? '') !== $requestId) {
            return false;
        }
        if (null !== $query && !str_contains(Cast::string($entry['message'] ?? ''), $query)) {
            return false;
        }

        return true;
    }

    /**
     * Whether the entry's timestamp is at or after the given lower bound. A null
     * bound (no --since) always matches.
     *
     * @param array<string, mixed> $entry
     */
    public function entryReachesSince(array $entry, ?int $sinceTimestamp): bool
    {
        if (null === $sinceTimestamp) {
            return true;
        }
        $time = strtotime(Cast::string($entry['time'] ?? ''));

        return false !== $time && $time >= $sinceTimestamp;
    }

    /**
     * Deduplicate entries by message, count occurrences and keep the most recent
     * timestamp, compared by value since files are read in name order. The full
     * stack trace is intentionally dropped — this is the compact summary view.
     *
     * @param list<array<string, mixed>> $entries
     *
     * @return list<array{message: string, level: string, component: string, count: int, lastSeen: string, exampleRequestId: string}>
     */
    public function aggregate(array $entries): array
    {
        return (new LogAggregator(self::MESSAGE_LIMIT))->summaries($entries);
    }

    public function resolveMinSeverity(mixed $level): ?int
    {
        if (!is_string($level) || '' === $level) {
            return null;
        }

        return self::SEVERITY[strtoupper(trim($level))] ?? null;
    }

    /**
     * Parse the tail window of every TYPO3 log file in var/log into a flat list,
     * file by file in name order, and say whether any file was cut to it. Files last
     * modified well before $since are skipped. Shared with the render-page command,
     * which reuses this command as the log parser rather than re-globbing var/log.
     *
     * @return array{entries: list<array<string, mixed>>, truncated: bool}
     */
    public function readEntries(?int $since = null): array
    {
        $entries = [];
        $truncated = false;
        foreach ($this->logFiles($since) as $file) {
            $result = $this->reader->read($file);
            $truncated = $truncated || $this->cutReachesSince($result, $since);
            foreach ($result['entries'] as $entry) {
                $entries[] = $entry;
            }
        }

        return ['entries' => $entries, 'truncated' => $truncated];
    }

    protected function configure(): void
    {
        $this
            ->addOption('level', null, InputOption::VALUE_REQUIRED, 'Minimum severity (emergency|alert|critical|error|warning|notice|info|debug)')
            ->addOption('component', null, InputOption::VALUE_REQUIRED, 'Filter by component/channel substring')
            ->addOption('query', null, InputOption::VALUE_REQUIRED, 'Full-text substring to match in the message')
            ->addOption('request-id', null, InputOption::VALUE_REQUIRED, 'Filter by request id (correlates with profile token)')
            ->addOption('since', null, InputOption::VALUE_REQUIRED, 'Only entries at or after this time: relative (e.g. 30m, 2h, 7d) or any parseable date')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'summary (distinct messages with counts, default) or full (individual entries with truncated traces)', 'summary')
            ->addOption('trace-limit', null, InputOption::VALUE_REQUIRED, 'In full format, truncate each stack trace to this many characters (0 = unlimited)', '2000')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum number of distinct messages (summary) or most recent entries (full)', '50');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $since = SinceInput::timestamp($input->getOption('since'));
        $filters = [
            'minSeverity' => $this->resolveMinSeverity($input->getOption('level')),
            'component' => $this->stringOption($input->getOption('component')),
            'query' => $this->stringOption($input->getOption('query')),
            'requestId' => $this->stringOption($input->getOption('request-id')),
            'since' => $since,
        ];
        $limit = max(1, Cast::int($input->getOption('limit')));
        $truncated = false;
        $entries = $this->matchingEntries($this->logFiles($since), $filters, $truncated);
        $aggregator = new LogAggregator(self::MESSAGE_LIMIT);

        $isFull = 'full' === strtolower(trim(Cast::string($input->getOption('format'))));
        $payload = $isFull
            ? $aggregator->recent($entries, $limit, max(0, Cast::int($input->getOption('trace-limit'))))
            : $aggregator->summary($entries, $limit);
        if ($truncated) {
            $payload['_truncated'] = true;
        }

        return $this->emit($output, $payload);
    }

    /**
     * Yield every entry across the given files that passes all filters. Files are
     * read one at a time so only a single file's entries are held at once.
     * $truncated is set once a file was cut to its tail window, so read it only
     * after the generator is consumed.
     *
     * @param list<string>                                                                                                      $files
     * @param array{minSeverity: int|null, component: string|null, query: string|null, requestId: string|null, since: int|null} $filters
     *
     * @return iterable<array<string, mixed>>
     */
    private function matchingEntries(array $files, array $filters, bool &$truncated): iterable
    {
        foreach ($files as $file) {
            $result = $this->reader->read($file);
            $truncated = $truncated || $this->cutReachesSince($result, $filters['since']);
            foreach ($result['entries'] as $entry) {
                if ($this->entryPasses($entry, $filters)) {
                    yield $entry;
                }
            }
        }
    }

    /**
     * @param array<string, mixed>                                                                                              $entry
     * @param array{minSeverity: int|null, component: string|null, query: string|null, requestId: string|null, since: int|null} $filters
     */
    private function entryPasses(array $entry, array $filters): bool
    {
        return $this->entryMatches($entry, $filters['minSeverity'], $filters['component'], $filters['query'], $filters['requestId'])
            && $this->entryReachesSince($entry, $filters['since']);
    }

    /**
     * Whether the tail window cut may have dropped entries at or after $since. The
     * window is chronological, so a first entry dated before the bound means it did not.
     *
     * @param array{entries: list<array<string, mixed>>, truncated: bool} $result
     */
    private function cutReachesSince(array $result, ?int $since): bool
    {
        if (!$result['truncated'] || null === $since || [] === $result['entries']) {
            return $result['truncated'];
        }
        $time = strtotime(Cast::string($result['entries'][0]['time'] ?? ''));

        return false === $time || $time >= $since;
    }

    /**
     * The log files to read. When a --since lower bound is given, files whose last
     * modification predates it by more than the slack cannot contain newer entries
     * and are skipped.
     *
     * @return list<string>
     */
    private function logFiles(?int $since = null): array
    {
        $files = glob(Environment::getVarPath().'/log/typo3_*.log') ?: [];
        sort($files);
        if (null !== $since) {
            clearstatcache();
            $threshold = $since - self::MTIME_SLACK_SECONDS;
            $files = array_values(array_filter($files, static fn (string $file): bool => is_file($file) && (int) filemtime($file) >= $threshold));
        }

        return $files;
    }

    private function stringOption(mixed $value): ?string
    {
        return is_string($value) && '' !== $value ? $value : null;
    }
}
