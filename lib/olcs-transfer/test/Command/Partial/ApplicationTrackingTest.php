<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Partial;

use Dvsa\Olcs\Transfer\Command\Partial\ApplicationTracking;

final class ApplicationTrackingTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 69,
            'version' => 1,
            'addressesStatus' => 2,
            'businessDetailsStatus' => 3,
            'businessTypeStatus' => 4,
            'communityLicencesStatus' => 5,
            'conditionsUndertakingsStatus' => 6,
            'convictionsPenaltiesStatus' => 7,
            'discsStatus' => 8,
            'financialEvidenceStatus' => 9,
            'financialHistoryStatus' => 10,
            'licenceHistoryStatus' => 11,
            'knowledgeExperienceStatus' => 12,
            'operatingCentresStatus' => 13,
            'peopleStatus' => 14,
            'safetyStatus' => 15,
            'taxiPhvStatus' => 16,
            'transportManagersStatus' => 17,
            'typeOfLicenceStatus' => 18,
            'declarationsInternalStatus' => 19,
            'vehiclesPsvStatus' => 20,
            'vehiclesStatus' => 21,
            'vehiclesSizeStatus' => 22,
            'psvOperateSmallStatus' => 23,
            'psvOperateLargeStatus' => 24,
            'psvSmallConditionsStatus' => 25,
            'psvOperateNoveltyStatus' => 26,
            'psvSmallPartWrittenStatus' => 27,
            'psvDocumentaryEvidenceSmallStatus' => 28,
            'psvDocumentaryEvidenceLargeStatus' => 29,
            'psvMainOccupationUndertakingsStatus' => 30,
        ];

        $command = ApplicationTracking::create($data);

        $this->assertSame(69, $command->getId());
        $this->assertSame(1, $command->getVersion());
        $this->assertSame(2, $command->getAddressesStatus());
        $this->assertSame(3, $command->getBusinessDetailsStatus());
        $this->assertSame(4, $command->getBusinessTypeStatus());
        $this->assertSame(5, $command->getCommunityLicencesStatus());
        $this->assertSame(6, $command->getConditionsUndertakingsStatus());
        $this->assertSame(7, $command->getConvictionsPenaltiesStatus());
        $this->assertSame(8, $command->getDiscsStatus());
        $this->assertSame(9, $command->getFinancialEvidenceStatus());
        $this->assertSame(10, $command->getFinancialHistoryStatus());
        $this->assertSame(11, $command->getLicenceHistoryStatus());
        $this->assertSame(12, $command->getKnowledgeExperienceStatus());
        $this->assertSame(13, $command->getOperatingCentresStatus());
        $this->assertSame(14, $command->getPeopleStatus());
        $this->assertSame(15, $command->getSafetyStatus());
        $this->assertSame(16, $command->getTaxiPhvStatus());
        $this->assertSame(17, $command->getTransportManagersStatus());
        $this->assertSame(18, $command->getTypeOfLicenceStatus());
        $this->assertSame(19, $command->getDeclarationsInternalStatus());
        $this->assertSame(20, $command->getVehiclesPsvStatus());
        $this->assertSame(21, $command->getVehiclesStatus());
        $this->assertEquals(22, $command->getVehiclesSizeStatus());
        $this->assertEquals(23, $command->getPsvOperateSmallStatus());
        $this->assertEquals(24, $command->getPsvOperateLargeStatus());
        $this->assertEquals(25, $command->getPsvSmallConditionsStatus());
        $this->assertEquals(26, $command->getPsvOperateNoveltyStatus());
        $this->assertEquals(27, $command->getPsvSmallPartWrittenStatus());
        $this->assertEquals(28, $command->getPsvDocumentaryEvidenceSmallStatus());
        $this->assertEquals(29, $command->getPsvDocumentaryEvidenceLargeStatus());
        $this->assertEquals(30, $command->getPsvMainOccupationUndertakingsStatus());
    }
}
