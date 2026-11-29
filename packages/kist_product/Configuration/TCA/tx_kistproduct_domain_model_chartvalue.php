<?php

declare(strict_types=1);

$languageFile = 'LLL:EXT:kist_product/Resources/Private/Language/locallang_tca.xlf:';

return [
    'ctrl' => [
        'title' => $languageFile . 'chartvalue',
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
                    pi_flexform,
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
            'label' => $languageFile . 'chartvalue.title',
            'config' => [
                'type' => 'input',
                'size' => 30,
                'eval' => 'trim',
            ],
        ],
        // One field per dataset of the chart of the product: the data structure is built per chart
        // (ChartValueFlexFormListener), the x axis is the fallback without chart
        'pi_flexform' => [
            'exclude' => true,
            'label' => $languageFile . 'chartvalue.values',
            'config' => [
                'type' => 'flex',
                'ds' => '<T3DataStructure><sheets><options><ROOT><type>array</type><el><valueAxisX><label>'
                    . $languageFile . 'chartvalue.title</label><config><type>input</type></config></valueAxisX></el></ROOT></options></sheets></T3DataStructure>',
            ],
        ],
        'product' => [
            'config' => [
                'type' => 'passthrough',
            ],
        ],
    ],
];
