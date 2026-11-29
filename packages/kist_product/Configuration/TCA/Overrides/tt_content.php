<?php

declare(strict_types=1);

use Ps14\Foundation\Service\TcaService;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

(static function (): void {
    $languageFile = 'LLL:EXT:kist_product/Resources/Private/Language/locallang_tca.xlf:';

    // CType kistproduct_frontend: product list with category filter and detail view
    ExtensionUtility::registerPlugin(
        'KistProduct',
        'Frontend',
        $languageFile . 'plugin.frontend',
        'content-store',
        'plugins',
        $languageFile . 'plugin.frontend.description',
        'FILE:EXT:kist_product/Configuration/FlexForms/Frontend.xml',
    );

    // CType kistproduct_teaser: teasers of selected products
    ExtensionUtility::registerPlugin(
        'KistProduct',
        'Teaser',
        $languageFile . 'plugin.teaser',
        'content-text-teaser',
        'plugins',
        $languageFile . 'plugin.teaser.description',
        'FILE:EXT:kist_product/Configuration/FlexForms/Teaser.xml',
    );

    // CType kistproduct_keyfacts: key facts entered at the content element
    ExtensionManagementUtility::addTCAcolumns('tt_content', [
        'tx_kistproduct_keyfacts' => [
            'exclude' => true,
            'label' => $languageFile . 'tt_content.keyfacts',
            'config' => [
                'type' => 'inline',
                'foreign_table' => 'tx_kistproduct_domain_model_keyfact',
                'foreign_field' => 'content',
                'foreign_sortby' => 'sorting',
                'foreign_label' => 'title',
                'maxitems' => 999,
                'appearance' => [
                    'collapseAll' => true,
                    'expandSingle' => true,
                    'useSortable' => true,
                    'showAllLocalizationLink' => true,
                    'showSynchronizationLink' => true,
                    'showPossibleLocalizationRecords' => true,
                    'newRecordLinkAddTitle' => true,
                ],
            ],
        ],
    ]);

    ExtensionManagementUtility::addRecordType(
        [
            'label' => $languageFile . 'keyfacts.title',
            'description' => $languageFile . 'keyfacts.description',
            'value' => 'kistproduct_keyfacts',
            'icon' => 'content-bullets',
            'group' => 'default',
        ],
        TcaService::getShowitem(
            ['general', 'appearance', 'language', 'access', 'categories', 'notes', 'extended'],
            ['general' => '--palette--;;general, --palette--;;headers, --palette--;;foundation_identifier, tx_kistproduct_keyfacts,']
        ),
    );
})();
