<?php

declare(strict_types=1);

$languageFile = 'LLL:EXT:kist_product/Resources/Private/Language/locallang_tca.xlf:';

return [
    'ctrl' => [
        'title' => $languageFile . 'dataset',
        'label' => 'title',
        'hideTable' => true,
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
            'default' => 'content-widget-chart',
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => '
                --div--;core.form.tabs:general,
                    title, color,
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
            'label' => $languageFile . 'dataset.title',
            'config' => [
                'type' => 'input',
                'size' => 40,
                'eval' => 'trim',
                'required' => true,
            ],
        ],
        // Colors of the line chart (v12: TCEFORM addItems of the extension "chart")
        'color' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'dataset.color',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => $languageFile . 'dataset.color.red', 'value' => 'cc033d'],
                    ['label' => $languageFile . 'dataset.color.gray', 'value' => '737373'],
                    ['label' => $languageFile . 'dataset.color.blue', 'value' => '003865'],
                ],
                'required' => true,
                'default' => 'cc033d',
            ],
        ],
        'chart' => [
            'config' => [
                'type' => 'passthrough',
            ],
        ],
    ],
];
