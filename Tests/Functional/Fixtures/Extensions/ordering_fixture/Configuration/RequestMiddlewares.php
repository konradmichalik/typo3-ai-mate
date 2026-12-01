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
    'frontend' => [
        'ordering-fixture/known' => [
            'target' => ArrayObject::class,
        ],
        'ordering-fixture/dangling' => [
            'target' => ArrayObject::class,
            'after' => ['ordering-fixture/gone-after'],
            'before' => ['ordering-fixture/known', 'ordering-fixture/gone-before'],
        ],
        'ordering-fixture/string' => [
            'target' => ArrayObject::class,
            'after' => 'ordering-fixture/known',
        ],
    ],
];
