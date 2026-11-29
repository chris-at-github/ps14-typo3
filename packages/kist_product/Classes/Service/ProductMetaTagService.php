<?php

declare(strict_types=1);

namespace Kist\Product\Service;

use Kist\Product\Domain\Model\Product;
use TYPO3\CMS\Core\Imaging\ImageManipulation\CropVariantCollection;
use TYPO3\CMS\Core\MetaTag\MetaTagManagerRegistry;
use TYPO3\CMS\Extbase\Domain\Model\FileReference;
use TYPO3\CMS\Extbase\Service\ImageService;

/**
 * Meta tags of the detail view: description, robots, Open Graph and X (Twitter)
 */
final readonly class ProductMetaTagService
{
    public function __construct(
        private MetaTagManagerRegistry $metaTagManagerRegistry,
        private ImageService $imageService,
    ) {}

    public function addMetaTags(Product $product): void
    {
        $title = $product->getSeoTitle() !== '' ? $product->getSeoTitle() : $product->getTitle();
        $description = $product->getMetaDescription();

        $this->addProperty('description', $description);
        $this->addProperty('robots', implode(', ', array_filter([
            $product->isNoIndex() ? 'noindex' : '',
            $product->isNoFollow() ? 'nofollow' : '',
        ])));

        $this->addProperty('og:title', $product->getOgTitle() !== '' ? $product->getOgTitle() : $title);
        $this->addProperty('og:description', $product->getOgDescription() !== '' ? $product->getOgDescription() : $description);
        $this->addProperty('og:image', $this->getImageUri($product->getOgImage(), 1200));

        $this->addProperty('twitter:title', $product->getTwitterTitle() !== '' ? $product->getTwitterTitle() : $title);
        $this->addProperty('twitter:description', $product->getTwitterDescription() !== '' ? $product->getTwitterDescription() : $description);
        $this->addProperty('twitter:image', $this->getImageUri($product->getTwitterImage(), 800));
        $this->addProperty('twitter:card', $product->getTwitterCard());
    }

    /**
     * Replaces the value of the page (e.g. description, og:image)
     */
    private function addProperty(string $property, string $content): void
    {
        if ($content !== '') {
            $this->metaTagManagerRegistry->getManagerForProperty($property)->addProperty($property, $content, [], true);
        }
    }

    private function getImageUri(?FileReference $image, int $maxWidth): string
    {
        if ($image === null) {
            return '';
        }

        $file = $image->getOriginalResource();
        $processedImage = $this->imageService->applyProcessingInstructions($file, [
            'maxWidth' => $maxWidth,
            'crop' => $file->getProperty('crop') !== null
                ? CropVariantCollection::create((string)$file->getProperty('crop'))->getCropArea('default')->makeAbsoluteBasedOnFile($file)
                : null,
        ]);

        return $this->imageService->getImageUri($processedImage, true);
    }
}
