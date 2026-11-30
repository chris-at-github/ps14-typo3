<?php

declare(strict_types=1);

namespace Kist\Pdf\Import;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;

/**
 * All URLs of a site that may have a PDF: every visible page in every language and every product detail view on the
 * pages of its categories (kist_product) — taken from the database, not from the sitemap (pages with "no index" count)
 */
final readonly class CandidateProvider
{
    private const string PRODUCT_TABLE = 'tx_kistproduct_domain_model_product';

    public function __construct(
        private ConnectionPool $connectionPool,
    ) {}

    /**
     * @return list<Candidate>
     */
    public function get(Site $site): array
    {
        $candidates = [];
        $pages = $this->getPages($site->getRootPageId());

        foreach ($site->getLanguages() as $language) {
            $translated = $language->getLanguageId() === 0 ? $pages : $this->getTranslatedPages($pages, $language->getLanguageId());

            foreach ($translated as $pageId) {
                $path = $this->getPath($site, $pageId, $language);

                if ($path !== null) {
                    $candidates[] = new Candidate($pageId, $language->getLanguageId(), $path);
                }
            }

            foreach ($this->getProductViews($pages, $language->getLanguageId()) as [$productId, $pageId]) {
                $path = $this->getPath($site, $pageId, $language, [
                    'tx_kistproduct_frontend' => ['action' => 'show', 'controller' => 'Product', 'product' => $productId],
                ]);

                if ($path !== null) {
                    $candidates[] = new Candidate($pageId, $language->getLanguageId(), $path, $productId);
                }
            }
        }

        return $candidates;
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function getPath(Site $site, int $pageId, SiteLanguage $language, array $parameters = []): ?string
    {
        try {
            return $site->getRouter()->generateUri($pageId, ['_language' => $language] + $parameters)->getPath();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Visible standard pages of the page tree below the root page (default language)
     *
     * @return list<int>
     */
    private function getPages(int $rootPageId): array
    {
        $pages = [];
        $parents = [$rootPageId];

        while ($parents !== []) {
            $queryBuilder = $this->getQueryBuilder('pages');
            $rows = $queryBuilder
                ->select('uid', 'doktype', 'hidden')
                ->from('pages')
                ->where(
                    $queryBuilder->expr()->in('pid', $queryBuilder->createNamedParameter($parents, Connection::PARAM_INT_ARRAY)),
                    $queryBuilder->expr()->eq('sys_language_uid', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                    $queryBuilder->expr()->eq('deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                )
                ->executeQuery()
                ->fetchAllAssociative();

            $parents = [];

            foreach ($rows as $row) {
                $parents[] = (int)$row['uid'];

                if ((int)$row['doktype'] === 1 && (int)$row['hidden'] === 0) {
                    $pages[] = (int)$row['uid'];
                }
            }
        }

        return [$rootPageId, ...$pages];
    }

    /**
     * @param list<int> $pages
     * @return list<int>
     */
    private function getTranslatedPages(array $pages, int $language): array
    {
        $queryBuilder = $this->getQueryBuilder('pages');

        return array_map('intval', $queryBuilder
            ->select('l10n_parent')
            ->from('pages')
            ->where(
                $queryBuilder->expr()->in('l10n_parent', $queryBuilder->createNamedParameter($pages, Connection::PARAM_INT_ARRAY)),
                $queryBuilder->expr()->eq('sys_language_uid', $queryBuilder->createNamedParameter($language, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('hidden', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
            )
            ->executeQuery()
            ->fetchFirstColumn());
    }

    /**
     * Product detail views: every product on the detail page of its main category and of its other categories
     * (the PDF link uses the current URL)
     *
     * @param list<int> $pages
     * @return list<array{int, int}> [product, page]
     */
    private function getProductViews(array $pages, int $language): array
    {
        if (!isset($GLOBALS['TCA'][self::PRODUCT_TABLE])) {
            return [];
        }

        $queryBuilder = $this->getQueryBuilder(self::PRODUCT_TABLE);
        $queryBuilder
            ->select('product.uid')
            ->addSelect('category.tx_kistproduct_page')
            ->from(self::PRODUCT_TABLE, 'product')
            ->join('product', 'sys_category_record_mm', 'mm', (string)$queryBuilder->expr()->and(
                $queryBuilder->expr()->eq('mm.uid_foreign', $queryBuilder->quoteIdentifier('product.uid')),
                $queryBuilder->expr()->eq('mm.tablenames', $queryBuilder->createNamedParameter(self::PRODUCT_TABLE)),
                $queryBuilder->expr()->eq('mm.fieldname', $queryBuilder->createNamedParameter('categories')),
            ))
            ->join('mm', 'sys_category', 'category', (string)$queryBuilder->expr()->or(
                $queryBuilder->expr()->eq('category.uid', $queryBuilder->quoteIdentifier('mm.uid_local')),
                $queryBuilder->expr()->eq('category.uid', $queryBuilder->quoteIdentifier('product.master_category')),
            ))
            ->where(
                $queryBuilder->expr()->eq('product.sys_language_uid', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('product.deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('product.hidden', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('category.deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->in('category.tx_kistproduct_page', $queryBuilder->createNamedParameter($pages, Connection::PARAM_INT_ARRAY)),
            )
            ->groupBy('product.uid', 'category.tx_kistproduct_page');

        if ($language > 0) {
            $translation = $this->getQueryBuilder(self::PRODUCT_TABLE);
            $translation
                ->select('translation.uid')
                ->from(self::PRODUCT_TABLE, 'translation')
                ->where(
                    $translation->expr()->eq('translation.l10n_parent', $queryBuilder->quoteIdentifier('product.uid')),
                    $translation->expr()->eq('translation.sys_language_uid', $queryBuilder->createNamedParameter($language, Connection::PARAM_INT)),
                    $translation->expr()->eq('translation.deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                    $translation->expr()->eq('translation.hidden', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                );
            $queryBuilder->andWhere('EXISTS (' . $translation->getSQL() . ')');
        }

        return array_map(
            static fn(array $row): array => [(int)$row['uid'], (int)$row['tx_kistproduct_page']],
            $queryBuilder->executeQuery()->fetchAllAssociative(),
        );
    }

    private function getQueryBuilder(string $table): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll();

        return $queryBuilder;
    }
}
