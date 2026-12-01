<?php

declare(strict_types=1);

$EM_CONF['ordering_fixture'] = [
    'title' => 'Ordering Fixture',
    'description' => 'Fixture extension with dangling before/after references, used by the ordering lint functional test.',
    'category' => 'misc',
    'state' => 'stable',
    'version' => '1.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '13.4.0-14.99.99',
        ],
    ],
];
