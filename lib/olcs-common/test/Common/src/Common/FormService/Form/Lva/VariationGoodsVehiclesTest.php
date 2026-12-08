<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\FormService\Form\Lva\VariationGoodsVehicles;
use LmcRbacMvc\Service\AuthorizationService;
use Laminas\Form\FieldsetInterface;
use Common\FormService\Form\Lva\LicenceVariationVehicles;
use Common\Service\Helper\FormHelperService;
use Common\FormService\FormServiceManager;

/**
 * Variation Goods Vehicles Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class VariationGoodsVehiclesTest extends MockeryTestCase
{
    private VariationGoodsVehicles $sut;

    private FormHelperService&m\MockInterface $formHelper;

    private FormServiceManager&m\MockInterface $formService;

    #[\Override]
    protected function setUp(): void
    {
        $authService = m::mock(AuthorizationService::class);
        $sm = m::mock(\Laminas\ServiceManager\ServiceManager::class);
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);

        $this->formService = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();

        $this->sut = new VariationGoodsVehicles($this->formHelper, $authService, $this->formService);
    }

    public function testGetForm(): void
    {
        // Params
        $mockTable = m::mock(\Common\Service\Table\TableBuilder::class);
        $isCrudPressed = true;

        // Mocks
        $mockForm = m::mock(\Common\Form\Form::class);
        $mockTableElement = m::mock(\Laminas\Form\Fieldset::class);
        $mockValidator = m::mock();

        // Expectations
        $this->formHelper->expects('createForm')
            ->with('Lva\GoodsVehicles')
            ->andReturn($mockForm)
            ->shouldReceive('populateFormTable')
            ->with($mockTableElement, $mockTable)->once()->andReturnNull()
            ->shouldReceive('remove')
            ->once()
            ->with($mockForm, 'shareInfo')
            ->andReturnNull();

        $mockForm->expects('get')
            ->with('table')
            ->andReturn($mockTableElement);

        $formActions = m::mock(FieldsetInterface::class);
        $formActions->expects('has')->with('save')->andReturn(true);
        $formActions->shouldReceive('remove')->once()->with('save')->andReturnNull();
        $formActions->expects('has')->with('cancel')->andReturn(true);
        $formActions->shouldReceive('remove')->once()->with('cancel')->andReturnNull();
        $formActions->expects('has')->with('saveAndContinue')->andReturn(true);
        $formActions->shouldReceive('remove')->once()->with('saveAndContinue')->andReturnNull();

        $mockForm->shouldReceive('has')->with('form-actions')->times(3)->andReturn(true);
        $mockForm->shouldReceive('get')->with('form-actions')->times(3)->andReturn($formActions);

        // <<--- START SUT::alterForm

        $mockLicenceVariationVehicles = m::mock(LicenceVariationVehicles::class);
        $this->formService->setService('lva-licence-variation-vehicles', $mockLicenceVariationVehicles);

        $mockLicenceVariationVehicles->expects('alterForm')
            ->with($mockForm)
            ->andReturnNull();
        // <<--- END SUT::alterForm

        $form = $this->sut->getForm($mockTable, $isCrudPressed);

        $this->assertSame($mockForm, $form);
    }
}
