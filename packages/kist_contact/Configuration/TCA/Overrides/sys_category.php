<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

(static function (): void {
    $languageFile = 'LLL:EXT:kist_contact/Resources/Private/Language/locallang_tca.xlf:';

    ExtensionManagementUtility::addTCAcolumns('sys_category', [
        'tx_kistcontact_zip_regex' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'sys_category.zip-regex',
            'description' => $languageFile . 'sys_category.zip-regex.description',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'max' => 255,
                'eval' => 'trim',
            ],
        ],
        'tx_kistcontact_country_description' => [
            'exclude' => true,
            'label' => $languageFile . 'sys_category.country-description',
            'config' => [
                'type' => 'text',
                'enableRichtext' => true,
                'richtextConfiguration' => 'ps14Minimal',
            ],
        ],
    ]);

    ExtensionManagementUtility::addToAllTCAtypes('sys_category', '--linebreak--, tx_kistcontact_zip_regex', '', 'after:title');
    ExtensionManagementUtility::addToAllTCAtypes('sys_category', '--linebreak--, tx_kistcontact_country_description', '', 'after:parent');
})();
