<?php

declare(strict_types=1);

use Kist\Product\Controller\ProductController;
use Kist\Product\Evaluation\FloatEvaluation;
use Kist\Product\Hooks\ChartValueHook;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
    'KistProduct',
    'Frontend',
    [ProductController::class => 'listing, show'],
);

ExtensionUtility::configurePlugin(
    'KistProduct',
    'Teaser',
    [ProductController::class => 'teaser'],
);

// Decimal values of the charts (German notation)
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['tce']['formevals'][FloatEvaluation::class] = '';

// Chart values: title from the x axis, values copied to the translations; DataHandler offers no PSR-14 event for this
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass']['kist_product'] = ChartValueHook::class;
