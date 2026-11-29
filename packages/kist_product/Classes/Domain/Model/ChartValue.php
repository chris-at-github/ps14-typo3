<?php

declare(strict_types=1);

namespace Kist\Product\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

/**
 * Value of a chart at one point of the x axis: FlexForm with "valueAxisX" and one value per dataset ("dataset<uid>")
 */
class ChartValue extends AbstractEntity
{
    /**
     * Prefix of the FlexForm field of a dataset, followed by its uid in the default language: TYPO3 v14 rejects
     * numeric field names
     */
    public const string DATASET_FIELD_PREFIX = 'dataset';

    protected string $title = '';
    protected string $piFlexform = '';

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getPiFlexform(): string
    {
        return $this->piFlexform;
    }
}
