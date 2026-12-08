<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\LicenceVehicle;

use Dvsa\Olcs\Transfer\Command\LicenceVehicle\CreateUnlicensedOperatorLicenceVehicle;

/**
 * CreateUnlicensedOperatorLicenceVehicle test
 */
final class CreateUnlicensedOperatorLicenceVehicleTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'organisation' => 69,
            'vrm' => 'ABC123',
            'platedWeight' => 895,
        ];

        $command = CreateUnlicensedOperatorLicenceVehicle::create($data);

        $this->assertSame(69, $command->getOrganisation());
        $this->assertSame('ABC123', $command->getVrm());
        $this->assertSame(895, $command->getPlatedWeight());
    }
}
