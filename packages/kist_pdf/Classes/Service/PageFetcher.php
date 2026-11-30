<?php

declare(strict_types=1);

namespace Kist\Pdf\Service;

use TYPO3\CMS\Core\Http\RequestFactory;

/**
 * Fetches pages over HTTP for the import (fingerprint of the v14 page, hash check against v12). Never requests
 * `type=8080`: on v12 that could start a paid generation.
 */
final readonly class PageFetcher
{
    public function __construct(
        private RequestFactory $requestFactory,
    ) {}

    /**
     * @param array<string, string> $headers additional headers, e.g. the basic auth of the own site
     * @return array{status: int, html: string}
     */
    public function fetch(string $url, array $headers = []): array
    {
        if (preg_match('/[?&]type=8080\b/', $url) === 1) {
            throw new \InvalidArgumentException('Pages are never fetched as PDF: ' . $url, 1764460301);
        }

        try {
            $response = $this->requestFactory->request($url, 'GET', [
                'timeout' => 30,
                'http_errors' => false,
                'allow_redirects' => false,
                'headers' => ['User-Agent' => 'kist-pdf-import'] + $headers,
            ]);
        } catch (\Throwable) {
            return ['status' => 0, 'html' => ''];
        }

        return ['status' => $response->getStatusCode(), 'html' => (string)$response->getBody()];
    }
}
