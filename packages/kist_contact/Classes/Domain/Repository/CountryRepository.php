<?php

declare(strict_types=1);

namespace Kist\Contact\Domain\Repository;

use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;

/**
 * Countries of the contact person search: all countries with at least one postal code area
 */
final readonly class CountryRepository
{
    private const string TABLE_LOCATION = 'tx_kistcontact_domain_model_location';

    public function __construct(
        private ConnectionPool $connectionPool,
        private Context $context,
        private PageRepository $pageRepository,
    ) {}

    /**
     * @return array<int, array{uid: int, title: string, sorting: string, zipRegex: string}>
     */
    public function findAllWithLocations(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_category');
        $rows = $queryBuilder
            ->select('sys_category.*')
            ->from('sys_category')
            ->where(
                $queryBuilder->expr()->in(
                    'sys_category.sys_language_uid',
                    $queryBuilder->createNamedParameter([0, -1], Connection::PARAM_INT_ARRAY),
                ),
                $queryBuilder->expr()->in(
                    'sys_category.uid',
                    $this->getCountriesWithLocationsSubQuery(),
                ),
            )
            ->orderBy('sys_category.sorting')
            ->executeQuery()
            ->fetchAllAssociative();

        /** @var LanguageAspect $languageAspect */
        $languageAspect = $this->context->getAspect('language');
        $countries = [];

        foreach ($rows as $row) {
            // The postal code check belongs to the country, not to the translation (as in v12)
            $zipRegex = (string)$row['tx_kistcontact_zip_regex'];
            $row = $this->pageRepository->getLanguageOverlay('sys_category', $row, $languageAspect);

            if ($row === null) {
                continue;
            }

            $uid = (int)$row['uid'];
            $title = (string)$row['title'];

            $countries[$uid] = [
                'uid' => $uid,
                'title' => $title,
                // Sort key; the countries are sorted in JavaScript
                'sorting' => str_replace(['ä', 'ö', 'ü', 'Ä', 'Ö', 'Ü', ' '], ['ae', 'oe', 'ue', 'ae', 'oe', 'ue', ''], mb_strtolower($title)),
                'zipRegex' => $zipRegex,
            ];
        }

        return $countries;
    }

    private function getCountriesWithLocationsSubQuery(): string
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE_LOCATION);

        return $queryBuilder
            ->selectLiteral('DISTINCT ' . $queryBuilder->quoteIdentifier('country'))
            ->from(self::TABLE_LOCATION)
            // Literal instead of a named parameter: the SQL is embedded into the query of the countries
            ->where($queryBuilder->expr()->neq('country', 0))
            ->getSQL();
    }
}
