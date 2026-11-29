<?php

declare(strict_types=1);

namespace Kist\Product\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

/**
 * Item of the legend of the system installation image of a product
 */
class Legend extends AbstractEntity
{
    protected string $title = '';

    public function getTitle(): string
    {
        return $this->title;
    }
}
