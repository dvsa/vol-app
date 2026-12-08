<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\IrhpPermitSector;

use Dvsa\Olcs\Transfer\Command\IrhpPermitSector\Update;

/**
 * Update test
 */
final class UpdateTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'sectors' => [['AU' => 200]],
        ];

        $command = Update::create($data);

        $this->assertEquals([['AU' => 200]], $command->getSectors());
    }
}
