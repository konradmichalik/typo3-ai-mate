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

return [
    'directories' => [
        '.build',
        '.ddev',
        '.git',
        '.github',
        'build',
        'node_modules',
        'public',
        'tests',
        'var',
        'vendor',
    ],
    'files' => [
        'DS_Store',
        'AGENTS.md',
        'CLAUDE.md',
        'CODE_OF_CONDUCT.md',
        'CODEOWNERS',
        'composer.lock',
        'CONTRIBUTING.md',
        '.editorconfig',
        'editorconfig',
        '.env',
        'gitattributes',
        'gitignore',
        'gitleaks.toml',
        'packaging_exclude.php',
        'php-cs-fixer.php',
        '.php-cs-fixer.cache',
        '.php-cs-fixer.php',
        'phpstan-baseline.neon',
        'phpstan.neon',
        'phpunit.functional.xml',
        'phpunit.xml',
        'rector.php',
        'renovate.json',
        // tailor matches a case-insensitive basename suffix, a plain 'SECURITY.md' would also drop docs/background/security.md.
        '(?-i)^SECURITY\.md',
        'version-bumper.yaml',
    ],
];
