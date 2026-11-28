<?php

declare(strict_types=1);

namespace Kist\Contact\Domain\Model;

use FriendsOfTYPO3\TtAddress\Domain\Model\Address;
use Ps14\Foundation\Domain\Model\Category;
use TYPO3\CMS\Extbase\Attribute\ORM\Lazy;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;

/**
 * Contact person (tt_address with record type "contact")
 */
class Contact extends Address
{
    /**
     * @var ObjectStorage<Location>
     */
    #[Lazy]
    protected ObjectStorage $locations;

    protected ?Category $continent = null;

    protected ?Country $countryCategory = null;

    public function __construct()
    {
        parent::__construct();
        $this->locations = new ObjectStorage();
    }

    /**
     * @return ObjectStorage<Location>
     */
    public function getLocations(): ObjectStorage
    {
        return $this->locations;
    }

    public function getContinent(): ?Category
    {
        return $this->continent;
    }

    public function setContinent(?Category $continent): void
    {
        $this->continent = $continent;
    }

    public function getCountryCategory(): ?Country
    {
        return $this->countryCategory;
    }

    public function setCountryCategory(?Country $countryCategory): void
    {
        $this->countryCategory = $countryCategory;
    }
}
