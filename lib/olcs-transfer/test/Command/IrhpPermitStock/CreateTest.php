<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\IrhpPermitStock;

use Dvsa\Olcs\Transfer\Command\IrhpPermitStock\Create;

/**
 * Create test
 */
final class CreateTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'irhpPermitType' => '1',
            'validFrom' => '2029-01-01',
            'validTo' => '2029-12-31',
            'initialStock' => 1400,
            'businessProcess' => 'app_business_process_apg',
            'applicationPathGroup' => 2,
            'periodNameKey' => 'this.is.a.key',
            'hiddenSs' => false,
            'permitCategory' => 'permit_cat_hors_contingent',
        ];

        $command = Create::create($data);

        $this->assertSame($data['validFrom'], $command->getValidFrom());
        $this->assertSame($data['validTo'], $command->getValidTo());
        $this->assertEquals($data['irhpPermitType'], $command->getIrhpPermitType());
        $this->assertEquals($data['initialStock'], $command->getInitialStock());
        $this->assertSame('emissions_cat_na', $command->getEmissionsCategory());
        $this->assertSame('app_business_process_apg', $command->getBusinessProcess());
        $this->assertSame(2, $command->getApplicationPathGroup());
        $this->assertSame('this.is.a.key', $command->getPeriodNameKey());
        $this->assertSame('permit_cat_hors_contingent', $command->getPermitCategory());
        $this->assertFalse($command->getHiddenSs());
    }

    public function testStructureWithEmissionsCategory(): void
    {
        $data = [
            'irhpPermitType' => '1',
            'validFrom' => '2029-01-01',
            'validTo' => '2029-12-31',
            'initialStock' => 1400,
            'emissionsCategory' => 'emissions_cat_euro5',
            'hiddenSs' => true,
            'permitCategory' => 'permit_cat_hors_contingent',
        ];

        $command = Create::create($data);

        $this->assertSame($data['validFrom'], $command->getValidFrom());
        $this->assertSame($data['validTo'], $command->getValidTo());
        $this->assertEquals($data['irhpPermitType'], $command->getIrhpPermitType());
        $this->assertEquals($data['initialStock'], $command->getInitialStock());
        $this->assertSame('permit_cat_hors_contingent', $command->getPermitCategory());
        $this->assertSame('emissions_cat_euro5', $command->getEmissionsCategory());
        $this->assertTrue($command->getHiddenSs());
    }
}
