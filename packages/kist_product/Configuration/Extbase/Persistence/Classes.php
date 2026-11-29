<?php

declare(strict_types=1);

use Kist\Product\Domain\Model\Chart;
use Kist\Product\Domain\Model\ChartValue;
use Kist\Product\Domain\Model\Dataset;
use Kist\Product\Domain\Model\Feature;
use Kist\Product\Domain\Model\KeyFact;
use Kist\Product\Domain\Model\Legend;
use Kist\Product\Domain\Model\Product;
use Kist\Product\Domain\Model\ProductCategory;

// The namespace Kist\Product would map to tables "tx_product_*": the tables of the extension key are named explicitly
return [
    Product::class => [
        'tableName' => 'tx_kistproduct_domain_model_product',
        'properties' => [
            'images' => [
                'fieldName' => 'image',
            ],
        ],
    ],
    KeyFact::class => [
        'tableName' => 'tx_kistproduct_domain_model_keyfact',
    ],
    Feature::class => [
        'tableName' => 'tx_kistproduct_domain_model_feature',
    ],
    Legend::class => [
        'tableName' => 'tx_kistproduct_domain_model_legend',
    ],
    Chart::class => [
        'tableName' => 'tx_kistproduct_domain_model_chart',
    ],
    Dataset::class => [
        'tableName' => 'tx_kistproduct_domain_model_dataset',
    ],
    ChartValue::class => [
        'tableName' => 'tx_kistproduct_domain_model_chartvalue',
    ],
    ProductCategory::class => [
        'tableName' => 'sys_category',
        'properties' => [
            'page' => [
                'fieldName' => 'tx_kistproduct_page',
            ],
            'link' => [
                'fieldName' => 'tx_foundation_link',
            ],
            'identifier' => [
                'fieldName' => 'tx_foundation_identifier',
            ],
        ],
    ],
];
