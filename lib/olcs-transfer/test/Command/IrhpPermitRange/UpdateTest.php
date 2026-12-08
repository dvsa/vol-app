<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\IrhpPermitRange;

use Dvsa\Olcs\Transfer\Command\IrhpPermitRange\Update;

/**
 * Update test
 */
final class UpdateTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 100,
            'irhpPermitStock' => '1',
            'prefix' => 'UK',
            'fromNo' => 1,
            'toNo' => 2,
            'lostReplacement' => 1,
            'ssReserve' => 1,
            'countrys' => ['DE'],
        ];

        $command = Update::create($data);

        $this->assertSame($data['id'], $command->getId());
        $this->assertEquals($data['irhpPermitStock'], $command->getIrhpPermitStock());
        $this->assertSame('emissions_cat_na', $command->getEmissionsCategory());
        $this->assertSame($data['prefix'], $command->getPrefix());
        $this->assertSame($data['fromNo'], $command->getFromNo());
        $this->assertSame($data['toNo'], $command->getToNo());
        $this->assertSame($data['lostReplacement'], $command->getIsLostReplacement());
        $this->assertSame($data['ssReserve'], $command->getSsReserve());
        $this->assertSame($data['countrys'], $command->getRestrictedCountries());
        $this->assertNull($command->getJourney());
        $this->assertNull($command->getCabotage());
    }

    public function testStructureWithOptionalData(): void
    {
        $data = [
            'id' => 100,
            'irhpPermitStock' => '1',
            'prefix' => 'UK',
            'fromNo' => 1,
            'toNo' => 2,
            'lostReplacement' => 1,
            'ssReserve' => 1,
            'countrys' => ['DE'],
            'emissionsCategory' => 'emissions_cat_euro6',
            'journey' => 'journey_single',
            'cabotage' => 1,
        ];

        $command = Update::create($data);

        $this->assertSame($data['id'], $command->getId());
        $this->assertEquals($data['irhpPermitStock'], $command->getIrhpPermitStock());
        $this->assertSame('emissions_cat_euro6', $command->getEmissionsCategory());
        $this->assertSame($data['prefix'], $command->getPrefix());
        $this->assertSame($data['fromNo'], $command->getFromNo());
        $this->assertSame($data['toNo'], $command->getToNo());
        $this->assertSame($data['lostReplacement'], $command->getIsLostReplacement());
        $this->assertSame($data['ssReserve'], $command->getSsReserve());
        $this->assertSame($data['countrys'], $command->getRestrictedCountries());
        $this->assertSame($data['journey'], $command->getJourney());
        $this->assertSame($data['cabotage'], $command->getCabotage());
    }
}
