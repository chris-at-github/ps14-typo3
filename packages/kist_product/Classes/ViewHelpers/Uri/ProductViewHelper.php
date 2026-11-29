<?php

declare(strict_types=1);

namespace Kist\Product\ViewHelpers\Uri;

use Kist\Product\Domain\Model\Product;
use Kist\Product\Domain\Model\ProductCategory;
use Kist\Product\Service\ProductLinkService;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Extbase\Mvc\RequestInterface;
use TYPO3\CMS\Extbase\Mvc\Web\Routing\UriBuilder;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * URI of the detail view of a product: on the page of the given category (e.g. the product range of the current
 * list), otherwise on the page of its main category. Empty without detail page.
 *
 * <kp:uri.product product="{product}" category="{settings.productRange}" />
 */
final class ProductViewHelper extends AbstractViewHelper
{
    public function __construct(
        private readonly UriBuilder $uriBuilder,
        private readonly ProductLinkService $productLinkService,
    ) {}

    public function initializeArguments(): void
    {
        $this->registerArgument('product', Product::class, 'Product', true);
        $this->registerArgument('category', 'mixed', 'Category (uid or object) whose page shows the detail view');
        $this->registerArgument('absolute', 'bool', 'Absolute URI', false, false);
    }

    public function render(): string
    {
        /** @var Product $product */
        $product = $this->arguments['product'];
        $category = $this->arguments['category'];
        $categoryUid = $category instanceof ProductCategory ? (int)$category->getUid() : (int)$category;
        $pageUid = $this->productLinkService->getDetailPageUid($categoryUid);

        if ($pageUid === 0) {
            $pageUid = $this->productLinkService->getDetailPageUidOfProduct((int)$product->getUid());
        }

        if ($pageUid === 0) {
            return '';
        }

        $request = $this->renderingContext->getAttribute(ServerRequestInterface::class);

        if ($request instanceof RequestInterface) {
            $this->uriBuilder->setRequest($request);
        }

        return $this->uriBuilder
            ->reset()
            ->setTargetPageUid($pageUid)
            ->setCreateAbsoluteUri((bool)$this->arguments['absolute'])
            ->uriFor('show', ['product' => $product], 'Product', 'KistProduct', 'Frontend');
    }
}
