<?php

declare(strict_types=1);

namespace Kist\News\EventListener;

use GeorgRinger\News\Event\NewsDetailActionEvent;
use Kist\News\Domain\Model\News;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\MetaTag\MetaTagManagerRegistry;

/**
 * The detail page is "noindex" (no news selected); news with a detail page are indexed
 */
#[AsEventListener(identifier: 'kist-news/detail-robots')]
final readonly class NewsDetailListener
{
    public function __construct(
        private MetaTagManagerRegistry $metaTagManagerRegistry,
    ) {}

    public function __invoke(NewsDetailActionEvent $event): void
    {
        $news = $event->getAssignedValues()['newsItem'] ?? null;

        if ($news instanceof News && !$news->isNoDetail()) {
            $metaTagManager = $this->metaTagManagerRegistry->getManagerForProperty('robots');
            $metaTagManager->removeProperty('robots');
            $metaTagManager->addProperty('robots', 'index, follow');
        }
    }
}
