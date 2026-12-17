<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\FormService\Form\Lva\ApplicationGoodsVehicles;
use Common\FormService\Form\Lva\Application;
use Common\Service\Helper\FormHelperService;
use Common\FormService\FormServiceManager;

final class ApplicationGoodsVehiclesTest extends MockeryTestCase
{
    private ApplicationGoodsVehicles $sut;

    private FormHelperService&m\MockInterface $formHelper;

    private FormServiceManager&m\MockInterface $formService;

    #[\Override]
    protected function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);
        $authService = m::mock(\LmcRbacMvc\Service\AuthorizationService::class);
        $this->formService = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();

        $this->sut = new ApplicationGoodsVehicles($this->formHelper, $authService, $this->formService);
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

        // <<--- START SUT::alterForm
        $mockApplication = m::mock(Application::class);
        $this->formService->setService('lva-application', $mockApplication);

        $mockApplication->expects('alterForm')
            ->with($mockForm)
            ->andReturnNull();
        // <<--- END SUT::alterForm

        $form = $this->sut->getForm($mockTable, $isCrudPressed);

        $this->assertSame($mockForm, $form);
    }
}
