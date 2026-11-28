<?php

declare(strict_types=1);

use Ps14\Foundation\Service\TcaService;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

(static function (): void {
    $languageFile = 'LLL:EXT:kist_contact/Resources/Private/Language/locallang_tca.xlf:';
    $ttAddressLanguageFile = 'LLL:EXT:tt_address/Resources/Private/Language/locallang_db.xlf:';

    // Type field: 0 = address (standard form incl. ps14_address), contact = contact person
    $GLOBALS['TCA']['tt_address']['ctrl']['type'] = 'record_type';

    ExtensionManagementUtility::addTCAcolumns('tt_address', [
        'record_type' => [
            'exclude' => true,
            'label' => $languageFile . 'tt_address.record-type',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => $languageFile . 'tt_address.record-type.address', 'value' => '0'],
                    ['label' => $languageFile . 'tt_address.record-type.contact', 'value' => 'contact'],
                ],
                'default' => '0',
            ],
        ],
        'tx_kistcontact_locations' => [
            'exclude' => true,
            'label' => $languageFile . 'tt_address.locations',
            'config' => [
                'type' => 'inline',
                'foreign_table' => 'tx_kistcontact_domain_model_location',
                'foreign_field' => 'contact',
                'appearance' => [
                    'collapseAll' => true,
                    'expandSingle' => true,
                ],
            ],
        ],
        'tx_kistcontact_continent' => [
            'exclude' => true,
            'label' => $languageFile . 'tt_address.continent',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => '', 'value' => 0],
                ],
                // Relation for Extbase; the items come from itemsProcFunc (filter)
                'foreign_table' => 'sys_category',
                'itemsProcFunc' => TcaService::class . '->getCategoriesByIdentifier',
                'itemsProcConfig' => [
                    'identifier' => 'contact-continents',
                    'filter' => true,
                ],
                'default' => 0,
            ],
        ],
        'tx_kistcontact_country' => [
            'exclude' => true,
            'label' => $languageFile . 'tt_address.country',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => '', 'value' => 0],
                ],
                // Relation for Extbase; the items come from itemsProcFunc (filter)
                'foreign_table' => 'sys_category',
                'itemsProcFunc' => TcaService::class . '->getCategoriesByIdentifier',
                'itemsProcConfig' => [
                    'identifier' => 'contact-countries',
                    'filter' => true,
                ],
                'default' => 0,
            ],
        ],
    ]);

    // Address form: type selector in front of the existing fields
    $GLOBALS['TCA']['tt_address']['types']['0']['showitem'] = 'record_type, '
        . ltrim((string)$GLOBALS['TCA']['tt_address']['types']['0']['showitem']);

    // Contact person form (as in v12; the postal code areas are imported, not edited in the form)
    $GLOBALS['TCA']['tt_address']['palettes']['kistContactName'] = [
        'showitem' => 'gender, --linebreak--, name, --linebreak--, first_name, last_name, --linebreak--, company',
    ];
    $GLOBALS['TCA']['tt_address']['palettes']['kistContactContact'] = [
        'showitem' => 'phone, email, --linebreak--, www',
    ];
    $GLOBALS['TCA']['tt_address']['palettes']['kistContactRelation'] = [
        'showitem' => 'tx_kistcontact_continent, --linebreak--, tx_kistcontact_country',
    ];

    $GLOBALS['TCA']['tt_address']['types']['contact'] = [
        'showitem' => '
            --div--;core.form.tabs:general,
                record_type,
                --palette--;' . $ttAddressLanguageFile . 'tt_address_palette.name;kistContactName,
                --palette--;' . $ttAddressLanguageFile . 'tt_address_palette.contact;kistContactContact,
                --palette--;' . $languageFile . 'tt_address.palette.relation;kistContactRelation,
                description,
            --div--;core.form.tabs:language,
                sys_language_uid, l10n_parent,
            --div--;core.form.tabs:access,
                --palette--;;paletteHidden,
                --palette--;;paletteAccess,
        ',
        'columnsOverrides' => [
            'name' => [
                'label' => $languageFile . 'tt_address.name-internal',
                'config' => [
                    'readOnly' => false,
                ],
            ],
            'www' => [
                'config' => [
                    'size' => 55,
                ],
            ],
            'description' => [
                'config' => [
                    'enableRichtext' => true,
                    'richtextConfiguration' => 'ps14Default',
                ],
            ],
        ],
    ];
})();
