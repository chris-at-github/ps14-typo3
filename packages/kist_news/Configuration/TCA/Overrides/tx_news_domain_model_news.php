<?php

declare(strict_types=1);

use Ps14\Foundation\Service\TcaService;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

(static function (): void {
    $table = 'tx_news_domain_model_news';
    $languageFile = 'LLL:EXT:kist_news/Resources/Private/Language/locallang_tca.xlf:';

    ExtensionManagementUtility::addTCAcolumns($table, [
        'tx_kistnews_no_detail' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'news.no-detail',
            'description' => $languageFile . 'news.no-detail.description',
            'config' => [
                'type' => 'check',
                'renderType' => 'checkboxToggle',
                'default' => 0,
            ],
        ],
        'tx_kistnews_location' => [
            'exclude' => true,
            'label' => $languageFile . 'news.location',
            'config' => [
                'type' => 'text',
                'cols' => 30,
                'rows' => 2,
                'eval' => 'trim',
            ],
        ],
        'tx_kistnews_event_startdate' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'news.event-startdate',
            'config' => [
                'type' => 'datetime',
                'format' => 'date',
                'dbType' => 'date',
                'nullable' => true,
            ],
        ],
        'tx_kistnews_event_enddate' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'news.event-enddate',
            'config' => [
                'type' => 'datetime',
                'format' => 'date',
                'dbType' => 'date',
                'nullable' => true,
            ],
        ],
        'tx_kistnews_event_starttime' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'news.event-starttime',
            'config' => [
                'type' => 'datetime',
                'format' => 'time',
                'dbType' => 'time',
                'nullable' => true,
            ],
        ],
        'tx_kistnews_event_endtime' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'news.event-endtime',
            'config' => [
                'type' => 'datetime',
                'format' => 'time',
                'dbType' => 'time',
                'nullable' => true,
            ],
        ],
        'tx_kistnews_layout' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'news.layout',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => $languageFile . 'news.layout.0', 'value' => '0'],
                    ['label' => $languageFile . 'news.layout.1', 'value' => '1'],
                    ['label' => $languageFile . 'news.layout.2', 'value' => '2'],
                    ['label' => $languageFile . 'news.layout.3', 'value' => '3'],
                    ['label' => $languageFile . 'news.layout.4', 'value' => '4'],
                ],
                'default' => '0',
            ],
        ],
    ]);

    $GLOBALS['TCA'][$table]['palettes']['kistNewsEventDate'] = [
        'label' => $languageFile . 'news.palette.event-date',
        'showitem' => 'tx_kistnews_event_startdate, tx_kistnews_event_starttime, --linebreak--, tx_kistnews_event_enddate, tx_kistnews_event_endtime',
    ];
    $GLOBALS['TCA'][$table]['palettes']['kistNewsLocation'] = [
        'label' => $languageFile . 'news.palette.location',
        'showitem' => 'tx_kistnews_location',
    ];
    $GLOBALS['TCA'][$table]['palettes']['kistNewsAppearance'] = [
        'label' => $languageFile . 'news.palette.appearance',
        'showitem' => 'tx_kistnews_layout',
    ];

    ExtensionManagementUtility::addToAllTCAtypes($table, 'tx_kistnews_layout', '0,1,2', 'after:bodytext');
    ExtensionManagementUtility::addToAllTCAtypes($table, 'tx_kistnews_no_detail', '0,1,2', 'after:hidden');

    // Description with the RTE configuration of the project, one image with crop variants of the cards
    $GLOBALS['TCA'][$table]['columns']['description']['config']['richtextConfiguration'] = 'ps14Default';
    $GLOBALS['TCA'][$table]['columns']['fal_media']['config']['maxitems'] = 1;
    $GLOBALS['TCA'][$table]['columns']['fal_media']['config']['overrideChildTca']['columns']['showinpreview']['config']['default'] = 1;
    $GLOBALS['TCA'][$table]['columns']['fal_media']['config']['overrideChildTca']['columns']['crop']['config']['cropVariants'] = TcaService::getCropVariants([
        'thumbnail' => [
            'allowedAspectRatios' => ['16_9', 'NaN'],
            'selectedRatio' => 'NaN',
        ],
    ]);
    $GLOBALS['TCA'][$table]['types']['0']['columnsOverrides']['fal_media']['config']['overrideChildTca']['columns']['crop']['config']['cropVariants'] = TcaService::getCropVariants([
        'default' => [
            'allowedAspectRatios' => ['4_3', '16_9', 'NaN'],
            'selectedRatio' => '4_3',
        ],
        'thumbnail' => [
            'allowedAspectRatios' => ['16_9', 'NaN'],
            'selectedRatio' => '16_9',
        ],
    ]);

    // News type "Event" (3): date, time, location and a link instead of a detail page
    $GLOBALS['TCA'][$table]['columns']['type']['config']['items'][] = [
        'label' => $languageFile . 'news.type.event',
        'value' => '3',
        'icon' => 'actions-calendar',
    ];
    $GLOBALS['TCA'][$table]['ctrl']['typeicon_classes']['3'] = 'actions-calendar';

    $GLOBALS['TCA'][$table]['types']['3'] = [
        'showitem' => '
            --palette--;;paletteCore, title, --palette--;;paletteSlug, teaser,
                internalurl,
                --palette--;;kistNewsEventDate,
                --palette--;;kistNewsLocation,
                --palette--;;kistNewsAppearance,
            --div--;LLL:EXT:frontend/Resources/Private/Language/locallang_ttc.xlf:tabs.media,
                fal_media,
            --div--;core.form.tabs:categories,
                categories,
            --div--;core.form.tabs:language,
                --palette--;;paletteLanguage,
            --div--;core.form.tabs:access,
                --palette--;;paletteHidden, tx_kistnews_no_detail,
                --palette--;;paletteAccess,
            --div--;core.form.tabs:notes,
                notes,
            --div--;core.form.tabs:extended,
        ',
        'columnsOverrides' => [
            'internalurl' => [
                'label' => $languageFile . 'news.event-link',
            ],
            'tx_kistnews_no_detail' => [
                'config' => [
                    'default' => 1,
                ],
            ],
            'fal_media' => [
                'config' => [
                    'overrideChildTca' => [
                        'columns' => [
                            'crop' => [
                                'config' => [
                                    'cropVariants' => TcaService::getCropVariants([
                                        'thumbnail' => [
                                            'allowedAspectRatios' => ['16_9', 'NaN'],
                                            'selectedRatio' => 'NaN',
                                        ],
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];
})();
