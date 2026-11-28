<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'KIST Contact',
    'description' => 'Contact persons of KIST: world map of the sales partners, search by country and postal code, vCard download and CSV import of the postal code assignments.',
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
            'tt_address' => '10.0.0-10.99.99',
            'ps14_foundation' => '14.0.0-14.99.99',
            'ps14_address' => '14.0.0-14.99.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
