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

use Composer\InstalledVersions;
use JsonException;
use KonradMichalik\Typo3AiMate\Command\Support\Clock;
use KonradMichalik\Typo3AiMate\Support\{OwnPackages, RuntimeArtifacts, ToolClusterGate};
use KonradMichalik\Typo3AiMate\Support\ReadableFile;
use ReflectionClass;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\{InputInterface, InputOption};
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Console\CommandRegistry;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Localization\{LanguageService, LanguageServiceFactory};
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Schema\Field\StaticSelectFieldType;
use TYPO3\CMS\Core\Schema\Struct\SelectItem;
use TYPO3\CMS\Core\Schema\{TcaSchema, TcaSchemaFactory};

use function count;
use function is_array;
use function is_int;
use function sort;
use function sprintf;
use function time;

/**
 * InfoCommand.
 *
 * The session entry point: version/context/database facts, active
 * extensions, relevant package versions, profiler CLI availability and a
 * compact content-type inventory, so an assistant does not have to
 * reconstruct any of this from `composer.json` (which fails on constraint
 * ranges like `^13.4 || ^14.3`) or guess at it.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
#[AsCommand(
    name: 'typo3-ai-mate:info:dump',
    description: 'Session entry point: TYPO3/PHP/database facts, extensions, package versions, profiler state and a content-type inventory, as JSON.',
)]
final class InfoCommand extends AbstractJsonCommand
{
    /**
     * Console commands this package's tools rely on being registered; used to
     * detect whether the profiler CLI is available in this instance.
     */
    private const string PROFILER_ACTIVATE_COMMAND = 'profiler:activate';

    private const string PROFILER_STATE_FILE = '/var/log/profiler-activation-state.json';

    /**
     * Packages an assistant needs the installed version of to reason about
     * compatibility. Deliberately curated, not the full dependency tree.
     */
    private const array RELEVANT_PACKAGES = [
        'konradmichalik/typo3-ai-mate',
        'konradmichalik/typo3-request-profiler',
        'symfony/ai-mate',
    ];

    public function __construct(
        private readonly Typo3Version $typo3Version,
        private readonly PackageManager $packageManager,
        private readonly ConnectionPool $connectionPool,
        private readonly CommandRegistry $commandRegistry,
        private readonly TcaSchemaFactory $tcaSchemaFactory,
        private readonly LanguageServiceFactory $languageServiceFactory,
    ) {
        parent::__construct();
    }

    /**
     * @return array{platform: string, version: string}
     */
    public function describeDatabase(): array
    {
        $connection = $this->connectionPool->getConnectionByName(ConnectionPool::DEFAULT_CONNECTION_NAME);
        $platform = $connection->getDatabasePlatform();
        $platformName = preg_replace('/Platform$/', '', (new ReflectionClass($platform))->getShortName()) ?? '';

        return ['platform' => $platformName, 'version' => $connection->getServerVersion()];
    }

    /**
     * @return array{own: list<string>, thirdParty: list<string>}
     */
    public function describeExtensions(): array
    {
        $own = [];
        $thirdParty = [];
        foreach ($this->packageManager->getActivePackages() as $package) {
            if ('typo3-cms-extension' !== $package->getValueFromComposerManifest('type')) {
                continue;
            }
            if (OwnPackages::isOwn($package->getPackagePath())) {
                $own[] = $package->getPackageKey();
            } else {
                $thirdParty[] = $package->getPackageKey();
            }
        }
        sort($own);
        sort($thirdParty);

        return ['own' => $own, 'thirdParty' => $thirdParty];
    }

    /**
     * @return array<string, string>
     */
    public function describePackages(): array
    {
        $packages = [];
        foreach (self::RELEVANT_PACKAGES as $name) {
            // Unreachable in this package's own test run: every curated package is a
            // dependency of it, so none can be absent.
            // @codeCoverageIgnoreStart
            if (!InstalledVersions::isInstalled($name)) {
                continue;
            }
            // @codeCoverageIgnoreEnd
            $version = InstalledVersions::getPrettyVersion($name);
            if (null !== $version) {
                $packages[$name] = $version;
            }
        }

        return $packages;
    }

    /**
     * @return array{cliAvailable: bool, version: string|null, activationWindowOpen: bool, developmentContext: bool}
     */
    public function describeProfiler(): array
    {
        // The false branch is unreachable here: the profiler is a hard dependency
        // of this package, so it is installed wherever this command can run.
        // @codeCoverageIgnoreStart
        $version = InstalledVersions::isInstalled('konradmichalik/typo3-request-profiler')
            ? InstalledVersions::getPrettyVersion('konradmichalik/typo3-request-profiler')
            : null;
        // @codeCoverageIgnoreEnd

        return [
            'cliAvailable' => $this->commandRegistry->has(self::PROFILER_ACTIVATE_COMMAND),
            'version' => $version,
            // Either of these independently enables profiling; a single "active"
            // flag would hide whichever mode isn't the one currently reflected.
            // A per-request header can enable it too and isn't observable here
            // (same caveat as `typo3-profiler-status`).
            'activationWindowOpen' => $this->isProfilerActivationWindowOpen(),
            'developmentContext' => Environment::getContext()->isDevelopment(),
        ];
    }

    /**
     * Whether the profiler/logs tool clusters have anything to report *right
     * now*, and why. All tools stay registered regardless. Calling a profile
     * tool with nothing behind it (latest, triage, an unknown token) comes back
     * as an unsupported result, the list and search tools answer an empty list,
     * and the log tools answer an empty payload. This saves a wasted round trip
     * when a model is deciding whether to bother.
     *
     * @return array{profiler: array{available: bool, reason: string}, logs: array{available: bool, reason: string}, _hint: string}
     */
    public function describeToolClusters(): array
    {
        $artifacts = new RuntimeArtifacts(Environment::getProjectPath());
        $profiler = ToolClusterGate::profiler($artifacts->hasProfiles(), $this->isProfilerActivationWindowOpen());
        $logs = ToolClusterGate::logs($artifacts->hasLogEntries());

        return [
            'profiler' => ['available' => $profiler['registered'], 'reason' => $profiler['reason']],
            'logs' => ['available' => $logs['registered'], 'reason' => $logs['reason']],
            '_hint' => 'Evaluated now, from the current filesystem state; state changed since is picked up on the next call.',
        ];
    }

    /**
     * @return array{value: int|string|null, label: string, group: string|null}
     */
    public function describeSelectItem(SelectItem $item, LanguageService $languageService): array
    {
        return [
            'value' => $item->getValue(),
            'label' => $languageService->sL($item->getLabel()),
            'group' => $item->getGroup(),
        ];
    }

    /**
     * @return list<array{value: int|string|null, label: string, group: string|null}>
     */
    public function describeSelectField(TcaSchema $schema, string $fieldName, LanguageService $languageService): array
    {
        if (!$schema->hasField($fieldName)) {
            return [];
        }
        $field = $schema->getField($fieldName);
        if (!$field instanceof StaticSelectFieldType) {
            return [];
        }

        $items = [];
        foreach ($field->getItems() as $item) {
            if ($item->isDivider()) {
                continue;
            }
            $items[] = $this->describeSelectItem($item, $languageService);
        }

        return $items;
    }

    /**
     * The full catalogue, only produced when asked for: it is two thirds of this
     * command's output, it overlaps with `recordTypes` from typo3-tca, and the
     * session entry point is called for the version and context facts.
     *
     * @return array{cTypes: list<array<string, mixed>>, listTypes?: list<array<string, mixed>>}
     */
    public function describeContentTypes(LanguageService $languageService): array
    {
        if (!$this->tcaSchemaFactory->has('tt_content')) {
            return ['cTypes' => []];
        }
        $schema = $this->tcaSchemaFactory->get('tt_content');

        $contentTypes = ['cTypes' => $this->describeSelectField($schema, 'CType', $languageService)];
        // list_type plugins are gone in v14; only report the section when the
        // column still exists rather than branching on the major version.
        if ($schema->hasField('list_type')) {
            $contentTypes['listTypes'] = $this->describeSelectField($schema, 'list_type', $languageService);
        }

        return $contentTypes;
    }

    /**
     * How many content types there are, and where to read them. A count is the
     * part of the catalogue that the entry point actually needs to state.
     *
     * @return array{cTypeCount: int, _hint: string}
     */
    public function countContentTypes(LanguageService $languageService): array
    {
        $count = count($this->describeContentTypes($languageService)['cTypes']);

        return [
            'cTypeCount' => $count,
            '_hint' => sprintf('%d content types are registered. Pass contentTypes=true for the catalogue with labels, or read recordTypes from typo3-tca tt_content.', $count),
        ];
    }

    protected function configure(): void
    {
        $this->addOption('content-types', null, InputOption::VALUE_NONE, 'Include the full CType/list_type catalogue instead of only its size');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $languageService = $this->languageServiceFactory->create('en');

        return $this->emit($output, [
            'typo3' => [
                'version' => $this->typo3Version->getVersion(),
                'majorVersion' => $this->typo3Version->getMajorVersion(),
            ],
            'php' => \PHP_VERSION,
            'context' => (string) Environment::getContext(),
            'database' => $this->describeDatabase(),
            'extensions' => $this->describeExtensions(),
            'packages' => $this->describePackages(),
            'profiler' => $this->describeProfiler(),
            'toolClusters' => $this->describeToolClusters(),
            'contentTypes' => true === $input->getOption('content-types')
                ? $this->describeContentTypes($languageService)
                : $this->countContentTypes($languageService),
        ]);
    }

    /**
     * The time-boxed activation window only; describeProfiler() reports the
     * Development context separately. A per-request header can enable
     * profiling too and is not reflected here (same caveat as
     * `typo3-profiler-status`).
     */
    private function isProfilerActivationWindowOpen(): bool
    {
        $contents = ReadableFile::contents(Environment::getProjectPath().self::PROFILER_STATE_FILE);
        if (null === $contents) {
            return false;
        }

        try {
            $data = json_decode($contents, true, 512, \JSON_THROW_ON_ERROR);
            // @codeCoverageIgnoreStart
        } catch (JsonException) {
            // Defensive: the caller only reaches here for a file it has already
            // read as the profiler's own state artifact.
            return false;
        }
        // @codeCoverageIgnoreEnd

        $expiresAt = is_array($data) && is_int($data['expiresAt'] ?? null) ? $data['expiresAt'] : null;

        return null !== $expiresAt && $expiresAt > Clock::now();
    }
}
