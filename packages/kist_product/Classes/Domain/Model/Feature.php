<?php

declare(strict_types=1);

namespace Kist\Product\Domain\Model;

use TYPO3\CMS\Extbase\Domain\Model\FileReference;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

/**
 * Technical feature of a product with icon
 */
class Feature extends AbstractEntity
{
    protected string $title = '';
    protected string $description = '';
    protected ?FileReference $media = null;

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getMedia(): ?FileReference
    {
        return $this->media;
    }
}
