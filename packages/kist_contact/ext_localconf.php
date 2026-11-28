<?php

declare(strict_types=1);

use Kist\Contact\Controller\ContactController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
    'KistContact',
    'Frontend',
    [ContactController::class => 'listing'],
);

ExtensionUtility::configurePlugin(
    'KistContact',
    'Search',
    [ContactController::class => 'form, search, vcard'],
    [ContactController::class => 'search, vcard'],
);
