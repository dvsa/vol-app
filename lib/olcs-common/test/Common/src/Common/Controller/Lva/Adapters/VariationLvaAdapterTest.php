<?php

declare(strict_types=1);

namespace CommonTest\Common\Controller\Lva\Adapters;

use Common\Controller\Lva\Adapters\AbstractLvaAdapter;
use Psr\Container\ContainerInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\Controller\Lva\Adapters\VariationLvaAdapter;

final class VariationLvaAdapterTest extends MockeryTestCase
{
    protected $sut;

    protected $container;

    protected $controller;

    #[\Override]
    protected function setUp(): void
    {
        $this->container = m::mock(ContainerInterface::class);

        $this->controller = m::mock(\Laminas\Mvc\Controller\AbstractController::class);

        $this->sut = new VariationLvaAdapter($this->container);
        $this->sut->setController($this->controller);
    }

    public function testGetIdentifier(): void
    {
        $applicationAdapter = m::mock(AbstractLvaAdapter::class);

        $this->container->expects('get')->with('ApplicationLvaAdapter')->andReturn($applicationAdapter);

        $applicationAdapter->expects('setController')
            ->with($this->controller)
            ->andReturnNull()
            ->shouldReceive('getIdentifier')->withNoArgs()->once()
            ->andReturn(5);

        $this->assertEquals(5, $this->sut->getIdentifier());
    }
}
