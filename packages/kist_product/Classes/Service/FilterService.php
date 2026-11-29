<?php

declare(strict_types=1);

namespace Kist\Product\Service;

use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\RequestInterface;

/**
 * Category filter of the product list (v12: FilterService of ps14_site with CategoryTreeDataProvider and
 * CategoryWhitelistDataProvider). Groups below the filter category (settings.filter.parent) with their categories as
 * radio buttons; only categories of the products of the list are offered. Field names and identifiers as in v12
 * (Partials Filter/*, components/filter.js).
 */
final readonly class FilterService
{
    private const string ITEM_NAME = 'categories-tree';
    private const string PRODUCT_TABLE = 'tx_kistproduct_domain_model_product';

    public function __construct(
        private ConnectionPool $connectionPool,
        private PageRepository $pageRepository,
        private Context $context,
    ) {}

    /**
     * @param array<string, mixed> $record content element
     * @param array<string, mixed> $settings plugin settings
     * @return array{view: array<string, mixed>, categories: list<list<int>>} data of the partial, selected categories per group
     */
    public function get(RequestInterface $request, array $record, array $settings): array
    {
        $configuration = (array)($settings['filter'] ?? []);
        $identifier = md5((string)($record['uid'] ?? ''));
        $itemIdentifier = 'fi' . md5($identifier . self::ITEM_NAME);
        $selected = $this->getSelected($request, $identifier);

        $item = [
            'name' => self::ITEM_NAME,
            'identifier' => $itemIdentifier,
            'renderType' => 'treeRadio',
            'autoSubmit' => (int)($configuration['autoSubmit'] ?? 0),
            'resetable' => (int)($configuration['resetable'] ?? 0),
            'selected' => $selected,
            'data' => $this->getChildren(
                (int)($configuration['parent'] ?? 0),
                $itemIdentifier,
                $selected,
                $this->getWhitelist($settings),
                (bool)($configuration['removeSingleValues'] ?? false),
            ),
        ];

        return [
            'view' => [
                'namespace' => (string)($configuration['namespace'] ?? ProductLinkService::PLUGIN_NAMESPACE),
                'identifier' => $identifier,
                'record' => (int)($record['uid'] ?? 0),
                'pageType' => (int)($configuration['pageType'] ?? 0),
                'submitAll' => (int)($configuration['submitAll'] ?? 0),
                'resetAll' => (int)($configuration['resetAll'] ?? 0),
                'items' => [self::ITEM_NAME => $item],
            ],
            'categories' => array_values(array_filter($selected)),
        ];
    }

    /**
     * Selected categories: [group identifier => [category uid, …]]
     *
     * @return array<string, list<int>>
     */
    private function getSelected(RequestInterface $request, string $identifier): array
    {
        if (!$request->hasArgument($identifier)) {
            return [];
        }

        $argument = $request->getArgument($identifier);
        $groups = is_array($argument) ? (array)($argument[self::ITEM_NAME] ?? []) : [];
        $selected = [];

        foreach ($groups as $group => $categories) {
            $selected[(string)$group] = array_values(array_filter(array_map('intval', (array)$categories)));
        }

        return $selected;
    }

    /**
     * Categories (and their parents) of the products of the list; empty = no restriction
     *
     * @param array<string, mixed> $settings
     * @return list<int>
     */
    private function getWhitelist(array $settings): array
    {
        $records = GeneralUtility::intExplode(',', (string)($settings['records'] ?? ''), true);
        $productRange = (int)($settings['productRange'] ?? 0);

        if ($records === [] && !isset($settings['productRange'])) {
            return [];
        }

        $products = $this->getProducts($records, $productRange);

        if ($products === []) {
            return [];
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_category');
        $queryBuilder
            ->select('sys_category.parent', 'mm.uid_local')
            ->from('sys_category_record_mm', 'mm')
            ->innerJoin('mm', 'sys_category', 'sys_category', $queryBuilder->expr()->eq('sys_category.uid', $queryBuilder->quoteIdentifier('mm.uid_local')))
            ->where(
                $queryBuilder->expr()->eq('mm.tablenames', $queryBuilder->createNamedParameter(self::PRODUCT_TABLE)),
                $queryBuilder->expr()->eq('mm.fieldname', $queryBuilder->createNamedParameter('categories')),
                $queryBuilder->expr()->in('mm.uid_foreign', $queryBuilder->createNamedParameter($products, Connection::PARAM_INT_ARRAY)),
            );

        $parents = GeneralUtility::intExplode(',', (string)($settings['filterCategoryWhitelist'] ?? ''), true);

        if ($parents !== []) {
            $queryBuilder->andWhere(
                $queryBuilder->expr()->in('sys_category.parent', $queryBuilder->createNamedParameter($parents, Connection::PARAM_INT_ARRAY)),
            );
        }

        $whitelist = [];

        foreach ($queryBuilder->executeQuery()->fetchAllAssociative() as $row) {
            $whitelist[(int)$row['parent']] = (int)$row['parent'];
            $whitelist[(int)$row['uid_local']] = (int)$row['uid_local'];
        }

        return array_values($whitelist);
    }

    /**
     * Products (default language) of the list: fixed records or main category / category of the product range
     *
     * @param list<int> $records
     * @return list<int>
     */
    private function getProducts(array $records, int $productRange): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::PRODUCT_TABLE);
        $queryBuilder
            ->select('product.uid')
            ->from(self::PRODUCT_TABLE, 'product')
            ->innerJoin('product', 'sys_category_record_mm', 'mm', (string)$queryBuilder->expr()->and(
                $queryBuilder->expr()->eq('mm.uid_foreign', $queryBuilder->quoteIdentifier('product.uid')),
                $queryBuilder->expr()->eq('mm.tablenames', $queryBuilder->createNamedParameter(self::PRODUCT_TABLE)),
            ))
            ->where($queryBuilder->expr()->in('product.sys_language_uid', [0, -1]))
            ->groupBy('product.uid');

        if ($records !== []) {
            $queryBuilder->andWhere($queryBuilder->expr()->in('product.uid', $queryBuilder->createNamedParameter($records, Connection::PARAM_INT_ARRAY)));
        }

        if ($records === []) {
            $queryBuilder->andWhere($queryBuilder->expr()->or(
                $queryBuilder->expr()->eq('product.master_category', $queryBuilder->createNamedParameter($productRange, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('mm.uid_local', $queryBuilder->createNamedParameter($productRange, Connection::PARAM_INT)),
            ));
        }

        return array_map('intval', $queryBuilder->executeQuery()->fetchFirstColumn());
    }

    /**
     * @param array<string, list<int>> $selected
     * @param list<int> $whitelist
     * @return list<array<string, mixed>>|null
     */
    private function getChildren(int $parent, string $itemIdentifier, array $selected, array $whitelist, bool $removeSingleValues): ?array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_category');
        $queryBuilder
            ->select('*')
            ->from('sys_category')
            ->where(
                $queryBuilder->expr()->in('sys_language_uid', [0, -1]),
                $queryBuilder->expr()->eq('parent', $queryBuilder->createNamedParameter($parent, Connection::PARAM_INT)),
            )
            ->orderBy('sorting');

        if ($whitelist !== []) {
            $queryBuilder->andWhere($queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($whitelist, Connection::PARAM_INT_ARRAY)));
        }

        /** @var LanguageAspect $languageAspect */
        $languageAspect = $this->context->getAspect('language');
        $groupIdentifier = 'fi' . md5($itemIdentifier . $parent);
        $categories = [];

        foreach ($queryBuilder->executeQuery()->fetchAllAssociative() as $row) {
            $row = $this->pageRepository->getLanguageOverlay('sys_category', $row, $languageAspect);

            if ($row === null) {
                continue;
            }

            $uid = (int)$row['uid'];
            $children = $this->getChildren($uid, $itemIdentifier, $selected, $whitelist, $removeSingleValues);

            // Groups with a single category are no choice
            if ($removeSingleValues && $children !== null && count($children) === 1) {
                $children = null;
            }

            $categories[] = [
                'value' => $uid,
                'label' => (string)$row['title'],
                'description' => (string)$row['description'],
                'selected' => in_array($uid, $selected[$groupIdentifier] ?? [], true),
                'identifier' => 'fi' . md5($itemIdentifier . $uid),
                'children' => $children,
            ];
        }

        return $categories !== [] ? $categories : null;
    }
}
