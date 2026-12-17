<?php

declare(strict_types=1);

/**
 * Update Application Completion Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\Command\Application;

use Dvsa\Olcs\Api\Domain\Command\Application\ResetApplication;

/**
 * Update Application Completion Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ResetApplicationTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $command = ResetApplication::create(
            [
                'id' => 111,
                'foo' => 'bar',
                'operatorType' => 'op-type',
                'licenceType' => 'lic-type',
                'vehicleType' => 'veh-type',
                'lgvDeclarationConfirmation' => '1',
                'niFlag' => 'Y',
                'confirm' => true,
            ]
        );

        $this->assertSame(111, $command->getId());
        $this->assertSame('op-type', $command->getOperatorType());
        $this->assertSame('lic-type', $command->getLicenceType());
        $this->assertSame('veh-type', $command->getVehicleType());
        $this->assertSame('1', $command->getLgvDeclarationConfirmation());
        $this->assertSame('Y', $command->getNiFlag());
        $this->assertSame(true, $command->getConfirm());

        $this->assertSame(
            [
                'id' => 111,
                'operatorType' => 'op-type',
                'licenceType' => 'lic-type',
                'vehicleType' => 'veh-type',
                'lgvDeclarationConfirmation' => '1',
                'niFlag' => 'Y',
                'confirm' => true
            ],
            $command->getArrayCopy()
        );
    }
}
