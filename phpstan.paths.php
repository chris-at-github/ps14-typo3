<?php

declare(strict_types=1);

// Analyse only packages checked out under packages/ — shared packages
// installed from GitHub into vendor/ are linted in their own repository.
$candidates = [
    'packages/ps14_foundation/Classes',
    'packages/ps14_foundation/Configuration',
    'packages/ps14_foundation/ext_localconf.php',
    'packages/ps14_foundation/ext_tables.php',
    'packages/ps14_address/Classes',
    'packages/ps14_address/Configuration',
    'packages/ps14_component/Classes',
    'packages/ps14_container/Configuration',
    'packages/ps14_crawler/Classes',
    'packages/ps14_crawler/Configuration',
    'packages/ps14_crawler/ext_localconf.php',
    'packages/ps14_downloads/Configuration',
    'packages/ps14_menu/Classes',
    'packages/ps14_menu/Configuration',
    'packages/ps14_migration/Classes',
    'packages/ps14_modules/Configuration',
    'packages/ps14_site/Classes',
    'packages/ps14_site/Configuration',
    'packages/ps14_site/ext_localconf.php',
    'packages/ps14_textmedia/Configuration',
    'packages/kist_contact/Classes',
    'packages/kist_contact/Configuration',
    'packages/kist_contact/ext_localconf.php',
    'packages/kist_news/Classes',
    'packages/kist_news/Configuration',
    'packages/kist_news/ext_localconf.php',
    'packages/kist_pdf/Classes',
    'packages/kist_pdf/Configuration',
    'packages/kist_pdf/ext_localconf.php',
    'packages/kist_product/Classes',
    'packages/kist_product/Configuration',
    'packages/kist_product/ext_localconf.php',
];

return [
    'parameters' => [
        'paths' => array_values(array_filter(
            array_map(static fn(string $path): string => __DIR__ . '/' . $path, $candidates),
            file_exists(...),
        )),
    ],
];
