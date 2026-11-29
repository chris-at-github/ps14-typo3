<?php

declare(strict_types=1);

use Ps14\Foundation\Service\TcaService;

$languageFile = 'LLL:EXT:kist_product/Resources/Private/Language/locallang_tca.xlf:';

$richtext = static fn(string $label, string $preset = 'ps14Default', array $additional = []): array => array_replace_recursive([
    'exclude' => true,
    'label' => $label,
    'config' => [
        'type' => 'text',
        'enableRichtext' => true,
        'richtextConfiguration' => $preset,
        'fieldControl' => [
            'fullScreenRichtext' => [
                'disabled' => false,
            ],
        ],
        'cols' => 40,
        'rows' => 15,
        'eval' => 'trim',
    ],
], $additional);

$image = static fn(string $label, int $maxitems, array $cropVariants, array $additional = []): array => array_replace_recursive([
    'exclude' => true,
    'label' => $label,
    'config' => [
        'type' => 'file',
        'maxitems' => $maxitems,
        'allowed' => 'common-image-types',
        'appearance' => [
            'collapseAll' => true,
            'fileUploadAllowed' => false,
        ],
        'behaviour' => [
            'allowLanguageSynchronization' => true,
        ],
        'overrideChildTca' => [
            'columns' => [
                'crop' => [
                    'config' => [
                        'cropVariants' => TcaService::getCropVariants($cropVariants),
                    ],
                ],
            ],
        ],
    ],
], $additional);

// Fields that are not used by the layout "accessories"
$notAccessories = ['displayCond' => 'FIELD:layout:!IN:accessories'];

return [
    'ctrl' => [
        'title' => $languageFile . 'product',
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
            'default' => 'content-package',
        ],
    ],
    'palettes' => [
        'title' => [
            'showitem' => 'title, --linebreak--, subtitle, --linebreak--, variant_title',
        ],
        'layout' => [
            'showitem' => 'layout',
        ],
        'description' => [
            'showitem' => 'short_description, --linebreak--, long_description, --linebreak--, technical_data',
        ],
        'media' => [
            'showitem' => 'image, --linebreak--, media, --linebreak--, media_preview, --linebreak--, technical_drawings',
        ],
        'extended' => [
            'showitem' => 'system_installation_media, --linebreak--, system_installation_legend, --linebreak--, technical_features, --linebreak--, technical_features_description, --linebreak--, options',
        ],
        'relation' => [
            'showitem' => 'related, --linebreak--, key_facts, --linebreak--, technology',
        ],
        'air_consumption' => [
            'showitem' => 'chart, --linebreak--, chart_values, --linebreak--, air_consumption_data, --linebreak--, air_consumption_media',
        ],
        'seo_general' => [
            'label' => $languageFile . 'product.palette.seo-general',
            'showitem' => 'seo_title, --linebreak--, meta_description, --linebreak--, slug',
        ],
        'seo_robots' => [
            'label' => $languageFile . 'product.palette.seo-robots',
            'showitem' => 'no_index, no_follow',
        ],
        'seo_canonical' => [
            'label' => $languageFile . 'product.palette.seo-canonical',
            'showitem' => 'canonical_url',
        ],
        'seo_sitemap' => [
            'label' => $languageFile . 'product.palette.seo-sitemap',
            'showitem' => 'sitemap_change_frequency, sitemap_priority',
        ],
        'socialmedia_og' => [
            'label' => $languageFile . 'product.palette.socialmedia-og',
            'showitem' => 'og_title, --linebreak--, og_description, --linebreak--, og_image',
        ],
        'socialmedia_twitter' => [
            'label' => $languageFile . 'product.palette.socialmedia-twitter',
            'showitem' => 'twitter_title, --linebreak--, twitter_description, --linebreak--, twitter_image, --linebreak--, twitter_card',
        ],
        'language' => [
            'showitem' => 'sys_language_uid, l10n_parent',
        ],
        'access' => [
            'showitem' => 'hidden, --linebreak--, starttime, endtime',
        ],
        'category' => [
            'showitem' => 'master_category, --linebreak--, categories',
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => '
                --div--;core.form.tabs:general,
                    --palette--;;title,
                    --palette--;;layout,
                    --palette--;;description,
                    --palette--;;media,
                --div--;core.form.tabs:extended,
                    --palette--;;extended,
                --div--;' . $languageFile . 'product.tab.relation,
                    --palette--;;relation,
                --div--;' . $languageFile . 'product.tab.air-consumption,
                    --palette--;;air_consumption,
                --div--;' . $languageFile . 'product.tab.seo,
                    --palette--;;seo_general,
                    --palette--;;seo_robots,
                    --palette--;;seo_canonical,
                    --palette--;;seo_sitemap,
                --div--;' . $languageFile . 'product.tab.socialmedia,
                    --palette--;;socialmedia_og,
                    --palette--;;socialmedia_twitter,
                --div--;core.form.tabs:language,
                    --palette--;;language,
                --div--;core.form.tabs:access,
                    --palette--;;access,
                --div--;core.form.tabs:categories,
                    --palette--;;category,
            ',
        ],
    ],
    'columns' => [
        'title' => [
            'exclude' => true,
            'label' => $languageFile . 'product.title',
            'config' => [
                'type' => 'input',
                'size' => 40,
                'eval' => 'trim',
                'required' => true,
            ],
        ],
        'subtitle' => [
            'exclude' => true,
            'label' => $languageFile . 'product.subtitle',
            'config' => [
                'type' => 'text',
                'cols' => 40,
                'rows' => 2,
                'eval' => 'trim',
            ],
        ],
        'variant_title' => [
            'exclude' => true,
            'label' => $languageFile . 'product.variant-title',
            'config' => [
                'type' => 'input',
                'size' => 40,
                'eval' => 'trim',
            ],
        ] + $notAccessories,
        'slug' => [
            'exclude' => true,
            'label' => $languageFile . 'product.slug',
            'config' => [
                'type' => 'slug',
                'generatorOptions' => [
                    'fields' => ['title'],
                    'prefixParentPageSlug' => true,
                    'replacements' => [
                        '/' => '',
                    ],
                ],
                'fallbackCharacter' => '-',
                'eval' => 'uniqueInSite',
                'default' => '',
            ],
        ],
        'layout' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'onChange' => 'reload',
            'label' => $languageFile . 'product.layout',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => $languageFile . 'product.layout.default', 'value' => ''],
                    ['label' => $languageFile . 'product.layout.accessories', 'value' => 'accessories'],
                    ['label' => $languageFile . 'product.layout.cleaning-machines', 'value' => 'cleaning-machines'],
                ],
                'default' => '',
            ],
        ],
        'master_category' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'product.master-category',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => '', 'value' => 0],
                ],
                // Relation for Extbase; the items come from itemsProcFunc (subcategories of "entity-product-main")
                'foreign_table' => 'sys_category',
                'foreign_table_where' => 'AND {#sys_category}.{#sys_language_uid} IN (-1, 0) ORDER BY sys_category.sorting ASC',
                'itemsProcFunc' => TcaService::class . '->getCategoriesByIdentifier',
                'itemsProcConfig' => [
                    'identifier' => 'entity-product-main',
                    'filter' => true,
                ],
                'default' => 0,
            ],
        ],
        'categories' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'product.categories',
            'config' => [
                'type' => 'category',
            ],
        ],
        'image' => $image($languageFile . 'product.image', 999, [
            'default' => [
                'allowedAspectRatios' => ['16_9'],
                'selectedRatio' => '16_9',
            ],
        ]),
        'media' => $image($languageFile . 'product.media', 1, [
            'default' => [
                'allowedAspectRatios' => ['16_9'],
                'selectedRatio' => '16_9',
            ],
        ], ['config' => ['allowed' => '']]),
        'media_preview' => $image($languageFile . 'product.media-preview', 1, [
            'default' => [
                'allowedAspectRatios' => ['16_9', '4_3'],
                'selectedRatio' => '16_9',
            ],
        ]),
        'technical_drawings' => $image($languageFile . 'product.technical-drawings', 99, [
            'fullsize' => [
                'allowedAspectRatios' => ['NaN'],
                'selectedRatio' => 'NaN',
            ],
            'thumbnail' => [
                'allowedAspectRatios' => ['NaN'],
                'selectedRatio' => 'NaN',
            ],
        ], $notAccessories),
        'short_description' => $richtext($languageFile . 'product.short-description', 'ps14Minimal'),
        'long_description' => $richtext($languageFile . 'product.long-description'),
        'technical_data' => $richtext($languageFile . 'product.technical-data'),
        'system_installation_media' => $image($languageFile . 'product.system-installation-media', 99, [
            'mobile' => [
                'allowedAspectRatios' => ['16_9', '4_3', 'NaN'],
                'selectedRatio' => '16_9',
            ],
            'desktop' => [
                'allowedAspectRatios' => ['16_9', '4_3', 'NaN'],
                'selectedRatio' => '4_3',
            ],
        ], ['l10n_mode' => 'exclude'] + $notAccessories),
        'system_installation_legend' => [
            'exclude' => true,
            'label' => $languageFile . 'product.system-installation-legend',
            'config' => [
                'type' => 'inline',
                'foreign_table' => 'tx_kistproduct_domain_model_legend',
                'foreign_field' => 'product',
                'foreign_sortby' => 'sorting',
                'maxitems' => 999,
                'appearance' => [
                    'collapseAll' => true,
                    'expandSingle' => true,
                    'useSortable' => true,
                    'showAllLocalizationLink' => true,
                    'showSynchronizationLink' => true,
                    'showPossibleLocalizationRecords' => true,
                ],
            ],
        ] + $notAccessories,
        'technical_features' => [
            'exclude' => true,
            'label' => $languageFile . 'product.technical-features',
            'config' => [
                'type' => 'inline',
                'foreign_table' => 'tx_kistproduct_domain_model_feature',
                'foreign_field' => 'product',
                'foreign_sortby' => 'sorting',
                'maxitems' => 999,
                'appearance' => [
                    'collapseAll' => true,
                    'expandSingle' => true,
                    'useSortable' => true,
                    'showAllLocalizationLink' => true,
                    'showSynchronizationLink' => true,
                    'showPossibleLocalizationRecords' => true,
                ],
            ],
        ] + $notAccessories,
        'technical_features_description' => $richtext($languageFile . 'product.technical-features-description', 'ps14Default', $notAccessories),
        'options' => $richtext($languageFile . 'product.options', 'ps14Default', $notAccessories),
        'related' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'product.related',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_kistproduct_domain_model_product',
                'foreign_table' => 'tx_kistproduct_domain_model_product',
                'MM' => 'tx_kistproduct_product_related_mm',
                'maxitems' => 999,
                'size' => 4,
            ],
        ],
        'key_facts' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'product.key-facts',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectMultipleSideBySide',
                'foreign_table' => 'tx_kistproduct_domain_model_keyfact',
                // Only the key facts of the storage folder, not those of the content element "kistproduct_keyfacts"
                'foreign_table_where' => 'AND {#tx_kistproduct_domain_model_keyfact}.{#sys_language_uid} IN (-1, 0) AND {#tx_kistproduct_domain_model_keyfact}.{#content} = 0 ORDER BY tx_kistproduct_domain_model_keyfact.sorting ASC',
                'MM' => 'tx_kistproduct_product_keyfact_mm',
                'size' => 10,
                'autoSizeMax' => 30,
                'maxitems' => 9999,
                'default' => 0,
            ],
        ] + $notAccessories,
        'technology' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'product.technology',
            'config' => [
                'type' => 'group',
                'allowed' => 'pages',
                'foreign_table' => 'pages',
                'maxitems' => 1,
                'size' => 1,
                'default' => 0,
            ],
        ],
        'chart' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'onChange' => 'reload',
            'label' => $languageFile . 'product.chart',
            'config' => [
                'type' => 'group',
                'allowed' => 'tx_kistproduct_domain_model_chart',
                'foreign_table' => 'tx_kistproduct_domain_model_chart',
                'maxitems' => 1,
                'size' => 1,
                'default' => 0,
            ],
        ] + $notAccessories,
        'chart_values' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'displayCond' => 'FIELD:chart:REQ:true',
            'label' => $languageFile . 'product.chart-values',
            'config' => [
                'type' => 'inline',
                'foreign_table' => 'tx_kistproduct_domain_model_chartvalue',
                'foreign_field' => 'product',
                'foreign_sortby' => 'sorting',
                'foreign_label' => 'title',
                'maxitems' => 999,
                'appearance' => [
                    'collapseAll' => true,
                    'expandSingle' => true,
                    'useSortable' => true,
                    'newRecordLinkAddTitle' => true,
                ],
            ],
        ],
        'air_consumption_data' => $richtext($languageFile . 'product.air-consumption-data'),
        'air_consumption_media' => $image($languageFile . 'product.air-consumption-media', 1, [
            'default' => [
                'allowedAspectRatios' => ['16_9'],
                'selectedRatio' => '16_9',
            ],
        ], $notAccessories),
        'meta_description' => [
            'exclude' => true,
            'label' => $languageFile . 'product.meta-description',
            'config' => [
                'type' => 'text',
                'cols' => 40,
                'rows' => 4,
                'eval' => 'trim',
                'max' => 160,
            ],
        ],
        'seo_title' => [
            'exclude' => true,
            'label' => $languageFile . 'product.seo-title',
            'config' => [
                'type' => 'input',
                'size' => 40,
                'eval' => 'trim',
                'max' => 60,
            ],
        ],
        'canonical_url' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'product.canonical-url',
            'config' => [
                'type' => 'link',
                'allowedTypes' => ['page', 'url', 'record'],
                'size' => 50,
                'appearance' => [
                    'browserTitle' => 'LLL:EXT:seo/Resources/Private/Language/locallang_tca.xlf:pages.canonical_link',
                    'allowedOptions' => ['params', 'rel'],
                ],
            ],
        ],
        'no_index' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'product.no-index',
            'config' => [
                'type' => 'check',
                'renderType' => 'checkboxToggle',
                'default' => 0,
            ],
        ],
        'no_follow' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'product.no-follow',
            'config' => [
                'type' => 'check',
                'renderType' => 'checkboxToggle',
                'default' => 0,
            ],
        ],
        'sitemap_change_frequency' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'product.sitemap-change-frequency',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => $languageFile . 'product.sitemap-change-frequency.none', 'value' => ''],
                    ['label' => $languageFile . 'product.sitemap-change-frequency.always', 'value' => 'always'],
                    ['label' => $languageFile . 'product.sitemap-change-frequency.hourly', 'value' => 'hourly'],
                    ['label' => $languageFile . 'product.sitemap-change-frequency.daily', 'value' => 'daily'],
                    ['label' => $languageFile . 'product.sitemap-change-frequency.weekly', 'value' => 'weekly'],
                    ['label' => $languageFile . 'product.sitemap-change-frequency.monthly', 'value' => 'monthly'],
                    ['label' => $languageFile . 'product.sitemap-change-frequency.yearly', 'value' => 'yearly'],
                    ['label' => $languageFile . 'product.sitemap-change-frequency.never', 'value' => 'never'],
                ],
                'default' => '',
            ],
        ],
        'sitemap_priority' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'product.sitemap-priority',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => array_map(
                    static fn(string $priority): array => ['label' => $priority, 'value' => $priority],
                    ['0.0', '0.1', '0.2', '0.3', '0.4', '0.5', '0.6', '0.7', '0.8', '0.9', '1.0'],
                ),
                'default' => '0.5',
            ],
        ],
        'og_title' => [
            'exclude' => true,
            'label' => $languageFile . 'product.og-title',
            'config' => [
                'type' => 'input',
                'size' => 40,
                'eval' => 'trim',
                'max' => 90,
            ],
        ],
        'og_description' => [
            'exclude' => true,
            'label' => $languageFile . 'product.og-description',
            'config' => [
                'type' => 'text',
                'cols' => 40,
                'rows' => 4,
                'eval' => 'trim',
                'max' => 290,
            ],
        ],
        'og_image' => $image($languageFile . 'product.og-image', 1, [
            'default' => [
                'allowedAspectRatios' => ['191_1'],
                'selectedRatio' => '191_1',
            ],
        ]),
        'twitter_title' => [
            'exclude' => true,
            'label' => $languageFile . 'product.twitter-title',
            'config' => [
                'type' => 'input',
                'size' => 40,
                'eval' => 'trim',
                'max' => 70,
            ],
        ],
        'twitter_description' => [
            'exclude' => true,
            'label' => $languageFile . 'product.twitter-description',
            'config' => [
                'type' => 'text',
                'cols' => 40,
                'rows' => 4,
                'eval' => 'trim',
                'max' => 280,
            ],
        ],
        'twitter_image' => $image($languageFile . 'product.twitter-image', 1, [
            'default' => [
                'allowedAspectRatios' => ['191_1', '1_1'],
                'selectedRatio' => '191_1',
            ],
        ]),
        'twitter_card' => [
            'exclude' => true,
            'l10n_mode' => 'exclude',
            'label' => $languageFile . 'product.twitter-card',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => $languageFile . 'product.twitter-card.summary', 'value' => 'summary'],
                    ['label' => $languageFile . 'product.twitter-card.summary-large-image', 'value' => 'summary_large_image'],
                ],
                'default' => 'summary',
            ],
        ],
        // Key of the import (entity_product_import, not migrated yet): kept so that a later import finds the records
        'token' => [
            'config' => [
                'type' => 'passthrough',
            ],
        ],
    ],
];
