<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'KIST Product',
    'description' => 'Product catalog of KIST: products with key facts, technical features, system installation and air consumption chart, product list with category filter, detail view and teaser.',
    'category' => 'plugin',
    'author' => 'Christian Pschorr',
    'author_email' => 'pschorr.christian@gmail.com',
    'author_company' => '',
    'state' => 'beta',
    'version' => '14.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '14.0.0-14.99.99',
            'extbase' => '14.0.0-14.99.99',
            'ps14_foundation' => '14.0.0-14.99.99',
        ],
        'conflicts' => [],
        'suggests' => [
            'ke_search' => '7.5.0-7.99.99',
        ],
    ],
];
