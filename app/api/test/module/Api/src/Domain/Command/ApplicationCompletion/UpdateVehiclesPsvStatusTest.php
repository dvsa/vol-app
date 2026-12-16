<?php

declare(strict_types=1);

/**
 * Update Vehicles Psv Status Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\Command\ApplicationCompletion;

use Dvsa\Olcs\Api\Domain\Command\ApplicationCompletion\UpdateVehiclesPsvStatus;

/**
 * Update Vehicles Psv Status Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class UpdateVehiclesPsvStatusTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $command = UpdateVehiclesPsvStatus::create(['id' => 111, 'foo' => 'bar']);

        $this->assertSame(111, $command->getId());
        $this->assertSame(['id' => 111], $command->getArrayCopy());
    }
}
