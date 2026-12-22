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

use Rector\Config\RectorConfig;
use Rector\PostRector\Rector\NameImportingPostRector;
use Rector\TypeDeclaration\Rector\ClassMethod\AddVoidReturnTypeWhereNoReturnRector;
use Rector\ValueObject\PhpVersion;
use Ssch\TYPO3Rector\CodeQuality\General\ExtEmConfRector;
use Ssch\TYPO3Rector\Configuration\Typo3Option;
use Ssch\TYPO3Rector\Notifications\Christmas2026;
use Ssch\TYPO3Rector\Set\{Typo3LevelSetList, Typo3SetList};
use Ssch\TYPO3Rector\TYPO311\v0\DateTimeAspectInsteadOfGlobalsExecTimeRector;

$rootPath = dirname(__DIR__, 2);

return RectorConfig::configure()
    ->withPaths([
        $rootPath.'/Classes',
        $rootPath.'/Configuration',
        $rootPath.'/ext_emconf.php',
        $rootPath.'/Tests/Unit',
    ])
    ->withPhpVersion(PhpVersion::PHP_82)
    ->withSets([
        Typo3SetList::CODE_QUALITY,
        Typo3SetList::GENERAL,
        Typo3LevelSetList::UP_TO_TYPO3_13,
    ])
    ->withPhpSets(php82: true)
    ->withPHPStanConfigs([
        Typo3Option::PHPSTAN_FOR_RECTOR_PATH,
    ])
    ->withRules([
        AddVoidReturnTypeWhereNoReturnRector::class,
    ])
    ->withConfiguredRule(ExtEmConfRector::class, [
        ExtEmConfRector::PHP_VERSION_CONSTRAINT => '8.2.0-8.6.99',
        ExtEmConfRector::TYPO3_VERSION_CONSTRAINT => '13.4.0-14.4.99',
        ExtEmConfRector::ADDITIONAL_VALUES_TO_BE_REMOVED => [],
    ])
    ->withSkip([
        __DIR__.'/**/Configuration/ExtensionBuilder/*',
        // Configuration/Mate.php targets the Symfony DI container of the Mate
        // process, not TYPO3 — keep it out of the TYPO3-oriented rector run.
        $rootPath.'/Configuration/Mate.php',
        // Prints a donation banner and calls exit(1), which fails CI.
        Christmas2026::class,
        // The unbooted TypoScript resolver reads the global on TYPO3 13, and there is no
        // Context to take the timestamp from in this unit test.
        DateTimeAspectInsteadOfGlobalsExecTimeRector::class => [
            $rootPath.'/Tests/Unit/Command/PageCommandTest.php',
        ],
        NameImportingPostRector::class => [
            'ext_localconf.php',
            'ext_tables.php',
            'ClassAliasMap.php',
        ],
    ])
    ->withTypeCoverageLevel(0)
    ->withDeadCodeLevel(0)
    ->withCodeQualityLevel(0)
;
