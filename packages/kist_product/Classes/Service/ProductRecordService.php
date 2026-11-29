<?php

declare(strict_types=1);

namespace Kist\Product\Service;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Routing\PageArguments;

/**
 * Product of the detail view of the current request (record of the current language) for breadcrumb, canonical and
 * hreflang
 */
final readonly class ProductRecordService
{
    private const string TABLE = 'tx_kistproduct_domain_model_product';

    public function __construct(
        private ConnectionPool $connectionPool,
        private Context $context,
        private PageRepository $pageRepository,
    ) {}

    public function getCurrentProductUid(ServerRequestInterface $request): int
    {
        $pageArguments = $request->getAttribute('routing');
        $arguments = $pageArguments instanceof PageArguments ? $pageArguments->getArguments() : [];

        return (int)($arguments[ProductLinkService::PLUGIN_NAMESPACE]['product'] ?? 0);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getCurrentProduct(ServerRequestInterface $request): ?array
    {
        $uid = $this->getCurrentProductUid($request);

        if ($uid === 0) {
            return null;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $row = $queryBuilder
            ->select('*')
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchAssociative();

        if ($row === false) {
            return null;
        }

        /** @var LanguageAspect $languageAspect */
        $languageAspect = $this->context->getAspect('language');

        return $this->pageRepository->getLanguageOverlay(self::TABLE, $row, $languageAspect);
    }

    public function hasTranslation(int $productUid, int $languageId): bool
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);

        return (int)$queryBuilder
            ->count('uid')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->eq('l10n_parent', $queryBuilder->createNamedParameter($productUid, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('sys_language_uid', $queryBuilder->createNamedParameter($languageId, Connection::PARAM_INT)),
            )
            ->executeQuery()
            ->fetchOne() > 0;
    }
}
