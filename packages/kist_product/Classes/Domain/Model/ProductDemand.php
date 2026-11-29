<?php

declare(strict_types=1);

namespace Kist\Product\Domain\Model;

/**
 * Criteria of a product list (plugin settings and filter)
 */
final readonly class ProductDemand
{
    /**
     * @param list<int> $records uids of the default language, the result keeps their order
     * @param list<int> $categories products with one of these categories
     * @param list<list<int>> $filterCategories selected filter categories per group, products with all of them
     */
    public function __construct(
        public array $records = [],
        public int $productRange = 0,
        public array $categories = [],
        public array $filterCategories = [],
        public int $technology = 0,
        public bool $empty = false,
    ) {}
}
