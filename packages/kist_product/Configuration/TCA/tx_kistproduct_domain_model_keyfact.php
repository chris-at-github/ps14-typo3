<?php

declare(strict_types=1);

$languageFile = 'LLL:EXT:kist_product/Resources/Private/Language/locallang_tca.xlf:';

return [
    'ctrl' => [
        'title' => $languageFile . 'keyfact',
        'label' => 'title',
        'label_alt' => 'description',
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
        'typeicon_classes' => [
            'default' => 'content-bullets',
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => '
                --div--;core.form.tabs:general,
                    title, description,
                --div--;core.form.tabs:language,
                    sys_language_uid, l10n_parent,
                --div--;core.form.tabs:access,
                    hidden, starttime, endtime,
            ',
        ],
    ],
    'columns' => [
        'title' => [
            'exclude' => true,
            'label' => $languageFile . 'keyfact.title',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'eval' => 'trim',
            ],
        ],
        'description' => [
            'exclude' => true,
            'label' => $languageFile . 'keyfact.description',
            'config' => [
                'type' => 'text',
                'enableRichtext' => true,
                'richtextConfiguration' => 'ps14Minimal',
                'cols' => 40,
                'rows' => 15,
                'eval' => 'trim',
            ],
        ],
        // Parent content element "kistproduct_keyfacts" (0 = key fact of the storage folder, selected at products)
        'content' => [
            'config' => [
                'type' => 'passthrough',
            ],
        ],
        // Key of the import (entity_product_import, not migrated yet)
        'token' => [
            'config' => [
                'type' => 'passthrough',
            ],
        ],
    ],
];
