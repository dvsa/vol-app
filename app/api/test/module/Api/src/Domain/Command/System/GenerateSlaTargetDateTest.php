<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Command\System;

use Dvsa\Olcs\Api\Domain\Command\System\GenerateSlaTargetDate;

final class GenerateSlaTargetDateTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'pi' => 10,
            'submission' => 11,
            'proposeToRevoke' => 12,
            'statement' => 13,
        ];
        $command = GenerateSlaTargetDate::create($data);

        $this->assertSame($data['pi'], $command->getPi());
        $this->assertSame($data['submission'], $command->getSubmission());
        $this->assertSame($data['proposeToRevoke'], $command->getProposeToRevoke());
        $this->assertSame($data['statement'], $command->getStatement());
    }
}
