<?php

declare(strict_types=1);

namespace Kist\Pdf\Middleware;

use Kist\Pdf\Service\PdfService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;

/**
 * "Page as PDF" (`?type=8080`): renders the normal page (page type 0, page cache included) and hands it to the
 * PdfService. Without an own page type the fingerprint of the delivery and of the import (kist:pdf:import, normal
 * page) is the same.
 */
final readonly class PdfMiddleware implements MiddlewareInterface
{
    public function __construct(
        private PdfService $pdfService,
        private ConnectionPool $connectionPool,
    ) {}

    #[\Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $routing = $request->getAttribute('routing');
        $site = $request->getAttribute('site');
        $language = $request->getAttribute('language');

        if (!$routing instanceof PageArguments || $routing->getPageType() !== PdfService::PAGE_TYPE
            || !$site instanceof Site || !$language instanceof SiteLanguage) {
            return $handler->handle($request);
        }

        $path = $request->getUri()->getPath();

        if ($this->isDisabled($routing->getPageId())) {
            return new RedirectResponse($path, 307);
        }

        // Further parameters (e.g. a filter) would change the page and overwrite its PDF. The query of the URL counts:
        // the router adds the route arguments (e.g. of the product detail view) to the query parameters.
        $query = [];
        parse_str($request->getUri()->getQuery(), $query);
        unset($query['type']);

        if ($query !== []) {
            return new RedirectResponse($path . '?type=' . PdfService::PAGE_TYPE, 307);
        }

        $pageRequest = $request
            ->withAttribute('routing', new PageArguments($routing->getPageId(), '0', $routing->getRouteArguments(), $routing->getStaticArguments()))
            ->withQueryParams(array_diff_key($request->getQueryParams(), ['type' => true]));

        return $this->pdfService->handle($pageRequest, $handler->handle($pageRequest), $site, $routing->getPageId(), $language->getLanguageId());
    }

    /**
     * PDF switched off for the page (field of ps14_site, label "Sticky bar: no PDF")
     */
    private function isDisabled(int $pageId): bool
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()->removeAll();

        return (int)$queryBuilder
            ->select('tx_site_disable_sticky_pdf')
            ->from('pages')
            ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($pageId, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchOne() === 1;
    }
}
