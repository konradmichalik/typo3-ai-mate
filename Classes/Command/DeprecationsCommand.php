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

use KonradMichalik\Typo3AiMate\Command\Support\{DeprecationLogData, DeprecationOriginResolver};
use KonradMichalik\Typo3AiMate\Support\{Cast, OwnPackages};
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\{InputInterface, InputOption};
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Finder\Finder;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Utility\GeneralUtility;

use function array_slice;
use function count;

/**
 * DeprecationsCommand.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
#[AsCommand(
    name: 'typo3-ai-mate:upgrade:deprecations',
    description: 'Runtime deprecation notices, deduplicated and grouped by message with counts, as JSON.',
)]
final class DeprecationsCommand extends AbstractJsonCommand
{
    private const string CHANNEL = 'TYPO3.CMS.deprecations';

    private readonly LogsCommand $logSearch;

    public function __construct(private readonly PackageManager $packageManager)
    {
        parent::__construct();
        $this->logSearch = new LogsCommand();
    }

    /**
     * @param array<string, mixed> $entry
     */
    public function isDeprecationEntry(array $entry): bool
    {
        return str_contains(Cast::string($entry['component'] ?? ''), self::CHANNEL);
    }

    /**
     * Deduplicate deprecation log entries by message, count occurrences and
     * keep the most recent timestamp. Entries are expected in chronological
     * (file) order, so the last seen time wins.
     *
     * @param list<array<string, mixed>> $entries
     *
     * @return list<array{message: string, component: string, count: int, lastSeen: string, exampleRequestId: string}>
     */
    public function aggregate(array $entries): array
    {
        $grouped = [];
        foreach ($entries as $entry) {
            $message = Cast::string($entry['message'] ?? '');
            if ('' === $message) {
                continue;
            }
            $grouped[$message] ??= [
                'message' => $message,
                'component' => Cast::string($entry['component'] ?? ''),
                'count' => 0,
                'lastSeen' => '',
                'exampleRequestId' => Cast::string($entry['request_id'] ?? ''),
            ];
            ++$grouped[$message]['count'];
            $grouped[$message]['lastSeen'] = Cast::string($entry['time'] ?? '');
        }

        $deprecations = array_values($grouped);
        usort($deprecations, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        return $deprecations;
    }

    /**
     * Whether at least one writer of the deprecations channel is active.
     *
     * @param array<mixed> $writerConfiguration the [LOG][TYPO3][CMS][deprecations][writerConfiguration] subtree
     */
    public function isDeprecationLoggingEnabled(array $writerConfiguration): bool
    {
        foreach ($writerConfiguration as $writers) {
            foreach (Cast::array($writers) as $writer) {
                if (true !== (Cast::array($writer)['disabled'] ?? false)) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function configure(): void
    {
        $this->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum number of distinct deprecations, most frequent first', '30');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = max(1, Cast::int($input->getOption('limit')));
        $read = $this->logSearch->readEntries();
        $entries = array_map(
            $this->normalizeEntry(...),
            array_values(array_filter($read['entries'], $this->isDeprecationEntry(...))),
        );

        $all = $this->aggregate($entries);
        $deprecations = array_slice($all, 0, $limit);
        if ([] !== $deprecations) {
            $deprecations = $this->attachOrigins($deprecations, $entries);
        }

        return $this->emit($output, [
            'loggingEnabled' => $this->isDeprecationLoggingEnabled($this->writerConfiguration()),
            'totalDistinct' => count($all),
            'deprecations' => $deprecations,
            '_truncated' => count($all) > $limit || $read['truncated'],
        ]);
    }

    /**
     * Point each deprecation back at the likely caller in own code (trace frame
     * if present, otherwise a static reverse search for the deprecated symbol).
     *
     * @param list<array<string, mixed>> $deprecations
     * @param list<array<string, mixed>> $entries
     *
     * @return list<array<string, mixed>>
     */
    private function attachOrigins(array $deprecations, array $entries): array
    {
        $resolver = new DeprecationOriginResolver($this->buildOwnFileIndex());
        $traces = $this->tracesByMessage($entries);
        $logged = $this->loggedOriginsByMessage($entries);

        return array_map(
            function (array $deprecation) use ($resolver, $traces, $logged): array {
                $message = Cast::string($deprecation['message'] ?? '');

                return [
                    ...$deprecation,
                    'origins' => isset($logged[$message])
                        ? [$this->loggedOrigin($logged[$message])]
                        : $resolver->resolve($message, $traces[$message] ?? null),
                ];
            },
            $deprecations,
        );
    }

    /**
     * Extract the backtrace origin the log processor stored and strip the data
     * tail so the displayed message stays clean.
     *
     * @param array<string, mixed> $entry
     *
     * @return array<string, mixed>
     */
    private function normalizeEntry(array $entry): array
    {
        $message = Cast::string($entry['message'] ?? '');
        $origin = DeprecationLogData::origin($message);
        $entry['message'] = DeprecationLogData::withoutData($message);
        if (null !== $origin) {
            $entry['loggedOrigin'] = $origin;
        }

        return $entry;
    }

    /**
     * @param list<array<string, mixed>> $entries
     *
     * @return array<string, string> cleaned message => "file:line"
     */
    private function loggedOriginsByMessage(array $entries): array
    {
        $origins = [];
        foreach ($entries as $entry) {
            $message = Cast::string($entry['message'] ?? '');
            if ('' !== $message && !isset($origins[$message]) && isset($entry['loggedOrigin'])) {
                $origins[$message] = Cast::string($entry['loggedOrigin']);
            }
        }

        return $origins;
    }

    /**
     * @return array{file: string, line: int, snippet: string, symbol: string, via: string, confidence: string}
     */
    private function loggedOrigin(string $origin): array
    {
        $position = strrpos($origin, ':');
        $file = false === $position ? $origin : substr($origin, 0, $position);
        $line = false === $position ? 0 : (int) substr($origin, $position + 1);

        return ['file' => $file, 'line' => $line, 'snippet' => '', 'symbol' => '', 'via' => 'logged', 'confidence' => 'high'];
    }

    /**
     * First backtrace seen per message (most entries carry none, but a
     * configured backtrace yields a high-confidence origin).
     *
     * @param list<array<string, mixed>> $entries
     *
     * @return array<string, string>
     */
    private function tracesByMessage(array $entries): array
    {
        $traces = [];
        foreach ($entries as $entry) {
            $message = Cast::string($entry['message'] ?? '');
            if ('' !== $message && !isset($traces[$message]) && isset($entry['trace'])) {
                $traces[$message] = Cast::string($entry['trace']);
            }
        }

        return $traces;
    }

    /**
     * Index own (non-vendor) extension PHP/Fluid files (path + label only) for the
     * resolver to search. Third-party packages under vendor/ are skipped — the
     * point is to find the caller in code the user actually maintains. File
     * contents are read lazily by the resolver, not held here.
     *
     * @return list<array{path: string, label: string}>
     */
    private function buildOwnFileIndex(): array
    {
        $files = [];
        foreach ($this->packageManager->getActivePackages() as $package) {
            if ('typo3-cms-extension' !== $package->getValueFromComposerManifest('type')) {
                continue;
            }
            if (!OwnPackages::isOwn($package->getPackagePath())) {
                continue;
            }
            $basePath = GeneralUtility::fixWindowsFilePath($package->getPackagePath());
            foreach ($this->readPackageFiles($basePath, $package->getPackageKey()) as $file) {
                $files[] = $file;
            }
        }

        return $files;
    }

    /**
     * @return list<array{path: string, label: string}>
     */
    private function readPackageFiles(string $basePath, string $packageKey): array
    {
        $finder = new Finder();
        $finder->files()->ignoreUnreadableDirs()->in($basePath)
            ->exclude(['vendor', 'node_modules', '.git', '.Build'])
            ->name(['*.php', '*.html'])
            ->size('< 512K')
            ->sortByName();

        $files = [];
        foreach ($finder as $file) {
            $files[] = [
                'path' => GeneralUtility::fixWindowsFilePath($file->getPathname()),
                'label' => $packageKey.'/'.GeneralUtility::fixWindowsFilePath($file->getRelativePathname()),
            ];
        }

        return $files;
    }

    /**
     * @return array<mixed>
     */
    private function writerConfiguration(): array
    {
        $confVars = Cast::array($GLOBALS['TYPO3_CONF_VARS'] ?? []);
        $log = Cast::array($confVars['LOG'] ?? []);
        $typo3 = Cast::array($log['TYPO3'] ?? []);
        $cms = Cast::array($typo3['CMS'] ?? []);
        $deprecations = Cast::array($cms['deprecations'] ?? []);

        return Cast::array($deprecations['writerConfiguration'] ?? []);
    }
}
