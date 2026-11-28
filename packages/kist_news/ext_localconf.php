<?php

declare(strict_types=1);

use Kist\News\Hooks\EventDateHook;

defined('TYPO3') or die();

// Events: the start date is copied to "datetime" (sorting of the lists); DataHandler offers no PSR-14 event for this
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass']['kist_news'] = EventDateHook::class;
