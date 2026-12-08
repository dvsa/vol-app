<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Application;

use Dvsa\Olcs\Transfer\Command\Application\Overview;

/**
 * Overview test
 */
final class OverviewTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 111,
            'version' => 222,
            'leadTcArea' => 'B',
            'receivedDate' => '2015-06-10',
            'targetCompletionDate' => '2016-01-02',
            'overrideOppositionDate' => 'N',
            'applicationReferredToPi' => 'N',
            'tracking' => [
                'id' => 333,
                'version' => 444,
                'addressesStatus' => 2,
            ],
        ];

        $command = Overview::create($data);

        $this->assertSame(111, $command->getId());
        $this->assertSame(222, $command->getVersion());
        $this->assertSame('B', $command->getLeadTcArea());
        $this->assertSame('2015-06-10', $command->getReceivedDate());
        $this->assertSame('2016-01-02', $command->getTargetCompletionDate());
        $this->assertSame('N', $command->getOverrideOppositionDate());
        $this->assertSame('N', $command->getApplicationReferredToPi());
        $this->assertSame(
            [
                'id' => 333,
                'version' => 444,
                'addressesStatus' => 2,
            ],
            $command->getTracking()
        );
    }
}
