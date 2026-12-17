<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\System;

use Dvsa\Olcs\Transfer\Command\System\CreateFinancialStandingRate as Sut;

/**
 * Create Financial Standing Rate test
 */
final class CreateFinancialStandingRateTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'goodsOrPsv' => 'lcat_gv',
            'licenceType' => 'ltyp_sn',
            'vehicleType' => 'fin_sta_veh_typ_lgv',
            'firstVehicleRate' => '1234.56',
            'additionalVehicleRate' => '345.67',
            'effectiveFrom' => '2015-06-18',
        ];

        $command = Sut::create($data);

        $this->assertSame('lcat_gv', $command->getGoodsOrPsv());
        $this->assertSame('ltyp_sn', $command->getLicenceType());
        $this->assertSame('fin_sta_veh_typ_lgv', $command->getVehicleType());
        $this->assertSame('1234.56', $command->getFirstVehicleRate());
        $this->assertSame('345.67', $command->getAdditionalVehicleRate());
        $this->assertSame('2015-06-18', $command->getEffectiveFrom());
    }
}
