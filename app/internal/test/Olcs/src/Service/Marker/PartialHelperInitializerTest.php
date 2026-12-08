<?php

declare(strict_types=1);

namespace OlcsTest\Service\Marker;

use Psr\Container\ContainerInterface;
use Olcs\Service\Marker\PartialHelperInitializer;
use Laminas\View\HelperPluginManager;
use Laminas\View\Helper\Partial;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Service\Marker\AbstractMarker;

final class PartialHelperInitializerTest extends MockeryTestCase
{
    private $serviceLocator;

    private AbstractMarker&m\MockInterface $instance;

    private PartialHelperInitializer $sut;

    #[\Override]
    public function setUp(): void
    {
        $partial = m::mock(Partial::class);

        $helperPluginManager = m::mock(HelperPluginManager::class);
        $helperPluginManager->expects('get')
            ->with('partial')
            ->andReturn($partial);

        $parentServiceLocator = m::mock(ContainerInterface::class);
        $parentServiceLocator->expects('get')
            ->with('ViewHelperManager')
            ->andReturn($helperPluginManager);

        $this->serviceLocator = $parentServiceLocator;

        $this->instance = m::mock(AbstractMarker::class);
        $this->instance->shouldReceive('setPartialHelper')
            ->with($partial)
            ->once()
            ->andReturnNull();

        $this->sut = new PartialHelperInitializer();
    }

    public function testInvoke(): void
    {
        $this->assertSame(
            $this->instance,
            ($this->sut)($this->serviceLocator, $this->instance)
        );
    }
}
