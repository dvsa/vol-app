<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\CommunityLic;

use Dvsa\Olcs\Transfer\Command\CommunityLic\EditSuspension;

/**
 * Edit suspension test
 */
final class EditSuspensionTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'communityLicenceId' => 3,
            'version' => 1,
            'id' => 2,
            'status' => 'foo',
            'startDate' => '2016-01-01',
            'endDate' => '2017-01-01',
            'reasons' => ['bar', 'cake']
        ];

        $command = EditSuspension::create($data);

        $this->assertSame(1, $command->getVersion());
        $this->assertSame(2, $command->getId());
        $this->assertSame(3, $command->getCommunityLicenceId());
        $this->assertSame('foo', $command->getStatus());
        $this->assertSame('2016-01-01', $command->getStartDate());
        $this->assertSame('2017-01-01', $command->getEndDate());
        $this->assertSame(['bar', 'cake'], $command->getReasons());
    }
}
