<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\IrhpApplication;

use Dvsa\Olcs\Transfer\Query\IrhpApplication\AnswersSummary;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Query\IrhpApplication\AnswersSummary::class)]
final class AnswersSummaryTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $sut = AnswersSummary::create(
            [
                'id' => 1,
            ]
        );
        $this->assertSame(1, $sut->getId());
        $this->assertNull($sut->getIrhpPermitApplication());
        $this->assertNull($sut->getTranslateToWelsh());
        $this->assertSame(
            [
                'id' => 1,
                'irhpPermitApplication' => null,
                'translateToWelsh' => null,
            ],
            $sut->getArrayCopy()
        );
    }

    public function testStructureWithOptionalValues(): void
    {
        $sut = AnswersSummary::create(
            [
                'id' => 1,
                'irhpPermitApplication' => 100,
                'translateToWelsh' => 'Y',
            ]
        );
        $this->assertSame(1, $sut->getId());
        $this->assertSame(100, $sut->getIrhpPermitApplication());
        $this->assertSame('Y', $sut->getTranslateToWelsh());
        $this->assertSame(
            [
                'id' => 1,
                'irhpPermitApplication' => 100,
                'translateToWelsh' => 'Y',
            ],
            $sut->getArrayCopy()
        );
    }
}
