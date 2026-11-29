<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

(static function (): void {
    $languageFile = 'LLL:EXT:kist_product/Resources/Private/Language/locallang_tca.xlf:';

    // Detail page of the products whose main category is this category (links, sitemap)
    ExtensionManagementUtility::addTCAcolumns('sys_category', [
        'tx_kistproduct_page' => [
            'exclude' => true,
            'label' => $languageFile . 'sys_category.page',
            'config' => [
                'type' => 'group',
                'allowed' => 'pages',
                'foreign_table' => 'pages',
                'maxitems' => 1,
                'size' => 1,
                'default' => 0,
            ],
        ],
    ]);

    ExtensionManagementUtility::addToAllTCAtypes('sys_category', 'tx_kistproduct_page', '', 'after:tx_foundation_link');
})();
