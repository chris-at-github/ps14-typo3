<?php

declare(strict_types=1);

namespace Kist\Product\Domain\Model;

use Ps14\Foundation\Domain\Model\Category;

/**
 * Category of the product catalog: a main category (product range) points to the page with its product list, which
 * also shows the detail view of the products of this category
 */
class ProductCategory extends Category
{
    protected int $page = 0;

    public function getPage(): int
    {
        return $this->page;
    }
}
