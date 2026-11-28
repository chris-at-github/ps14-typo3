<?php

declare(strict_types=1);

$languageFile = 'LLL:EXT:kist_contact/Resources/Private/Language/locallang_tca.xlf:';

return [
    'ctrl' => [
        'title' => $languageFile . 'location',
        'label' => 'zip',
        'label_alt' => 'country',
        'label_alt_force' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'sortby' => 'sorting',
        'delete' => 'deleted',
        'versioningWS' => true,
        'languageField' => 'sys_language_uid',
        'transOrigPointerField' => 'l10n_parent',
        'transOrigDiffSourceField' => 'l10n_diffsource',
        'enablecolumns' => [
            'disabled' => 'hidden',
            'starttime' => 'starttime',
            'endtime' => 'endtime',
        ],
        'security' => [
            'ignorePageTypeRestriction' => true,
        ],
        'searchFields' => 'zip',
        'typeicon_classes' => [
            'default' => 'actions-marker',
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => '
                --div--;core.form.tabs:general,
                    zip, contact, country,
                --div--;core.form.tabs:language,
                    sys_language_uid, l10n_parent,
                --div--;core.form.tabs:access,
                    hidden, starttime, endtime,
            ',
        ],
    ],
    'columns' => [
        'zip' => [
            'exclude' => true,
            'label' => $languageFile . 'location.zip',
            'config' => [
                'type' => 'input',
                'size' => 40,
                'max' => 255,
                'eval' => 'trim',
            ],
        ],
        'contact' => [
            'exclude' => true,
            'label' => $languageFile . 'location.contact',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => '', 'value' => 0],
                ],
                'foreign_table' => 'tt_address',
                'foreign_table_where' => 'AND {#tt_address}.{#sys_language_uid} IN (-1, 0) AND {#tt_address}.{#record_type} = \'contact\' ORDER BY {#tt_address}.{#sorting} ASC',
                'default' => 0,
            ],
        ],
        'country' => [
            'exclude' => true,
            'label' => $languageFile . 'location.country',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => '', 'value' => 0],
                ],
                // Relation for Extbase; the items come from itemsProcFunc (filter)
                'foreign_table' => 'sys_category',
                'itemsProcFunc' => Ps14\Foundation\Service\TcaService::class . '->getCategoriesByIdentifier',
                'itemsProcConfig' => [
                    'identifier' => 'contact-countries',
                    'filter' => true,
                ],
                'default' => 0,
            ],
        ],
        'product_line' => [
            'config' => [
                'type' => 'passthrough',
            ],
        ],
    ],
];
