<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Application;

use Dvsa\Olcs\Transfer\Command\Application\UpdateTypeOfLicence;
use PHPUnit\Framework\TestCase;

/**
 * Update Type Of Licence test
 */
final class UpdateTypeOfLicenceTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $id = 111;
        $version = 2;
        $operatorType = 'lcat_gv';
        $licenceType = 'ltyp_sn';
        $vehicleType = 'app_veh_type_mixed';
        $lgvDeclarationConfirmation = '1';
        $niFlag = 'N';
        $confirm = false;

        $data = [
            'id' => $id,
            'version' => $version,
            'operatorType' => $operatorType,
            'licenceType' => $licenceType,
            'vehicleType' => $vehicleType,
            'lgvDeclarationConfirmation' => $lgvDeclarationConfirmation,
            'niFlag' => $niFlag,
            'confirm' => $confirm,
        ];

        $command = UpdateTypeOfLicence::create($data);

        $this->assertSame($id, $command->getId());
        $this->assertSame($version, $command->getVersion());
        $this->assertSame($operatorType, $command->getOperatorType());
        $this->assertSame($licenceType, $command->getLicenceType());
        $this->assertSame($vehicleType, $command->getVehicleType());
        $this->assertSame($lgvDeclarationConfirmation, $command->getLgvDeclarationConfirmation());
        $this->assertSame($niFlag, $command->getNiFlag());
        $this->assertSame($confirm, $command->getConfirm());
    }
}
