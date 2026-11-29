<?php

declare(strict_types=1);

namespace Ps14\Site\KeSearchIndexer;

use Tpwd\KeSearch\Indexer\Types\Page;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * ke_search: nested content elements (accordion and tabs items, colPos 5628) are indexed only if their item and the
 * content element of the item are visible (hooks modifyPageContentFields and contentElementShouldBeIndexed)
 */
final class RemoveContentFromHiddenParent
{
    private const int NESTED_COLPOS = 5628;

    /**
     * Item tables of nested content elements (tx_foundation_parent_table)
     */
    private const array ITEM_TABLES = ['tx_modules_accordion_item', 'tx_modules_tabs_item'];

    public function modifyPageContentFields(string &$fields, Page $pageIndexer): void
    {
        $fields .= ', colPos, tx_foundation_parent, tx_foundation_parent_table';
    }

    /**
     * @param array<string, mixed> $ttContent
     */
    public function contentElementShouldBeIndexed(array $ttContent, bool $isIndexed, Page $pageIndexer): bool
    {
        if ((int)($ttContent['tx_foundation_parent'] ?? 0) === 0 || (int)($ttContent['colPos'] ?? 0) !== self::NESTED_COLPOS) {
            return $isIndexed;
        }

        $table = (string)($ttContent['tx_foundation_parent_table'] ?? '');

        // Not attached to an item: not shown in the frontend
        if (!in_array($table, self::ITEM_TABLES, true)) {
            return false;
        }

        $item = $this->getVisibleRecord($table, (int)$ttContent['tx_foundation_parent'], 'foreign_table_parent_uid');

        if ($item === null || $this->getVisibleRecord('tt_content', (int)$item['foreign_table_parent_uid'], 'uid') === null) {
            return false;
        }

        return $isIndexed;
    }

    /**
     * Record without hidden/deleted/time restrictions applied by the default restrictions
     *
     * @return array<string, mixed>|null
     */
    private function getVisibleRecord(string $table, int $uid, string $field): ?array
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable($table);
        $row = $queryBuilder
            ->select('uid', $field)
            ->from($table)
            ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchAssociative();

        return $row === false ? null : $row;
    }
}
