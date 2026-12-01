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

use Composer\Autoload;
use ShipMonk\ComposerDependencyAnalyser;

$rootPath = dirname(__DIR__, 2);

/** @var Autoload\ClassLoader $loader */
$loader = require $rootPath.'/vendor/autoload.php';
$loader->register();

$configuration = new ComposerDependencyAnalyser\Config\Configuration();
$configuration
    ->addPathToScan($rootPath.'/Configuration', false)
    ->addPathsToExclude([
        $rootPath.'/Tests/CGL',
        // Test fixtures deliberately reference core classes removed in old TYPO3
        // versions so the extension scanner has something to flag — not real code.
        $rootPath.'/Tests/Functional/Fixtures',
    ])
    // helgesverre/toon is used at runtime by ai-mate's ResponseEncoder to encode tool
    // responses as TOON, but this package never references its symbols directly — so the
    // analyser cannot detect the link. It is required on purpose.
    ->ignoreErrorsOnPackage('helgesverre/toon', [ComposerDependencyAnalyser\Config\ErrorType::UNUSED_DEPENDENCY])
    // EXT:redirects is optional: typo3-route only reports redirects when it is
    // installed, and its service is injected as an optional reference.
    ->ignoreErrorsOnPackage('typo3/cms-redirects', [ComposerDependencyAnalyser\Config\ErrorType::DEV_DEPENDENCY_IN_PROD])
    // EXT:scheduler is optional: SchedulerCommand gets its repository injected as
    // null when the extension is not installed, so it is suggested, not required.
    ->ignoreErrorsOnPackage('typo3/cms-scheduler', [ComposerDependencyAnalyser\Config\ErrorType::DEV_DEPENDENCY_IN_PROD])
    // libxml is guaranteed by typo3/cms-core, which requires ext-libxml itself.
    ->ignoreErrorsOnExtension('ext-libxml', [ComposerDependencyAnalyser\Config\ErrorType::SHADOW_DEPENDENCY])
    // posix stays undeclared on purpose: its call site skips the test when the
    // extension is missing, so requiring it would turn an optional check into a
    // hard dependency of the test suite.
    ->ignoreErrorsOnExtensionAndPath(
        'ext-posix',
        $rootPath.'/Tests/Functional/Command/ExtensionScannerCommandTest.php',
        [ComposerDependencyAnalyser\Config\ErrorType::SHADOW_DEPENDENCY],
    )
;

return $configuration;
