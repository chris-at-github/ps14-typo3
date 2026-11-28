<?php

declare(strict_types=1);

use Kist\Contact\Domain\Model\Contact;
use Kist\Contact\Domain\Model\Country;
use Kist\Contact\Domain\Model\Location;

return [
    Contact::class => [
        'tableName' => 'tt_address',
        'recordType' => 'contact',
        'properties' => [
            'locations' => [
                'fieldName' => 'tx_kistcontact_locations',
            ],
            'continent' => [
                'fieldName' => 'tx_kistcontact_continent',
            ],
            'countryCategory' => [
                'fieldName' => 'tx_kistcontact_country',
            ],
        ],
    ],
    Country::class => [
        'tableName' => 'sys_category',
        'properties' => [
            'zipRegex' => [
                'fieldName' => 'tx_kistcontact_zip_regex',
            ],
            'countryDescription' => [
                'fieldName' => 'tx_kistcontact_country_description',
            ],
        ],
    ],
    Location::class => [
        'tableName' => 'tx_kistcontact_domain_model_location',
    ],
];
