<?php

declare(strict_types=1);

namespace Kist\Contact\Domain\Model;

use Ps14\Foundation\Domain\Model\Category;

/**
 * Country of the contact person search (sys_category below "contact-countries")
 */
class Country extends Category
{
    protected string $zipRegex = '';

    protected string $countryDescription = '';

    public function getZipRegex(): string
    {
        return $this->zipRegex;
    }

    public function setZipRegex(string $zipRegex): void
    {
        $this->zipRegex = $zipRegex;
    }

    public function getCountryDescription(): string
    {
        return $this->countryDescription;
    }

    public function setCountryDescription(string $countryDescription): void
    {
        $this->countryDescription = $countryDescription;
    }
}
