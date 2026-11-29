<?php

declare(strict_types=1);

namespace Kist\Product\Indexer;

use Kist\Product\Service\ProductLinkService;
use Tpwd\KeSearch\Indexer\IndexerBase;
use Tpwd\KeSearch\Indexer\IndexerRunner;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\HiddenRestriction;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * ke_search indexer of the products (v12: Ps\EntityProduct\Indexer\ProductIndexer): title, texts, key facts,
 * technical features and the legend of the system installation, linked to the detail view on the page of the main
 * category. The index type stays the v12 table name (class of the result list, indexer configuration), see P19.
 *
 * Instantiated by ke_search with the IndexerRunner (hooks registerIndexerConfiguration and customIndexer).
 */
class ProductIndexer extends IndexerBase
{
    public const string KEY = 'tx_entity_domain_model_entity';
    private const string TABLE = 'tx_kistproduct_domain_model_product';

    /**
     * Texts of the product that are indexed
     */
    private const array TEXT_FIELDS = ['subtitle', 'long_description', 'options', 'technical_data', 'air_consumption_data', 'technical_features_description'];

    /**
     * Adds the indexer type to the indexer configurations (backend)
     *
     * @param array<string, mixed> $params
     */
    public function registerIndexerConfiguration(array &$params, mixed $pObj): void
    {
        $params['items'][] = [
            'label' => 'LLL:EXT:kist_product/Resources/Private/Language/locallang_tca.xlf:indexer.product',
            'value' => self::KEY,
            'icon' => 'content-store',
        ];
    }

    /**
     * Incremental indexing is not supported (as in v12): the scheduler task runs in full mode
     *
     * @param array<string, mixed> $indexerConfig
     */
    public function startIncrementalIndexing(array &$indexerConfig, IndexerRunner &$indexerObject): string
    {
        return '';
    }

    /**
     * @param array<string, mixed> $indexerConfig
     */
    public function customIndexer(array &$indexerConfig, IndexerRunner &$indexerObject): string
    {
        if (($indexerConfig['type'] ?? '') !== self::KEY) {
            return '';
        }

        $connectionPool = GeneralUtility::makeInstance(ConnectionPool::class);
        $productLinkService = GeneralUtility::makeInstance(ProductLinkService::class);
        $queryBuilder = $connectionPool->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction())->add(new HiddenRestriction());

        $products = $queryBuilder
            ->select('*')
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->in('pid', $queryBuilder->createNamedParameter(
                GeneralUtility::intExplode(',', (string)($indexerConfig['sysfolder'] ?? ''), true),
                Connection::PARAM_INT_ARRAY,
            )))
            ->executeQuery()
            ->fetchAllAssociative();

        $counter = 0;

        foreach ($products as $product) {
            // The detail view and the link expect the uid of the default language (translation via overlay)
            $productUid = (int)$product['l10n_parent'] > 0 ? (int)$product['l10n_parent'] : (int)$product['uid'];
            $content = '';

            foreach (self::TEXT_FIELDS as $field) {
                $content .= ' ' . $this->cleanFieldValue((string)$product[$field]);
            }

            $content .= $this->getKeyFacts($connectionPool, $product);
            $content .= $this->getChildTexts($connectionPool, 'tx_kistproduct_domain_model_feature', $product, ['title', 'description']);
            $content .= $this->getChildTexts($connectionPool, 'tx_kistproduct_domain_model_legend', $product, ['title']);

            $indexerObject->storeInIndex(
                $indexerConfig['storagepid'],
                strip_tags((string)$product['title']),
                self::KEY,
                (string)$productLinkService->getDetailPageUid((int)$product['master_category']),
                $content,
                '',
                '&tx_kistproduct_frontend[product]=' . $productUid . '&tx_kistproduct_frontend[controller]=Product&tx_kistproduct_frontend[action]=show',
                '',
                (int)$product['sys_language_uid'],
                (int)$product['starttime'],
                (int)$product['endtime'],
                '',
                false,
                [
                    'orig_uid' => (int)$product['uid'],
                    'orig_pid' => (int)$product['pid'],
                    'sortdate' => (int)$product['tstamp'],
                    'mysorting' => (int)$product['sorting'],
                ],
            );

            $counter++;
        }

        return $counter . ' Products have been indexed.';
    }

    /**
     * Key facts of the product (MM, uid_local = product) in the language of the product
     *
     * @param array<string, mixed> $product
     */
    private function getKeyFacts(ConnectionPool $connectionPool, array $product): string
    {
        $queryBuilder = $connectionPool->getQueryBuilderForTable('tx_kistproduct_domain_model_keyfact');
        $rows = $queryBuilder
            ->select('keyfact.title', 'keyfact.description')
            ->from('tx_kistproduct_domain_model_keyfact', 'keyfact')
            ->innerJoin('keyfact', 'tx_kistproduct_product_keyfact_mm', 'mm', $queryBuilder->expr()->eq('mm.uid_foreign', $queryBuilder->quoteIdentifier('keyfact.uid')))
            ->where(
                $queryBuilder->expr()->eq('mm.uid_local', $queryBuilder->createNamedParameter((int)$product['uid'], Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('keyfact.sys_language_uid', $queryBuilder->createNamedParameter((int)$product['sys_language_uid'], Connection::PARAM_INT)),
            )
            ->executeQuery()
            ->fetchAllAssociative();

        return $this->joinTexts($rows, ['title', 'description']);
    }

    /**
     * Texts of inline children of the product (technical features, legend) in the language of the product
     *
     * @param array<string, mixed> $product
     * @param list<string> $fields
     */
    private function getChildTexts(ConnectionPool $connectionPool, string $table, array $product, array $fields): string
    {
        $queryBuilder = $connectionPool->getQueryBuilderForTable($table);
        $rows = $queryBuilder
            ->select(...$fields)
            ->from($table)
            ->where(
                $queryBuilder->expr()->eq('product', $queryBuilder->createNamedParameter((int)$product['uid'], Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('sys_language_uid', $queryBuilder->createNamedParameter((int)$product['sys_language_uid'], Connection::PARAM_INT)),
            )
            ->orderBy('sorting')
            ->executeQuery()
            ->fetchAllAssociative();

        return $this->joinTexts($rows, $fields);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param list<string> $fields
     */
    private function joinTexts(array $rows, array $fields): string
    {
        $content = '';

        foreach ($rows as $row) {
            foreach ($fields as $field) {
                $content .= ' ' . $this->cleanFieldValue((string)$row[$field]);
            }
        }

        return $content;
    }

    /**
     * HTML to text with spaces between blocks (v12)
     */
    private function cleanFieldValue(string $value): string
    {
        $value = str_replace(['<td', '<br', '<p', '<li', '&nbsp;'], [' <td', ' <br', ' <p', ' <li', ' '], $value);
        $value = (string)preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', '', $value);

        return strip_tags($value);
    }
}
