<?php

declare(strict_types=1);

namespace CommonTest\Common\Controller\Lva\Adapters;

use Common\Form\Form;
use Psr\Container\ContainerInterface;
use Laminas\Mvc\Controller\AbstractController;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\Controller\Lva\Adapters\LicenceLvaAdapter;
use Laminas\Form\FieldsetInterface;

final class LicenceLvaAdapterTest extends MockeryTestCase
{
    private LicenceLvaAdapter $sut;

    #[\Override]
    protected function setUp(): void
    {
        $container = m::mock(ContainerInterface::class);

        $controller = m::mock(AbstractController::class);

        $this->sut = new LicenceLvaAdapter($container);
        $this->sut->setController($controller);
    }

    public function testAlterForm(): void
    {
        $mockForm = m::mock(Form::class);

        $mockForm->expects('get')
            ->with('form-actions')
            ->andReturn(
                m::mock(FieldsetInterface::class)
                ->expects('remove')
                ->with('saveAndContinue')
                ->andReturnNull()
                ->getMock()
            );

        $this->assertNull($this->sut->alterForm($mockForm));
    }
}
