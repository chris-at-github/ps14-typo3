<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'KIST News',
    'description' => 'News of KIST: event type with date, time and location, card layouts, robots of the detail page and breadcrumb.',
    'category' => 'plugin',
    'author' => 'Christian Pschorr',
    'author_email' => 'pschorr.christian@gmail.com',
    'author_company' => '',
    'state' => 'beta',
    'version' => '14.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '14.0.0-14.99.99',
            'news' => '14.1.0-14.99.99',
            'ps14_foundation' => '14.0.0-14.99.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
