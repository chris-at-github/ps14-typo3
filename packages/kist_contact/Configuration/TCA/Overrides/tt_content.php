<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

(static function (): void {
    $languageFile = 'LLL:EXT:kist_contact/Resources/Private/Language/locallang_tca.xlf:';

    // CType kistcontact_frontend: world map and contact persons per continent and country
    ExtensionUtility::registerPlugin(
        'KistContact',
        'Frontend',
        $languageFile . 'plugin.frontend',
        'content-map',
        'plugins',
        $languageFile . 'plugin.frontend.description',
    );

    // CType kistcontact_search: search by country and postal code (introduction text in bodytext)
    $searchCType = ExtensionUtility::registerPlugin(
        'KistContact',
        'Search',
        $languageFile . 'plugin.search',
        'content-elements-searchform',
        'plugins',
        $languageFile . 'plugin.search.description',
    );

    ExtensionManagementUtility::addToAllTCAtypes('tt_content', 'bodytext', $searchCType, 'after:palette:headers');
    $GLOBALS['TCA']['tt_content']['types'][$searchCType]['columnsOverrides']['bodytext']['config']['enableRichtext'] = true;
})();
