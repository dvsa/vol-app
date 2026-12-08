<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Laminas\Form\ElementInterface;
use Laminas\Form\Form;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\LicencePsvVehicles;
use LmcRbacMvc\Service\AuthorizationService;
use Common\FormService\FormServiceManager;
use Common\Service\Helper\FormHelperService;

/**
 * Licence Psv Vehicles Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class LicencePsvVehiclesTest extends MockeryTestCase
{
    private LicencePsvVehicles $sut;

    private FormServiceManager&m\MockInterface $fsm;

    private FormHelperService&m\MockInterface $formHelper;

    #[\Override]
    public function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class)->makePartial();
        $this->fsm = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();

        $this->sut = new LicencePsvVehicles($this->formHelper, m::mock(AuthorizationService::class));
    }

    public function testGetForm(): void
    {
        $mockLicenceVehicles = m::mock(LicencePsvVehicles::class);
        $this->fsm->setService('lva-licence-vehicles_psv', $mockLicenceVehicles);

        $formActions = m::mock(ElementInterface::class);
        $formActions->shouldAllowMockingMethod('has')->expects('has')->with('saveAndContinue')->andReturnNull();
        $formActions->shouldAllowMockingMethod('has')->expects('has')->with('cancel')->andReturnNull();
        $formActions->shouldAllowMockingMethod('get')->shouldReceive('get')
            ->with('save')
            ->andReturn(
                m::mock()
                ->shouldReceive('setAttribute')
                ->with('class', 'govuk-button')
                ->once()
                ->andReturnNull()
                ->getMock()
            )
            ->once()
            ->getMock();

        $mockForm = m::mock(Form::class);
        $mockForm->shouldReceive('has')->with('form-actions')->twice()->andReturn(true);
        $mockForm->shouldReceive('get')->with('form-actions')->times(3)->andReturn($formActions);

        $this->formHelper->expects('createForm')
            ->with('Lva\PsvVehicles')
            ->andReturn($mockForm)
            ->getMock();

        $this->sut->getForm();
    }
}
