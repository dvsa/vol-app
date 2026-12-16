<?php

declare(strict_types=1);

namespace Dvsa\Olcs\CompaniesHouse\Service;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Psr\Container\ContainerInterface;

class PeopleLookupFactory implements FactoryInterface
{
    #[\Override]
    public function __invoke(ContainerInterface $container, $requestedName, ?array $options = null): PeopleLookup
    {
        return new PeopleLookup($container->get(InteractiveClient::class));
    }
}
