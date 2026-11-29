<?php

declare(strict_types=1);

namespace Kist\Product\DataProcessing;

use Kist\Product\Service\ProductRecordService;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;

/**
 * Adds the title of the product shown on the detail view as last item of the breadcrumb
 */
final readonly class BreadcrumbProcessor implements DataProcessorInterface
{
    public function __construct(
        private ProductRecordService $productRecordService,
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

        $product = $this->productRecordService->getCurrentProduct($cObj->getRequest());

        if ($product !== null) {
            $processedData['navigation'][] = [
                'title' => (string)$product['title'],
            ];
        }

        return $processedData;
    }
}
