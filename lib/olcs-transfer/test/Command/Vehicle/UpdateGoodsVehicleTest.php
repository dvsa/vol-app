<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Vehicle;

use Dvsa\Olcs\Transfer\Command\Vehicle\UpdateGoodsVehicle;

/**
 * Update Goods Vehicle test
 */
final class UpdateGoodsVehicleTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 111,
            'version' => 2,
            'platedWeight' => 1000,
            'receivedDate' => '01/01/2017',
            'specifiedDate' => '02/01/2017',
            'seedDate' => '03/01/2017',
            'sentDate' => '04/01/2017',
            'removalDate' => '05/01/2017',
        ];

        $command = UpdateGoodsVehicle::create($data);

        $this->assertSame(111, $command->getId());
        $this->assertSame(2, $command->getVersion());
        $this->assertSame(1000, $command->getPlatedWeight());
        $this->assertSame('01/01/2017', $command->getReceivedDate());
        $this->assertSame('02/01/2017', $command->getSpecifiedDate());
        $this->assertSame('03/01/2017', $command->getSeedDate());
        $this->assertSame('04/01/2017', $command->getSentDate());
        $this->assertSame('05/01/2017', $command->getRemovalDate());
    }
}
