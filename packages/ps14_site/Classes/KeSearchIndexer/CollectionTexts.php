<?php

declare(strict_types=1);

namespace Ps14\Site\KeSearchIndexer;

use Tpwd\KeSearch\Indexer\Types\Page;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * ke_search: titles and descriptions of the items of a content element (Content Blocks collections, v12: Elements)
 * are added to its indexed text (hook modifyContentFromContentElement)
 */
final class CollectionTexts
{
    /**
     * Item table by CType; the items reference the content element via foreign_table_parent_uid
     */
    private const array ITEM_TABLES = [
        'ps14_accordion' => 'tx_modules_accordion_item',
        'ps14_tabs' => 'tx_modules_tabs_item',
        'ps14_timeline' => 'tx_modules_timeline_item',
        'ps14_marker' => 'tx_site_marker_item',
        'ps14_kist_values' => 'tx_site_kist_values_item',
    ];

    /**
     * @param array<string, mixed> $ttContent
     */
    public function modifyContentFromContentElement(string &$bodytext, array $ttContent, Page $pageIndexer, string $field = 'bodytext'): void
    {
        $table = self::ITEM_TABLES[(string)($ttContent['CType'] ?? '')] ?? null;

        // The hook runs for every indexed field (bodytext, subheader): the items are added each time, as in v12, so
        // that the ranking stays the same
        if ($table === null) {
            return;
        }

        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable($table);
        $rows = $queryBuilder
            ->select('*')
            ->from($table)
            ->where(
                $queryBuilder->expr()->eq('foreign_table_parent_uid', $queryBuilder->createNamedParameter((int)$ttContent['uid'], Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('sys_language_uid', $queryBuilder->createNamedParameter((int)$ttContent['sys_language_uid'], Connection::PARAM_INT)),
            )
            ->orderBy('sorting')
            ->executeQuery()
            ->fetchAllAssociative();

        foreach ($rows as $row) {
            foreach (['title', 'description'] as $itemField) {
                if (($row[$itemField] ?? '') !== '') {
                    $bodytext .= ' ' . strip_tags((string)$row[$itemField]);
                }
            }
        }
    }
}
