<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\TransportManagerApplication;

use Dvsa\Olcs\Transfer\Command\TransportManagerApplication\UpdateForResponsibilities;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Command\TransportManagerApplication\UpdateForResponsibilities::class)]
final class UpdateForResponsibilitiesTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 999,
            'version' => 888,
            'tmType' => 'unit_tmType',
            'isOwner' => 'unit_isOwner',
            'hasUndertakenTraining' => 'Y',
            'hoursMon' => 'unit_hoursMon',
            'hoursTue' => 'unit_hoursTue',
            'hoursWed' => 'unit_hoursWed',
            'hoursThu' => 'unit_hoursThu',
            'hoursFri' => 'unit_hoursFri',
            'hoursSat' => 'unit_hoursSat',
            'hoursSun' => 'unit_hoursSun',
            'additionalInformation' => 'unit_additionalInfo',
            'tmApplicationStatus' => 'unit_tmApplicationStatus',
        ];

        $command = UpdateForResponsibilities::create($data);

        $this->assertSame(999, $command->getId());
        $this->assertSame(888, $command->getVersion());

        $this->assertSame('unit_tmType', $command->getTmType());
        $this->assertSame('unit_isOwner', $command->getIsOwner());
        $this->assertSame('Y', $command->getHasUndertakenTraining());
        $this->assertSame('unit_hoursMon', $command->getHoursMon());
        $this->assertSame('unit_hoursTue', $command->getHoursTue());
        $this->assertSame('unit_hoursWed', $command->getHoursWed());
        $this->assertSame('unit_hoursThu', $command->getHoursThu());
        $this->assertSame('unit_hoursFri', $command->getHoursFri());
        $this->assertSame('unit_hoursSat', $command->getHoursSat());
        $this->assertSame('unit_hoursSun', $command->getHoursSun());
        $this->assertSame('unit_additionalInfo', $command->getAdditionalInformation());
        $this->assertSame('unit_tmApplicationStatus', $command->getTmApplicationStatus());
    }
}
