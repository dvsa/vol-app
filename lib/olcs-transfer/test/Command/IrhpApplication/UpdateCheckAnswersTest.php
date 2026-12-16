<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\IrhpApplication;

use Dvsa\Olcs\Transfer\Command\IrhpApplication\UpdateCheckAnswers;

/**
 * UpdateCheckAnswers test
 */
final class UpdateCheckAnswersTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $sut = UpdateCheckAnswers::create(
            [
                'id' => 1,
            ]
        );

        $this->assertSame(1, $sut->getId());
        $this->assertNull($sut->getIrhpPermitApplication());
        $this->assertSame(
            [
                'id' => 1,
                'irhpPermitApplication' => null,
            ],
            $sut->getArrayCopy()
        );
    }

    public function testStructureWithOptionalValues(): void
    {
        $sut = UpdateCheckAnswers::create(
            [
                'id' => 1,
                'irhpPermitApplication' => 100,
            ]
        );
        $this->assertSame(1, $sut->getId());
        $this->assertSame(100, $sut->getIrhpPermitApplication());
        $this->assertSame(
            [
                'id' => 1,
                'irhpPermitApplication' => 100,
            ],
            $sut->getArrayCopy()
        );
    }
}
