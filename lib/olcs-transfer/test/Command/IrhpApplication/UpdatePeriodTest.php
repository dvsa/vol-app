<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\IrhpApplication;

use Dvsa\Olcs\Transfer\Command\IrhpApplication\UpdatePeriod;

/**
 * Update Period test
 */
final class UpdatePeriodTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 22,
            'irhpPermitStock' => 2323
        ];

        $command = UpdatePeriod::create($data);

        $this->assertEquals(22, $command->getId());
        $this->assertEquals(2323, $command->getIrhpPermitStock());
    }
}
