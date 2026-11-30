<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'KIST PDF',
    'description' => 'Page as PDF for KIST: delivers the current page as PDF (CloudConvert), stores every PDF and creates it again only when the content of the page changed.',
    'category' => 'fe',
    'author' => 'Christian Pschorr',
    'author_email' => 'pschorr.christian@gmail.com',
    'author_company' => '',
    'state' => 'beta',
    'version' => '14.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '14.0.0-14.99.99',
            'frontend' => '14.0.0-14.99.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
