<?php

declare(strict_types=1);

namespace Kist\Product\Service;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Attribute\AsAllowedCallable;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

/**
 * Detail page of a product: the page of its main category (sys_category.tx_kistproduct_page), which shows the product
 * list of this category and the detail view
 */
final class ProductLinkService implements SingletonInterface
{
    public const string PLUGIN_NAMESPACE = 'tx_kistproduct_frontend';

    private ?ContentObjectRenderer $cObj = null;

    /**
     * @var array<int, int> page uid by category uid
     */
    private array $pages = [];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    public function setContentObjectRenderer(ContentObjectRenderer $cObj): void
    {
        $this->cObj = $cObj;
    }

    public function getDetailPageUid(int $categoryUid): int
    {
        if ($categoryUid <= 0) {
            return 0;
        }

        if (!isset($this->pages[$categoryUid])) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_category');
            $this->pages[$categoryUid] = (int)$queryBuilder
                ->select('tx_kistproduct_page')
                ->from('sys_category')
                ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($categoryUid, Connection::PARAM_INT)))
                ->executeQuery()
                ->fetchOne();
        }

        return $this->pages[$categoryUid];
    }

    /**
     * Detail page via the main category of the product (record of the default language): independent of the language,
     * an untranslated category is no relation for Extbase with strict language fallback
     */
    public function getDetailPageUidOfProduct(int $productUid): int
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tx_kistproduct_domain_model_product');
        $masterCategory = (int)$queryBuilder
            ->select('master_category')
            ->from('tx_kistproduct_domain_model_product')
            ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($productUid, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchOne();

        return $this->getDetailPageUid($masterCategory);
    }

    /**
     * Arguments of the detail view, e.g. for "additionalParams" of a typolink
     */
    public function getAdditionalParams(int $productUid): string
    {
        return '&' . http_build_query([
            self::PLUGIN_NAMESPACE => [
                'controller' => 'Product',
                'action' => 'show',
                'product' => $productUid,
            ],
        ]);
    }

    /**
     * Typolink instructions of the detail view, empty without detail page
     *
     * @return array<string, mixed>
     */
    public function getTypolinkConfiguration(int $productUid, int $masterCategoryUid): array
    {
        $pageUid = $this->getDetailPageUid($masterCategoryUid);

        if ($pageUid === 0) {
            return [];
        }

        return [
            'parameter' => $pageUid,
            'additionalParams' => $this->getAdditionalParams($productUid),
        ];
    }

    /**
     * Page uid for "parameter" of the record links (config.recordLinks.entityProduct): the current record is the product
     *
     * @param array<string, mixed> $conf
     */
    #[AsAllowedCallable]
    public function renderDetailPageUid(string $content, array $conf, ServerRequestInterface $request): string
    {
        $pageUid = $this->getDetailPageUid((int)($this->cObj?->data['master_category'] ?? 0));

        return $pageUid > 0 ? (string)$pageUid : '';
    }
}
