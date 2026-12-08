<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Application;

use Dvsa\Olcs\Transfer\Command\Application\UpdateInterim;

final class UpdateInterimTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'requested' => 'Y',
            'reason' => 'many reasons',
            'startDate' => '2018-01-02',
            'endDate' => '2018-05-30',
            'authHgvVehicles' => 4,
            'authLgvVehicles' => 5,
            'authTrailers' => 6,
            'operatingCentres' => 1,
            'vehicles' => 2,
            'status' => 'int_sts_requested',
            'action' => 'grant',
        ];

        $command = UpdateInterim::create($data);

        $this->assertSame('Y', $command->getRequested());
        $this->assertSame('many reasons', $command->getReason());
        $this->assertSame('2018-01-02', $command->getStartDate());
        $this->assertSame('2018-05-30', $command->getEndDate());
        $this->assertSame(4, $command->getAuthHgvVehicles());
        $this->assertSame(5, $command->getAuthLgvVehicles());
        $this->assertSame(6, $command->getAuthTrailers());
        $this->assertSame(1, $command->getOperatingCentres());
        $this->assertSame(2, $command->getVehicles());
        $this->assertSame('int_sts_requested', $command->getStatus());
        $this->assertSame('grant', $command->getAction());
    }
}
