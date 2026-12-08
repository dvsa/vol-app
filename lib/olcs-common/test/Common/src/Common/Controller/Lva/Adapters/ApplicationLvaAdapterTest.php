<?php

declare(strict_types=1);

namespace CommonTest\Common\Controller\Lva\Adapters;

use Psr\Container\ContainerInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\Controller\Lva\Adapters\ApplicationLvaAdapter;
use Laminas\Mvc\Controller\AbstractController;

final class ApplicationLvaAdapterTest extends MockeryTestCase
{
    private ApplicationLvaAdapter $sut;

    private AbstractController&m\MockInterface $controller;

    #[\Override]
    protected function setUp(): void
    {

        $container = m::mock(ContainerInterface::class);
        $this->controller = m::mock(\Laminas\Mvc\Controller\AbstractController::class);
        $this->sut = new ApplicationLvaAdapter($container);
        $this->sut->setController($this->controller);
    }

    public function testAlterForm(): void
    {
        // This method should do nothing
        // So we don't really need expectations or assertions
        $mockForm = m::mock(\Laminas\Form\Form::class);
        $this->assertNull($this->sut->alterForm($mockForm));
    }

    public function testGetIdentifierThrowsException(): void
    {
        $this->expectException('\Exception');

        $id = null;

        $this->controller->shouldAllowMockingMethod('params')->expects('params')
            ->with('application')
            ->andReturn($id);

        $this->sut->getIdentifier();
    }

    public function testGetIdentifier(): void
    {
        $this->controller->shouldAllowMockingMethod('params')->expects('params')
            ->with('application')
            ->andReturn(6);

        $this->assertSame(6, $this->sut->getIdentifier());
    }
}
