<?php

declare(strict_types=1);

namespace Dvsa\Olcs\Api\Service\CompaniesHouse;

use Dvsa\Olcs\Api\Service\Toggle\ToggleService;
use Laminas\ServiceManager\Factory\FactoryInterface;
use Psr\Container\ContainerInterface;

final class CompaniesHousePeopleFactory implements FactoryInterface
{
    #[\Override]
    public function __invoke(
        ContainerInterface $container,
        $requestedName,
        ?array $options = null
    ): CompaniesHousePeople {
        return new CompaniesHousePeople($container->get(ToggleService::class));
    }
}
