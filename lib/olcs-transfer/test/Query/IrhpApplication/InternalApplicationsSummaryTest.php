<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\IrhpApplication;

use Dvsa\Olcs\Transfer\Query\IrhpApplication\InternalApplicationsSummary;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Query\IrhpApplication\InternalApplicationsSummary::class)]
final class InternalApplicationsSummaryTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $sut = InternalApplicationsSummary::create(
            [
                'licence' => 14,
            ]
        );
        $this->assertSame(14, $sut->getLicence());
        $this->assertNull($sut->getStatus());
        $this->assertSame(
            [
                'licence' => 14,
                'status' => null,
            ],
            $sut->getArrayCopy()
        );
    }

    public function testStructureOptional(): void
    {
        $sut = InternalApplicationsSummary::create(
            [
                'licence' => 14,
                'status' => 'app_status',
            ]
        );
        $this->assertSame(14, $sut->getLicence());
        $this->assertSame('app_status', $sut->getStatus());
        $this->assertSame(
            [
                'licence' => 14,
                'status' => 'app_status',
            ],
            $sut->getArrayCopy()
        );
    }
}
