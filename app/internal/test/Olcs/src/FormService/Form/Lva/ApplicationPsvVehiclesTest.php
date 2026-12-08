<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Mockery as m;
use Olcs\FormService\Form\Lva\ApplicationPsvVehicles;
use LmcRbacMvc\Service\AuthorizationService;

/**
 * Application Psv Vehicles Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ApplicationPsvVehiclesTest extends AbstractLvaFormServiceTestCase
{
    protected $classToTest = ApplicationPsvVehicles::class;

    private string $formName = 'Lva\PsvVehicles';

    public function setUp(): void
    {
        $this->classArgs = [m::mock(AuthorizationService::class)];
        parent::setUp();
    }

    #[\Override]
    public function testGetForm(): void
    {
        $formActions = m::mock();
        $get = m::mock();
        $formActions->expects('get')->with('save')->andReturn($get);
        $get->shouldReceive('setLabel')
            ->once()
            ->with('internal.save.button')
            ->andReturnNull();

        // Mocks
        $mockForm = m::mock();

        $mockForm->expects('get')->with('form-actions')->andReturn($formActions);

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
