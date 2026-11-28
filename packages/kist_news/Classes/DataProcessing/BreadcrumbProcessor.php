<?php

declare(strict_types=1);

namespace Kist\News\DataProcessing;

use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;

/**
 * Adds the title of the news shown on the detail page as last item of the breadcrumb
 */
final readonly class BreadcrumbProcessor implements DataProcessorInterface
{
    private const string TABLE = 'tx_news_domain_model_news';

    public function __construct(
        private ConnectionPool $connectionPool,
        private Context $context,
        private PageRepository $pageRepository,
    ) {}

    /**
     * @param array<string, mixed> $contentObjectConfiguration
     * @param array<string, mixed> $processorConfiguration
     * @param array<string, mixed> $processedData
     * @return array<string, mixed>
     */
    public function process(ContentObjectRenderer $cObj, array $contentObjectConfiguration, array $processorConfiguration, array $processedData): array
    {
        if (!isset($processedData['navigation']) || !is_array($processedData['navigation'])) {
            return $processedData;
        }

        $pageArguments = $cObj->getRequest()->getAttribute('routing');
        $uid = $pageArguments instanceof PageArguments ? (int)($pageArguments->getArguments()['tx_news_pi1']['news'] ?? 0) : 0;

        if ($uid === 0) {
            return $processedData;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $row = $queryBuilder
            ->select('*')
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchAssociative();

        if ($row === false) {
            return $processedData;
        }

        /** @var LanguageAspect $languageAspect */
        $languageAspect = $this->context->getAspect('language');
        $row = $this->pageRepository->getLanguageOverlay(self::TABLE, $row, $languageAspect);

        if ($row !== null) {
            $processedData['navigation'][] = [
                'title' => (string)$row['title'],
            ];
        }

        return $processedData;
    }
}
