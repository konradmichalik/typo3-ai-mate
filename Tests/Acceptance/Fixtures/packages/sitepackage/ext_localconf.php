<?php

declare(strict_types=1);

defined('TYPO3') || die();

// Fake third-party setting that mate-smoke expects typo3-config to mask.
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['sitepackage']['deeplApiKey'] = 'smoke-test-not-a-real-key';
