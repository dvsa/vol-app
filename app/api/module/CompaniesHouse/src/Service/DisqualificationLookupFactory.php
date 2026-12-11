<?php

declare(strict_types=1);

namespace Dvsa\Olcs\CompaniesHouse\Service;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Psr\Container\ContainerInterface;

class DisqualificationLookupFactory implements FactoryInterface
{
    #[\Override]
    public function __invoke(
        ContainerInterface $container,
        $requestedName,
        ?array $options = null
    ): DisqualificationLookup {
        return new DisqualificationLookup($container->get(InteractiveClient::class));
    }
}
