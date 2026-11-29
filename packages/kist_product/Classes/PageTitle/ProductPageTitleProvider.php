<?php

declare(strict_types=1);

namespace Kist\Product\PageTitle;

use TYPO3\CMS\Core\PageTitle\AbstractPageTitleProvider;

/**
 * Title of the detail view (SEO title or title of the product), config.pageTitleProviders.kistProduct
 */
final class ProductPageTitleProvider extends AbstractPageTitleProvider
{
    public function setTitle(string $title): void
    {
        $this->title = $title;
    }
}
