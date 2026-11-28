<?php

declare(strict_types=1);

namespace Kist\Contact\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

/**
 * Postal code area of a contact person
 */
class Location extends AbstractEntity
{
    protected string $zip = '';

    protected ?Country $country = null;

    public function getZip(): string
    {
        return $this->zip;
    }

    public function setZip(string $zip): void
    {
        $this->zip = $zip;
    }

    public function getCountry(): ?Country
    {
        return $this->country;
    }

    public function setCountry(?Country $country): void
    {
        $this->country = $country;
    }
}
