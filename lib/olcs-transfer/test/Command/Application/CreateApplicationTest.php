<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Application;

use Dvsa\Olcs\Transfer\Command\Application\CreateApplication;
use PHPUnit\Framework\TestCase;

/**
 * Create Application test
 */
final class CreateApplicationTest extends TestCase
{
    public function testStructure(): void
    {
        $operatorType = 'lcat_gv';
        $licenceType = 'ltyp_si';
        $vehicleType = 'app_veh_type_lgv';
        $lgvDeclarationConfirmation = '1';
        $niFlag = 'N';
        $receivedDate = '2021-04-01';
        $trafficArea = 'C';
        $organisation = '123';
        $appliedVia = 'applied_via_post';

        $data = [
            'operatorType' => $operatorType,
            'licenceType' => $licenceType,
            'vehicleType' => $vehicleType,
            'lgvDeclarationConfirmation' => $lgvDeclarationConfirmation,
            'niFlag' => $niFlag,
            'receivedDate' => $receivedDate,
            'trafficArea' => $trafficArea,
            'organisation' => $organisation,
            'appliedVia' => $appliedVia,
        ];

        $command = CreateApplication::create($data);

        $this->assertSame($operatorType, $command->getOperatorType());
        $this->assertSame($licenceType, $command->getLicenceType());
        $this->assertSame($vehicleType, $command->getVehicleType());
        $this->assertSame($lgvDeclarationConfirmation, $command->getLgvDeclarationConfirmation());
        $this->assertSame($niFlag, $command->getNiFlag());
        $this->assertSame($receivedDate, $command->getReceivedDate());
        $this->assertSame($trafficArea, $command->getTrafficArea());
        $this->assertSame($organisation, $command->getOrganisation());
        $this->assertSame($appliedVia, $command->getAppliedVia());
    }
}
