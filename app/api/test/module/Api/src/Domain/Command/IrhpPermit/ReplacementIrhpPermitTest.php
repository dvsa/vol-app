<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Command\IrhpPermit;

use Dvsa\Olcs\Api\Domain\Command\IrhpPermit\ReplacementIrhpPermit;

/**
 * Close IRHP Permit Window Test
 */
final class ReplacementIrhpPermitTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $command = ReplacementIrhpPermit::create([
            'replaces' => 725,
            'irhpPermitRange' => 2,
            'permitNumber' => 2342
        ]);

        $this->assertSame(725, $command->getReplaces());
        $this->assertSame(2, $command->getIrhpPermitRange());
        $this->assertSame(2342, $command->getPermitNumber());
        $this->assertSame(
            [
                'replaces' => 725,
                'irhpPermitRange' => 2,
                'permitNumber' => 2342
            ],
            $command->getArrayCopy()
        );
    }
}
