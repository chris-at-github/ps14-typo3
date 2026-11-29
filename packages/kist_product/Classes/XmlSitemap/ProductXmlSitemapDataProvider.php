<?php

declare(strict_types=1);

namespace Kist\Product\XmlSitemap;

use Kist\Product\Service\ProductLinkService;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Seo\XmlSitemap\RecordsXmlSitemapDataProvider;

/**
 * Sitemap of the products: detail view on the page of the main category of each product (products without detail
 * page are left out)
 */
final class ProductXmlSitemapDataProvider extends RecordsXmlSitemapDataProvider
{
    /**
     * @return array<int, array<string, mixed>>
     */
    #[\Override]
    public function getItems(): array
    {
        return array_values(array_filter(parent::getItems(), static fn(array $item): bool => ($item['loc'] ?? '') !== ''));
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    #[\Override]
    protected function defineUrl(array $data): array
    {
        $record = (array)$data['data'];
        // The detail view expects the uid of the default language (translation via overlay)
        $productUid = (int)($record['l10n_parent'] ?? 0) > 0 ? (int)$record['l10n_parent'] : (int)$record['uid'];
        $typolink = GeneralUtility::makeInstance(ProductLinkService::class)->getTypolinkConfiguration($productUid, (int)$record['master_category']);

        $data['loc'] = $typolink !== [] ? $this->cObj->createUrl($typolink + ['forceAbsoluteUrl' => 1]) : '';

        return $data;
    }
}
