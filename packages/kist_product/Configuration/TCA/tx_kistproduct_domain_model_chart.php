<?php

declare(strict_types=1);

$languageFile = 'LLL:EXT:kist_product/Resources/Private/Language/locallang_tca.xlf:';

$dataType = static fn(string $label): array => [
    'exclude' => true,
    'l10n_mode' => 'exclude',
    'label' => $label,
    'config' => [
        'type' => 'select',
        'renderType' => 'selectSingle',
        'items' => [
            ['label' => $languageFile . 'chart.data-type.int', 'value' => 'int'],
            ['label' => $languageFile . 'chart.data-type.float', 'value' => 'float'],
        ],
        'required' => true,
        'default' => 'int',
    ],
];

$input = static fn(string $label, bool $required = false): array => [
    'exclude' => true,
    'label' => $label,
    'config' => [
        'type' => 'input',
        'size' => 40,
        'eval' => 'trim',
        'required' => $required,
    ],
];

return [
    'ctrl' => [
        'title' => $languageFile . 'chart',
        'label' => 'title',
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
    'palettes' => [
        'axis_x' => [
            'label' => $languageFile . 'chart.palette.axis-x',
            'showitem' => 'label_axis_x, unit_axis_x, data_type_axis_x',
        ],
        'axis_y' => [
            'label' => $languageFile . 'chart.palette.axis-y',
            'showitem' => 'label_axis_y, unit_axis_y, data_type_axis_y',
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => '
                --div--;core.form.tabs:general,
                    title, alternative_title, description, --palette--;;axis_x, --palette--;;axis_y, dataset_title, datasets,
                --div--;core.form.tabs:language,
                    sys_language_uid, l10n_parent,
                --div--;core.form.tabs:access,
                    hidden, starttime, endtime,
            ',
        ],
    ],
    'columns' => [
        'title' => $input($languageFile . 'chart.title', true),
        'alternative_title' => $input($languageFile . 'chart.alternative-title'),
        'description' => [
            'exclude' => true,
            'label' => $languageFile . 'chart.description',
            'config' => [
                'type' => 'text',
                'enableRichtext' => true,
                'richtextConfiguration' => 'ps14Minimal',
                'cols' => 40,
                'rows' => 15,
                'eval' => 'trim',
            ],
        ],
        'label_axis_x' => $input($languageFile . 'chart.label-axis-x'),
        'unit_axis_x' => $input($languageFile . 'chart.unit-axis-x'),
        'data_type_axis_x' => $dataType($languageFile . 'chart.data-type-axis-x'),
        'label_axis_y' => $input($languageFile . 'chart.label-axis-y'),
        'unit_axis_y' => $input($languageFile . 'chart.unit-axis-y'),
        'data_type_axis_y' => $dataType($languageFile . 'chart.data-type-axis-y'),
        'dataset_title' => $input($languageFile . 'chart.dataset-title'),
        'datasets' => [
            'exclude' => true,
            'label' => $languageFile . 'chart.datasets',
            'config' => [
                'type' => 'inline',
                'foreign_table' => 'tx_kistproduct_domain_model_dataset',
                'foreign_field' => 'chart',
                'foreign_sortby' => 'sorting',
                'maxitems' => 9999,
                'appearance' => [
                    'collapseAll' => true,
                    'levelLinksPosition' => 'top',
                    'useSortable' => true,
                    'showSynchronizationLink' => true,
                    'showPossibleLocalizationRecords' => true,
                    'showAllLocalizationLink' => true,
                ],
            ],
        ],
    ],
];
