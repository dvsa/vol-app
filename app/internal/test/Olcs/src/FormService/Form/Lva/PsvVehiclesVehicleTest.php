<?php

declare(strict_types=1);

/**
 * Psv Vehicles Vehicle Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace OlcsTest\FormService\Form\Lva;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\PsvVehiclesVehicle;

/**
 * Psv Vehicles Vehicle Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class PsvVehiclesVehicleTest extends MockeryTestCase
{
    private PsvVehiclesVehicle $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = new PsvVehiclesVehicle();
    }

    public function testAlterFormNoop(): void
    {
        $mockForm = m::mock();
        $this->assertNull($this->sut->alterForm($mockForm));
    }
}
