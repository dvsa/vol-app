<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Common\Form\Form;
use Laminas\ServiceManager\ServiceLocatorInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\LicenceGoodsVehicles;
use LmcRbacMvc\Service\AuthorizationService;
use Laminas\Form\FieldsetInterface;
use Common\Service\Helper\FormHelperService;
use Common\FormService\FormServiceManager;

final class LicenceGoodsVehiclesTest extends MockeryTestCase
{
    private LicenceGoodsVehicles $sut;

    private FormHelperService&m\MockInterface $formHelper;

    private FormServiceManager&m\MockInterface $formService;

    private $sm;

    #[\Override]
    public function setUp(): void
    {
        $this->sm = $this->createStub(ServiceLocatorInterface::class);
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);
        $this->formService = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();

        $this->sut = new LicenceGoodsVehicles($this->formHelper, m::mock(AuthorizationService::class), $this->formService);
    }

    public function testGetForm(): void
    {
        // Params
        $mockTable = m::mock(\Common\Service\Table\TableBuilder::class);
        $isCrudPressed = true;

        // Mocks
        $mockForm = m::mock(Form::class);
        $mockTableElement = m::mock(\Laminas\Form\Fieldset::class);
        $mockValidator = m::mock();

        $this->sm->method('get')->willReturnMap([['oneRowInTablesRequired', $mockValidator]]);

        // Expectations
        $this->formHelper->expects('createForm')
            ->with('Lva\GoodsVehicles')
            ->andReturn($mockForm)
            ->shouldReceive('populateFormTable')
            ->with($mockTableElement, $mockTable)->once()->andReturnNull();

        $formActions = m::mock(FieldsetInterface::class);
        $formActions->expects('has')->with('saveAndContinue')->andReturn(true);
        $formActions->shouldReceive('remove')->once()->with('saveAndContinue')->andReturnNull();

        $mockForm->expects('has')->with('form-actions')->andReturn(true);
        $mockForm->expects('get')->with('form-actions')->andReturn($formActions);

        $mockForm->expects('get')->with('table')->andReturn($mockTableElement);

        // <<--- START SUT::alterForm
        $mockLicence = m::mock(Form::class);
        $this->formService->setService('lva-licence', $mockLicence);

        $mockLicenceVariationVehicles = m::mock(Form::class);
        $this->formService->setService('lva-licence-variation-vehicles', $mockLicenceVariationVehicles);

        $mockLicence->shouldAllowMockingMethod('alterForm')->expects('alterForm')
            ->with($mockForm)
            ->andReturnNull();

        $mockLicenceVariationVehicles->shouldAllowMockingMethod('alterForm')->expects('alterForm')
            ->with($mockForm)
            ->andReturnNull();
        // <<--- END SUT::alterForm

        $form = $this->sut->getForm($mockTable, $isCrudPressed);

        $this->assertSame($mockForm, $form);
    }
}
