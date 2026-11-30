<?php

declare(strict_types=1);

namespace Kist\Pdf\Import;

/**
 * URL of a page that may have a PDF in TYPO3 v12: page, language, path and the product of a detail view
 */
final readonly class Candidate
{
    public function __construct(
        public int $pageId,
        public int $language,
        public string $path,
        public int $productId = 0,
    ) {}
}
