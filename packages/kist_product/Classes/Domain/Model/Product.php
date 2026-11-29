<?php

declare(strict_types=1);

namespace Kist\Product\Domain\Model;

use TYPO3\CMS\Extbase\Attribute\ORM\Lazy;
use TYPO3\CMS\Extbase\Domain\Model\FileReference;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;

/**
 * Product of the product catalog
 */
class Product extends AbstractEntity
{
    public const string LAYOUT_ACCESSORIES = 'accessories';
    public const string LAYOUT_CLEANING_MACHINES = 'cleaning-machines';

    protected string $title = '';
    protected string $subtitle = '';
    protected string $variantTitle = '';
    protected string $slug = '';
    protected string $layout = '';
    protected ?ProductCategory $masterCategory = null;

    /**
     * @var ObjectStorage<ProductCategory>
     */
    #[Lazy]
    protected ObjectStorage $categories;

    /**
     * @var ObjectStorage<FileReference>
     */
    protected ObjectStorage $images;

    /**
     * @var ObjectStorage<FileReference>
     */
    #[Lazy]
    protected ObjectStorage $media;

    protected ?FileReference $mediaPreview = null;

    /**
     * @var ObjectStorage<FileReference>
     */
    #[Lazy]
    protected ObjectStorage $technicalDrawings;

    protected string $shortDescription = '';
    protected string $longDescription = '';
    protected string $technicalData = '';
    protected ?FileReference $systemInstallationMedia = null;

    /**
     * @var ObjectStorage<Legend>
     */
    #[Lazy]
    protected ObjectStorage $systemInstallationLegend;

    /**
     * @var ObjectStorage<Feature>
     */
    #[Lazy]
    protected ObjectStorage $technicalFeatures;

    protected string $technicalFeaturesDescription = '';
    protected string $options = '';

    /**
     * @var ObjectStorage<Product>
     */
    #[Lazy]
    protected ObjectStorage $related;

    /**
     * @var ObjectStorage<KeyFact>
     */
    #[Lazy]
    protected ObjectStorage $keyFacts;

    /**
     * Uid of the technology page
     */
    protected int $technology = 0;

    protected ?Chart $chart = null;

    /**
     * @var ObjectStorage<ChartValue>
     */
    #[Lazy]
    protected ObjectStorage $chartValues;

    protected string $airConsumptionData = '';
    protected ?FileReference $airConsumptionMedia = null;
    protected string $metaDescription = '';
    protected string $seoTitle = '';
    protected string $canonicalUrl = '';
    protected bool $noIndex = false;
    protected bool $noFollow = false;
    protected string $ogTitle = '';
    protected string $ogDescription = '';
    protected ?FileReference $ogImage = null;
    protected string $twitterTitle = '';
    protected string $twitterDescription = '';
    protected ?FileReference $twitterImage = null;
    protected string $twitterCard = '';

    public function __construct()
    {
        $this->initializeObject();
    }

    public function initializeObject(): void
    {
        $this->categories = new ObjectStorage();
        $this->images = new ObjectStorage();
        $this->media = new ObjectStorage();
        $this->technicalDrawings = new ObjectStorage();
        $this->systemInstallationLegend = new ObjectStorage();
        $this->technicalFeatures = new ObjectStorage();
        $this->related = new ObjectStorage();
        $this->keyFacts = new ObjectStorage();
        $this->chartValues = new ObjectStorage();
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getSubtitle(): string
    {
        return $this->subtitle;
    }

    public function getVariantTitle(): string
    {
        return $this->variantTitle;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getLayout(): string
    {
        return $this->layout;
    }

    public function isLayoutAccessories(): bool
    {
        return $this->layout === self::LAYOUT_ACCESSORIES;
    }

    public function isLayoutCleaningMachines(): bool
    {
        return $this->layout === self::LAYOUT_CLEANING_MACHINES;
    }

    public function getMasterCategory(): ?ProductCategory
    {
        return $this->masterCategory;
    }

    /**
     * @return ObjectStorage<ProductCategory>
     */
    public function getCategories(): ObjectStorage
    {
        return $this->categories;
    }

    /**
     * @return ObjectStorage<FileReference>
     */
    public function getImages(): ObjectStorage
    {
        return $this->images;
    }

    /**
     * First image (cards)
     */
    public function getMasterImage(): ?FileReference
    {
        $this->images->rewind();
        $image = $this->images->current();

        return $image instanceof FileReference ? $image : null;
    }

    /**
     * @return ObjectStorage<FileReference>
     */
    public function getMedia(): ObjectStorage
    {
        return $this->media;
    }

    public function getMediaPreview(): ?FileReference
    {
        return $this->mediaPreview;
    }

    /**
     * @return ObjectStorage<FileReference>
     */
    public function getTechnicalDrawings(): ObjectStorage
    {
        return $this->technicalDrawings;
    }

    public function getShortDescription(): string
    {
        return $this->shortDescription;
    }

    public function getLongDescription(): string
    {
        return $this->longDescription;
    }

    public function getTechnicalData(): string
    {
        return $this->technicalData;
    }

    public function getSystemInstallationMedia(): ?FileReference
    {
        return $this->systemInstallationMedia;
    }

    /**
     * @return ObjectStorage<Legend>
     */
    public function getSystemInstallationLegend(): ObjectStorage
    {
        return $this->systemInstallationLegend;
    }

    /**
     * @return ObjectStorage<Feature>
     */
    public function getTechnicalFeatures(): ObjectStorage
    {
        return $this->technicalFeatures;
    }

    public function getTechnicalFeaturesDescription(): string
    {
        return $this->technicalFeaturesDescription;
    }

    public function getOptions(): string
    {
        return $this->options;
    }

    /**
     * @return ObjectStorage<Product>
     */
    public function getRelated(): ObjectStorage
    {
        return $this->related;
    }

    /**
     * @return ObjectStorage<KeyFact>
     */
    public function getKeyFacts(): ObjectStorage
    {
        return $this->keyFacts;
    }

    public function getTechnology(): int
    {
        return $this->technology;
    }

    public function getChart(): ?Chart
    {
        return $this->chart;
    }

    /**
     * @return ObjectStorage<ChartValue>
     */
    public function getChartValues(): ObjectStorage
    {
        return $this->chartValues;
    }

    public function getAirConsumptionData(): string
    {
        return $this->airConsumptionData;
    }

    public function getAirConsumptionMedia(): ?FileReference
    {
        return $this->airConsumptionMedia;
    }

    public function getMetaDescription(): string
    {
        return $this->metaDescription;
    }

    public function getSeoTitle(): string
    {
        return $this->seoTitle;
    }

    public function getCanonicalUrl(): string
    {
        return $this->canonicalUrl;
    }

    public function isNoIndex(): bool
    {
        return $this->noIndex;
    }

    public function isNoFollow(): bool
    {
        return $this->noFollow;
    }

    public function getOgTitle(): string
    {
        return $this->ogTitle;
    }

    public function getOgDescription(): string
    {
        return $this->ogDescription;
    }

    public function getOgImage(): ?FileReference
    {
        return $this->ogImage;
    }

    public function getTwitterTitle(): string
    {
        return $this->twitterTitle;
    }

    public function getTwitterDescription(): string
    {
        return $this->twitterDescription;
    }

    public function getTwitterImage(): ?FileReference
    {
        return $this->twitterImage;
    }

    public function getTwitterCard(): string
    {
        return $this->twitterCard;
    }
}
