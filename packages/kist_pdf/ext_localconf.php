<?php

declare(strict_types=1);

defined('TYPO3') or die();

// The capture URL of CloudConvert (?pdf=1) carries no cHash: the parameter only switches the PDF styles
$GLOBALS['TYPO3_CONF_VARS']['FE']['cacheHash']['excludedParameters'][] = 'pdf';

// Own log from INFO on: every generation costs credits and is traceable (var/log/typo3_kist_pdf_<hash>.log)
$GLOBALS['TYPO3_CONF_VARS']['LOG']['Kist']['Pdf']['writerConfiguration'] = [
    \Psr\Log\LogLevel::INFO => [
        \TYPO3\CMS\Core\Log\Writer\FileWriter::class => [
            'logFileInfix' => 'kist_pdf',
        ],
    ],
];
