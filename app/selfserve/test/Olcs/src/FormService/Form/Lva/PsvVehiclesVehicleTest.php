<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Common\FormService\FormServiceManager;
use Laminas\Form\Form;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\PsvVehiclesVehicle;
use Common\Service\Helper\FormHelperService;

/**
 * Psv Vehicles Vehicle Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class PsvVehiclesVehicleTest extends MockeryTestCase
{
    private PsvVehiclesVehicle $sut;

    private FormServiceManager&m\MockInterface $fsm;

    private FormHelperService&m\MockInterface $formHelper;

    #[\Override]
    public function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);
        $this->fsm = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();

        $this->sut = new PsvVehiclesVehicle($this->formHelper, $this->fsm);
    }

    public function testAlterForm(): void
    {
        $mockForm = m::mock();
        $params = [];

        $mockVehiclesVehicle = m::mock(Form::class);
        $this->fsm->setService('lva-vehicles-vehicle', $mockVehiclesVehicle);

        $mockVehiclesVehicle->shouldAllowMockingMethod('alterForm')->shouldReceive('alterForm')
            ->once()
            ->with($mockForm)
            ->andReturnNull();

        $this->formHelper->shouldReceive('remove')
            ->once()
            ->with($mockForm, 'licence-vehicle->receivedDate')
            ->andReturnNull();

        $this->sut->alterForm($mockForm, $params);
    }
}
