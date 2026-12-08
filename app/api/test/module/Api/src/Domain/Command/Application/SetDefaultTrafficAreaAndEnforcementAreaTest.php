<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Command\Application;

use Dvsa\Olcs\Api\Domain\Command\Application\SetDefaultTrafficAreaAndEnforcementArea;

/**
 * SetDefaultTrafficAreaAndEnforcementArea Test
 */
final class SetDefaultTrafficAreaAndEnforcementAreaTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 111,
            'operatingCentre' => 123,
            'postcode' => 'AB1 2CD',
        ];

        $command = SetDefaultTrafficAreaAndEnforcementArea::create($data);

        $this->assertSame(111, $command->getId());
        $this->assertSame(123, $command->getOperatingCentre());
        $this->assertSame('AB1 2CD', $command->getPostcode());

        $this->assertEquals($data, $command->getArrayCopy());
    }
}
