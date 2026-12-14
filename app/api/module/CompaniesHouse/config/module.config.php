<?php

use Dvsa\Olcs\CompaniesHouse\Service\Client;
use Dvsa\Olcs\CompaniesHouse\Service\ClientFactory;
use Dvsa\Olcs\CompaniesHouse\Service\DisqualificationLookup;
use Dvsa\Olcs\CompaniesHouse\Service\DisqualificationLookupFactory;
use Dvsa\Olcs\CompaniesHouse\Service\InteractiveClient;
use Dvsa\Olcs\CompaniesHouse\Service\PeopleLookup;
use Dvsa\Olcs\CompaniesHouse\Service\PeopleLookupFactory;

return [
    'companies_house' => [
        'http' => [
            'sslcapath' => '/etc/ssl/certs',
            'sslverifypeer' => true,
        ],
        'auth' => [
            'username' => 'changeme',
            'password' => '',
        ],
        'client' => [
            'baseuri' => 'https://api.companieshouse.gov.uk/',
        ],
        'interactive' => [
            'auth' => [
                'username' => '',
            ],
            'rate_limit' => 0,
            'timeout' => 5,
        ],
    ],
    'service_manager' => [
        'factories' => [
            Client::class => ClientFactory::class,
            InteractiveClient::class => ClientFactory::class,
            DisqualificationLookup::class => DisqualificationLookupFactory::class,
            PeopleLookup::class => PeopleLookupFactory::class,
        ],
    ],
];
