<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\IrhpCandidatePermit;

use Dvsa\Olcs\Transfer\Command\IrhpCandidatePermit\Update;

/**
 * Update test
 */
final class UpdateTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'irhpPermitRange' => 21,
            'id' => 4545,
        ];

        $command = Update::create($data);

        $this->assertEquals($data['irhpPermitRange'], $command->getIrhpPermitRange());
        $this->assertEquals($data['id'], $command->getId());
    }
}
