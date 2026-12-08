<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\TransportManagerApplication;

use Dvsa\Olcs\Transfer\Command\TransportManagerApplication\UpdateDetails;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Command\TransportManagerApplication\UpdateDetails::class)]
final class UpdateDetailsTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 999,
            'version' => 888,
            'email' => 'unit_email',
            'placeOfBirth' => 'unit_placeOfBirth',
            'lgvAcquiredRightsReferenceNumber' => 'unit_lgvArRefNumber',
            'homeAddress' => 'unit_homeAddress',
            'workAddress' => 'unit_workAddress',
            'tmType' => 'unit_tmType',
            'isOwner' => 'unit_isOwner',
            'hoursMon' => 'unit_hoursMon',
            'hoursTue' => 'unit_hoursTue',
            'hoursWed' => 'unit_hoursWed',
            'hoursThu' => 'unit_hoursThu',
            'hoursFri' => 'unit_hoursFri',
            'hoursSat' => 'unit_hoursSat',
            'hoursSun' => 'unit_hoursSun',
            'hasOtherLicences' => 'has_other_licences',
            'hasOtherEmployment' => 'has_other_employment',
            'hasConvictions' => 'has_convictions',
            'hasPreviousLicences' => 'has_previous_licences',
            'hasUndertakenTraining' => 'Y',
            'additionalInfo' => 'unit_additionalInfo',
            'dob' => 'unit_dob',
            'submit' => 'unit_submit',
        ];

        $command = UpdateDetails::create($data);

        $this->assertSame(999, $command->getId());
        $this->assertSame(888, $command->getVersion());

        $this->assertSame('unit_email', $command->getEmail());
        $this->assertSame('unit_placeOfBirth', $command->getPlaceOfBirth());
        $this->assertSame('unit_lgvArRefNumber', $command->getLgvAcquiredRightsReferenceNumber());
        $this->assertSame('unit_homeAddress', $command->getHomeAddress());
        $this->assertSame('unit_workAddress', $command->getWorkAddress());
        $this->assertSame('unit_tmType', $command->getTmType());
        $this->assertSame('unit_isOwner', $command->getIsOwner());
        $this->assertSame('unit_hoursMon', $command->getHoursMon());
        $this->assertSame('unit_hoursTue', $command->getHoursTue());
        $this->assertSame('unit_hoursWed', $command->getHoursWed());
        $this->assertSame('unit_hoursThu', $command->getHoursThu());
        $this->assertSame('unit_hoursFri', $command->getHoursFri());
        $this->assertSame('unit_hoursSat', $command->getHoursSat());
        $this->assertSame('unit_hoursSun', $command->getHoursSun());
        $this->assertSame('has_other_licences', $command->getHasOtherLicences());
        $this->assertSame('has_other_employment', $command->getHasOtherEmployment());
        $this->assertSame('has_convictions', $command->getHasConvictions());
        $this->assertSame('has_previous_licences', $command->getHasPreviousLicences());
        $this->assertSame('Y', $command->getHasUndertakenTraining());
        $this->assertSame('unit_additionalInfo', $command->getAdditionalInfo());
        $this->assertSame('unit_dob', $command->getDob());
        $this->assertSame('unit_submit', $command->getSubmit());
    }
}
