<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\IrhpApplication;

use Dvsa\Olcs\Transfer\Query\IrhpApplication\SelfserveIssuedPermitsSummary;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Query\IrhpApplication\SelfserveIssuedPermitsSummary::class)]
final class SelfserveIssuedPermitsSummaryTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $sut = SelfserveIssuedPermitsSummary::create(
            [
              'organisation' => 18,
            ]
        );
        $this->assertSame(18, $sut->getOrganisation());
        $this->assertSame(
            [
                'organisation' => 18,
            ],
            $sut->getArrayCopy()
        );
    }
}
