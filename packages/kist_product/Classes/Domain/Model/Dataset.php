<?php

declare(strict_types=1);

namespace Kist\Product\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

/**
 * Dataset (line) of a chart, e.g. an operating pressure
 */
class Dataset extends AbstractEntity
{
    protected string $title = '';

    /**
     * Hex value without "#" (select items of the TCA)
     */
    protected string $color = '';

    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * CSS color, e.g. "#cc033d"
     */
    public function getColor(): string
    {
        return $this->color !== '' ? '#' . $this->color : '';
    }
}
