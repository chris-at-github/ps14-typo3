<?php

declare(strict_types=1);

namespace Kist\Product\Controller;

use Kist\Product\Domain\Model\Product;
use Kist\Product\Domain\Model\ProductDemand;
use Kist\Product\Domain\Repository\ProductRepository;
use Kist\Product\PageTitle\ProductPageTitleProvider;
use Kist\Product\Service\FilterService;
use Kist\Product\Service\LineChartDataProvider;
use Kist\Product\Service\ProductMetaTagService;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

/**
 * Product list with category filter and detail view (plugin "Frontend"), teaser of products (plugin "Teaser")
 */
final class ProductController extends ActionController
{
    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly FilterService $filterService,
        private readonly LineChartDataProvider $lineChartDataProvider,
        private readonly ProductMetaTagService $productMetaTagService,
        private readonly ProductPageTitleProvider $pageTitleProvider,
        private readonly PageRepository $pageRepository,
    ) {}

    public function listingAction(): ResponseInterface
    {
        // Detail links on the page of the stored product range, also with the source "records" (as in v12)
        $linkCategory = (int)($this->settings['productRange'] ?? 0);

        // Product range only with the source "categories" (a stored value is ignored with "records")
        if (($this->settings['source'] ?? '') === 'records') {
            unset($this->settings['productRange']);
        }

        $record = $this->getContentRecord();
        $filter = $this->filterService->get($this->request, $record, $this->settings);
        $demand = new ProductDemand(
            records: GeneralUtility::intExplode(',', (string)($this->settings['records'] ?? ''), true),
            productRange: (int)($this->settings['productRange'] ?? 0),
            filterCategories: $filter['categories'],
        );

        $this->view->assignMultiple([
            'products' => $this->productRepository->findByDemand($demand),
            'record' => $record,
            'linkCategory' => $linkCategory,
            'filter' => $filter['view'],
            'settings' => $this->settings,
            'individualProduct' => $this->getIndividualProduct(),
        ]);

        return $this->htmlResponse();
    }

    public function showAction(Product $product): ResponseInterface
    {
        $this->pageTitleProvider->setTitle($product->getSeoTitle() !== '' ? $product->getSeoTitle() : $product->getTitle());
        $this->productMetaTagService->addMetaTags($product);

        // No box "individual product" in the related products
        $this->settings['hideIndividualProduct'] = 1;
        $chart = null;

        if ($product->getChart() !== null) {
            // PDF: chart without animation, drawn immediately
            $isPdf = (int)($this->request->getQueryParams()['pdf'] ?? 0) === 1;
            $this->settings['chart'] = [
                'autoUpdate' => $isPdf,
                'animationDelay' => $isPdf ? 0 : 45,
            ];
            $chart = $this->lineChartDataProvider->provide($product->getChart(), $product->getChartValues());
        }

        $this->view->assignMultiple([
            'product' => $product,
            'chart' => $chart,
            'record' => $this->getContentRecord(),
            'settings' => $this->settings,
        ]);

        return $this->htmlResponse();
    }

    public function teaserAction(): ResponseInterface
    {
        $source = (string)($this->settings['source'] ?? '');
        $demand = match ($source) {
            'technology' => new ProductDemand(technology: (int)($this->settings['technology'] ?? 0)),
            'categories' => new ProductDemand(categories: GeneralUtility::intExplode(',', (string)($this->settings['categories'] ?? ''), true)),
            'records' => new ProductDemand(records: GeneralUtility::intExplode(',', (string)($this->settings['records'] ?? ''), true)),
            // The relation "applications" of v12 had no data and was not migrated
            default => new ProductDemand(empty: true),
        };

        $this->settings['hideIndividualProduct'] = 1;

        $this->view->assignMultiple([
            'products' => $this->productRepository->findByDemand($demand),
            'record' => $this->getContentRecord(),
            'settings' => $this->settings,
        ]);

        return $this->htmlResponse();
    }

    /**
     * @return array<string, mixed>
     */
    private function getContentRecord(): array
    {
        $contentObject = $this->request->getAttribute('currentContentObject');

        return $contentObject instanceof ContentObjectRenderer ? $contentObject->data : [];
    }

    /**
     * Page "individual product" (site setting pages.individualProduct): last card of the product lists
     *
     * @return array<string, mixed>|null
     */
    private function getIndividualProduct(): ?array
    {
        if ((int)($this->settings['hideIndividualProduct'] ?? 0) === 1) {
            return null;
        }

        $site = $this->request->getAttribute('site');
        $pageUid = $site instanceof Site ? (int)$site->getSettings()->get('pages.individualProduct', 0) : 0;
        $page = $pageUid > 0 ? $this->pageRepository->getPage($pageUid) : [];

        return $page !== [] ? $page : null;
    }
}
