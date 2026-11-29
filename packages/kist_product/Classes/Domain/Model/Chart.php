<?php

declare(strict_types=1);

namespace Kist\Product\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;

/**
 * Line chart (air consumption) with its axes and datasets
 */
class Chart extends AbstractEntity
{
    protected string $title = '';
    protected string $alternativeTitle = '';
    protected string $description = '';
    protected string $labelAxisX = '';
    protected string $unitAxisX = '';
    protected string $dataTypeAxisX = '';
    protected string $labelAxisY = '';
    protected string $unitAxisY = '';
    protected string $dataTypeAxisY = '';
    protected string $datasetTitle = '';

    /**
     * @var ObjectStorage<Dataset>
     */
    protected ObjectStorage $datasets;

    public function __construct()
    {
        $this->initializeObject();
    }

    public function initializeObject(): void
    {
        $this->datasets = new ObjectStorage();
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getAlternativeTitle(): string
    {
        return $this->alternativeTitle;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getLabelAxisX(): string
    {
        return $this->labelAxisX;
    }

    public function getUnitAxisX(): string
    {
        return $this->unitAxisX;
    }

    public function getDataTypeAxisX(): string
    {
        return $this->dataTypeAxisX;
    }

    public function getLabelAxisY(): string
    {
        return $this->labelAxisY;
    }

    public function getUnitAxisY(): string
    {
        return $this->unitAxisY;
    }

    public function getDataTypeAxisY(): string
    {
        return $this->dataTypeAxisY;
    }

    public function getDatasetTitle(): string
    {
        return $this->datasetTitle;
    }

    /**
     * @return ObjectStorage<Dataset>
     */
    public function getDatasets(): ObjectStorage
    {
        return $this->datasets;
    }
}
