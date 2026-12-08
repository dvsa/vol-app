<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Publication;

use Dvsa\Olcs\Api\Service\Publication\Context\PluginManager as ContextPluginManager;
use Dvsa\Olcs\Api\Service\Publication\Process\PluginManager as ProcessPluginManager;
use Dvsa\Olcs\Api\Service\Publication\PublicationGenerator;
use Dvsa\Olcs\Api\Service\Publication\PublicationGeneratorFactory;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Psr\Container\ContainerInterface;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Service\Publication\PublicationGeneratorFactory::class)]
final class PublicationGeneratorFactoryTest extends MockeryTestCase
{
    public function testCanCreateServiceWithName(): void
    {
        /** @var  \Laminas\ServiceManager\ServiceLocatorInterface $mockSl */
        $mockSl = m::mock(ContainerInterface::class)
            ->shouldReceive('get')->times(3)
            ->andReturnUsing(
                function (string $class) {
                    $map = [
                        ContextPluginManager::class => m::mock(ContextPluginManager::class),
                        ProcessPluginManager::class => m::mock(ProcessPluginManager::class),
                        'config' => [
                            'publications' => [],
                        ]
                    ];

                    return $map[$class];
                }
            )
            ->getMock();

        $actual = new PublicationGeneratorFactory()->__invoke($mockSl, PublicationGenerator::class);

        $this->assertInstanceOf(PublicationGenerator::class, $actual);
    }
}
