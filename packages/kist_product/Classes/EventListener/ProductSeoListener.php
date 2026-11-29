<?php

declare(strict_types=1);

namespace Kist\Product\EventListener;

use Kist\Product\Service\ProductLinkService;
use Kist\Product\Service\ProductRecordService;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\Event\ModifyHrefLangTagsEvent;
use TYPO3\CMS\Seo\Event\ModifyUrlForCanonicalTagEvent;

/**
 * Detail view: canonical on the page of the main category (a product is shown on the pages of all of its categories)
 * or the canonical URL of the product; hreflang only for these URLs, none with a canonical URL of the product
 */
final readonly class ProductSeoListener
{
    public function __construct(
        private ProductRecordService $productRecordService,
        private ProductLinkService $productLinkService,
    ) {}

    #[AsEventListener(identifier: 'kist-product/canonical')]
    public function setCanonical(ModifyUrlForCanonicalTagEvent $event): void
    {
        $request = $event->getRequest();
        $product = $this->productRecordService->getCurrentProduct($request);

        if ($product === null || (int)$product['no_index'] === 1) {
            return;
        }

        $url = (string)$product['canonical_url'] !== ''
            ? $this->createUrl($request, ['parameter' => (string)$product['canonical_url']])
            : $this->getDetailUrl($request, $product);

        if ($url !== '') {
            $event->setUrl($url);
        }
    }

    #[AsEventListener(identifier: 'kist-product/hreflang', after: 'typo3-seo/hreflangGenerator')]
    public function setHrefLangs(ModifyHrefLangTagsEvent $event): void
    {
        $request = $event->getRequest();
        $product = $this->productRecordService->getCurrentProduct($request);

        if ($product === null) {
            return;
        }

        $hrefLangs = [];
        $site = $request->getAttribute('site');

        if ((string)$product['canonical_url'] === '' && (int)$product['no_index'] === 0 && $site instanceof Site) {
            foreach ($site->getLanguages() as $language) {
                $url = $this->getDetailUrl($request, $product, $language->getLanguageId());

                // Only languages with a translation of the product (strict fallback: no link)
                if ($url !== '' && $this->hasTranslation($product, $language->getLanguageId())) {
                    $hrefLangs[$language->getHreflang()] = $url;
                }
            }

            if (count($hrefLangs) > 1) {
                $hrefLangs['x-default'] = reset($hrefLangs);
            }
        }

        // No hreflang if the current URL is not one of them (detail view on the page of another category)
        if (!in_array((string)$request->getUri(), $hrefLangs, true)) {
            $hrefLangs = [];
        }

        $event->setHrefLangs($hrefLangs);
    }

    /**
     * @param array<string, mixed> $product
     */
    private function getDetailUrl(ServerRequestInterface $request, array $product, ?int $languageId = null): string
    {
        $productUid = (int)($product['l10n_parent'] ?? 0) > 0 ? (int)$product['l10n_parent'] : (int)$product['uid'];
        $typolink = $this->productLinkService->getTypolinkConfiguration($productUid, (int)$product['master_category']);

        if ($typolink === []) {
            return '';
        }

        return $this->createUrl($request, $typolink + ($languageId !== null ? ['language' => $languageId] : []));
    }

    /**
     * @param array<string, mixed> $product
     */
    private function hasTranslation(array $product, int $languageId): bool
    {
        $productUid = (int)($product['l10n_parent'] ?? 0) > 0 ? (int)$product['l10n_parent'] : (int)$product['uid'];

        return $languageId === 0 || $this->productRecordService->hasTranslation($productUid, $languageId);
    }

    /**
     * @param array<string, mixed> $typolink
     */
    private function createUrl(ServerRequestInterface $request, array $typolink): string
    {
        $cObj = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $cObj->setRequest($request);

        return $cObj->createUrl($typolink + ['forceAbsoluteUrl' => 1]);
    }
}
