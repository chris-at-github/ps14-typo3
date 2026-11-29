<?php

declare(strict_types=1);

namespace Kist\Product\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

/**
 * Key fact of a product or of the content element "Key facts"
 */
class KeyFact extends AbstractEntity
{
    protected string $title = '';
    protected string $description = '';

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }
}
