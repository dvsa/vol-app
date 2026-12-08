<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Partial;

use Dvsa\Olcs\Transfer\Command\Partial\OperatingCentreEvidence;

/**
 * Operating Centre Evidence Partial test
 */
final class OperatingCentreEvidenceTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'aocId' => 69,
            'adPlacedIn' => 'foo',
            'adPlacedDate' => '2016-02-01'
        ];

        $command = OperatingCentreEvidence::create($data);

        $this->assertSame(69, $command->getAocId());
        $this->assertSame('foo', $command->getAdPlacedIn());
        $this->assertSame('2016-02-01', $command->getAdPlacedDate());
    }
}
