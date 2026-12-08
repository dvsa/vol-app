<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\VehiclesVehicle;
use Common\Service\Helper\FormHelperService;

/**
 * Vehicles Vehicle Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class VehiclesVehicleTest extends MockeryTestCase
{
    private VehiclesVehicle $sut;

    private FormHelperService&m\MockInterface $formHelper;

    #[\Override]
    public function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);

        $this->sut = new VehiclesVehicle($this->formHelper);
    }

    public function testAlterForm(): void
    {
        $mockForm = m::mock();

        $this->formHelper->shouldReceive('remove')
            ->once()
            ->with($mockForm, 'licence-vehicle->specifiedDate')
            ->andReturnNull()
            ->shouldReceive('remove')
            ->once()
            ->with($mockForm, 'licence-vehicle->removalDate')
            ->andReturnNull()
            ->shouldReceive('remove')
            ->once()
            ->with($mockForm, 'licence-vehicle->discNo')
            ->andReturnNull();

        $this->sut->alterForm($mockForm);
    }
}
