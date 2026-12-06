<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Mockery as m;
use Common\FormService\Form\Lva\PsvVehicles;
use LmcRbacMvc\Service\AuthorizationService;

final class PsvVehiclesTest extends AbstractLvaFormServiceTestCase
{
    protected $classToTest = PsvVehicles::class;

    protected $formName = 'Lva\PsvVehicles';

    #[\Override]
    protected function setUp(): void
    {
        $authService = m::mock(AuthorizationService::class);
        $this->classArgs = [$authService];
        parent::setUp();
    }

    #[\Override]
    public function testGetForm(): void
    {
        $mockForm = m::mock(\Common\Form\Form::class);

        $this->formHelper->expects('createForm')
            ->with($this->formName)
            ->andReturn($mockForm)
            ->shouldReceive('remove')
            ->once()
            ->with($mockForm, 'shareInfo')
            ->andReturnNull();

        $form = $this->sut->getForm();

        $this->assertSame($mockForm, $form);
    }
}
