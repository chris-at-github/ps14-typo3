<?php

declare(strict_types=1);

namespace Kist\Product\Domain\Repository;

use Kist\Product\Domain\Model\Product;
use Kist\Product\Domain\Model\ProductDemand;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

/**
 * @extends Repository<Product>
 */
class ProductRepository extends Repository
{
    protected $defaultOrderings = [
        'sorting' => QueryInterface::ORDER_ASCENDING,
    ];

    /**
     * @return list<Product>
     */
    public function findByDemand(ProductDemand $demand): array
    {
        if ($demand->empty) {
            return [];
        }

        $query = $this->createQuery();
        $constraints = [];

        if ($demand->records !== []) {
            // Fixed records are uids of the default language: no language constraint, the overlay translates them
            // (as in v12)
            $query->getQuerySettings()->setRespectSysLanguage(false);
            $constraints[] = $query->in('uid', $demand->records);
        }

        // Main category (product range): assigned as main category or as one of the categories
        if ($demand->productRange > 0) {
            $constraints[] = $query->logicalOr(
                $query->equals('masterCategory', $demand->productRange),
                $query->contains('categories', $demand->productRange),
            );
        }

        if ($demand->categories !== []) {
            $constraints[] = $query->logicalOr(
                ...array_map(static fn(int $category) => $query->contains('categories', $category), $demand->categories),
            );
        }

        foreach ($demand->filterCategories as $group) {
            foreach ($group as $category) {
                $constraints[] = $query->contains('categories', $category);
            }
        }

        if ($demand->technology > 0) {
            $constraints[] = $query->equals('technology', $demand->technology);
        }

        if ($constraints !== []) {
            $query->matching(count($constraints) === 1 ? $constraints[0] : $query->logicalAnd(...$constraints));
        }

        /** @var list<Product> $products */
        $products = $query->execute()->toArray();

        return $demand->records !== [] ? $this->sortByRecords($products, $demand->records) : $products;
    }

    /**
     * @param list<Product> $products
     * @param list<int> $records
     * @return list<Product>
     */
    private function sortByRecords(array $products, array $records): array
    {
        $positions = array_flip($records);
        usort($products, static fn(Product $a, Product $b): int => ($positions[$a->getUid()] ?? PHP_INT_MAX) <=> ($positions[$b->getUid()] ?? PHP_INT_MAX));

        return $products;
    }
}
