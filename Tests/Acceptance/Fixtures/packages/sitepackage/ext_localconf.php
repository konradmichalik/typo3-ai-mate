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

defined('TYPO3') || exit;

// Fake third-party setting that mate-smoke expects typo3-config to mask.
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['sitepackage']['deeplApiKey'] = 'smoke-test-not-a-real-key';
