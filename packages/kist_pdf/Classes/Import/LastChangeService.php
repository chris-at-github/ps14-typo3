<?php

declare(strict_types=1);

namespace Kist\Pdf\Import;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;

/**
 * Time of the last change of a page as seen by its PDF: the page, its content elements (also hidden and deleted ones,
 * a removed element changes the page too), their files and, for a product detail view, the product with its records.
 * Changes outside the page (e.g. a referenced element, menus) are not covered.
 */
final readonly class LastChangeService
{
    private const string PRODUCT_TABLE = 'tx_kistproduct_domain_model_product';

    private const array PRODUCT_CHILD_TABLES = [
        'tx_kistproduct_domain_model_feature',
        'tx_kistproduct_domain_model_legend',
        'tx_kistproduct_domain_model_chartvalue',
    ];

    public function __construct(
        private ConnectionPool $connectionPool,
    ) {}

    public function get(Candidate $candidate): int
    {
        $languages = array_values(array_unique([0, -1, $candidate->language]));
        $times = [
            $this->getMaximum('pages', ['tstamp', 'SYS_LASTCHANGED'], fn(QueryBuilder $queryBuilder) => $queryBuilder->expr()->or(
                $queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($candidate->pageId, Connection::PARAM_INT)),
                $queryBuilder->expr()->and(
                    $queryBuilder->expr()->eq('l10n_parent', $queryBuilder->createNamedParameter($candidate->pageId, Connection::PARAM_INT)),
                    $queryBuilder->expr()->eq('sys_language_uid', $queryBuilder->createNamedParameter($candidate->language, Connection::PARAM_INT)),
                ),
            )),
        ];

        $contents = $this->getUids('tt_content', fn(QueryBuilder $queryBuilder) => $queryBuilder->expr()->and(
            $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($candidate->pageId, Connection::PARAM_INT)),
            $queryBuilder->expr()->in('sys_language_uid', $queryBuilder->createNamedParameter($languages, Connection::PARAM_INT_ARRAY)),
        ));
        $times[] = $this->getMaximumOf('tt_content', $contents);
        $times[] = $this->getFileReferences('tt_content', $contents);

        if ($candidate->productId > 0 && isset($GLOBALS['TCA'][self::PRODUCT_TABLE])) {
            $products = $this->getUids(self::PRODUCT_TABLE, fn(QueryBuilder $queryBuilder) => $queryBuilder->expr()->or(
                $queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($candidate->productId, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('l10n_parent', $queryBuilder->createNamedParameter($candidate->productId, Connection::PARAM_INT)),
            ));
            $times[] = $this->getMaximumOf(self::PRODUCT_TABLE, $products);
            $times[] = $this->getFileReferences(self::PRODUCT_TABLE, $products);

            foreach (self::PRODUCT_CHILD_TABLES as $table) {
                $times[] = $this->getMaximum($table, ['tstamp'], fn(QueryBuilder $queryBuilder) => $queryBuilder->expr()->in(
                    'product',
                    $queryBuilder->createNamedParameter($products, Connection::PARAM_INT_ARRAY),
                ));
            }
        }

        return max($times);
    }

    /**
     * @param list<int> $uids
     */
    private function getMaximumOf(string $table, array $uids): int
    {
        return $uids === [] ? 0 : $this->getMaximum($table, ['tstamp'], fn(QueryBuilder $queryBuilder) => $queryBuilder->expr()->in(
            'uid',
            $queryBuilder->createNamedParameter($uids, Connection::PARAM_INT_ARRAY),
        ));
    }

    /**
     * @param list<int> $uids
     */
    private function getFileReferences(string $table, array $uids): int
    {
        return $uids === [] ? 0 : $this->getMaximum('sys_file_reference', ['tstamp'], fn(QueryBuilder $queryBuilder) => $queryBuilder->expr()->and(
            $queryBuilder->expr()->eq('tablenames', $queryBuilder->createNamedParameter($table)),
            $queryBuilder->expr()->in('uid_foreign', $queryBuilder->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)),
        ));
    }

    /**
     * @param callable(QueryBuilder): mixed $condition
     * @return list<int>
     */
    private function getUids(string $table, callable $condition): array
    {
        $queryBuilder = $this->getQueryBuilder($table);

        return array_map('intval', $queryBuilder
            ->select('uid')
            ->from($table)
            ->where($condition($queryBuilder))
            ->executeQuery()
            ->fetchFirstColumn());
    }

    /**
     * @param list<string> $fields
     * @param callable(QueryBuilder): mixed $condition
     */
    private function getMaximum(string $table, array $fields, callable $condition): int
    {
        $queryBuilder = $this->getQueryBuilder($table);
        $columns = implode(', ', array_map($queryBuilder->quoteIdentifier(...), $fields));

        return (int)$queryBuilder
            ->selectLiteral(count($fields) > 1 ? 'MAX(GREATEST(' . $columns . '))' : 'MAX(' . $columns . ')')
            ->from($table)
            ->where($condition($queryBuilder))
            ->executeQuery()
            ->fetchOne();
    }

    private function getQueryBuilder(string $table): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll();

        return $queryBuilder;
    }
}
