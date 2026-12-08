<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\FormService\Form\Lva\LicenceGoodsVehicles;
use LmcRbacMvc\Service\AuthorizationService;
use Common\FormService\Form\Lva\Licence;
use Common\FormService\Form\Lva\LicenceVariationVehicles;
use Common\Service\Helper\FormHelperService;
use Common\FormService\FormServiceManager;

/**
 * Licence Goods Vehicles Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class LicenceGoodsVehiclesTest extends MockeryTestCase
{
    private LicenceGoodsVehicles $sut;

    private FormHelperService&m\MockInterface $formHelper;

    private FormServiceManager&m\MockInterface $formService;

    #[\Override]
    protected function setUp(): void
    {
        $sm = m::mock(\Laminas\ServiceManager\ServiceManager::class);
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);
        $this->formService = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();
        $authService = m::mock(AuthorizationService::class);

        $this->sut = new LicenceGoodsVehicles($this->formHelper, $authService, $this->formService);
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
            ->with($mockTableElement, $mockTable)->once()->andReturnNull();

        $mockForm->expects('get')
            ->with('table')
            ->andReturn($mockTableElement);

        // <<--- START SUT::alterForm
        $mockLicence = m::mock(Licence::class);
        $this->formService->setService('lva-licence', $mockLicence);

        $mockLicenceVariationVehicles = m::mock(LicenceVariationVehicles::class);
        $this->formService->setService('lva-licence-variation-vehicles', $mockLicenceVariationVehicles);

        $mockLicence->expects('alterForm')
            ->with($mockForm)
            ->andReturnNull();

        $mockLicenceVariationVehicles->expects('alterForm')
            ->with($mockForm)
            ->andReturnNull();
        // <<--- END SUT::alterForm

        $form = $this->sut->getForm($mockTable, $isCrudPressed);

        $this->assertSame($mockForm, $form);
    }
}
