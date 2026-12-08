<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Laminas\Form\Form;
use Mockery as m;
use Common\FormService\Form\Lva\VariationPsvVehicles;
use LmcRbacMvc\Service\AuthorizationService;
use Laminas\Form\FieldsetInterface;

/**
 * Variation Psv Vehicles Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class VariationPsvVehiclesTest extends AbstractLvaFormServiceTestCase
{
    protected $classToTest = VariationPsvVehicles::class;

    protected $formName = 'Lva\PsvVehicles';

    #[\Override]
    protected function setUp(): void
    {
        $this->classArgs = [m::mock(AuthorizationService::class)];
        parent::setUp();
    }

    public function testGetFormWithoutFormActions(): void
    {
        // Mocks
        $mockForm = m::mock(\Common\Form\Form::class);

        $mockForm->shouldReceive('has')->with('form-actions')->times(3)->andReturn(false);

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

    #[\Override]
    public function testGetForm(): void
    {
        $formActions = m::mock(FieldsetInterface::class);
        $formActions->expects('has')->with('save')->andReturn(true);
        $formActions->shouldReceive('remove')->once()->with('save')->andReturnNull();
        $formActions->expects('has')->with('cancel')->andReturn(true);
        $formActions->shouldReceive('remove')->once()->with('cancel')->andReturnNull();
        $formActions->expects('has')->with('saveAndContinue')->andReturn(true);
        $formActions->shouldReceive('remove')->once()->with('saveAndContinue')->andReturnNull();

        // Mocks
        $mockForm = m::mock(\Common\Form\Form::class);

        $mockForm->shouldReceive('has')->with('form-actions')->times(3)->andReturn(true);
        $mockForm->shouldReceive('get')->with('form-actions')->times(3)->andReturn($formActions);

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
