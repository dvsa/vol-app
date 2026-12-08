<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\IrhpApplication;

use Dvsa\Olcs\Transfer\Query\IrhpApplication\BilateralMetadata;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Query\IrhpApplication\BilateralMetadata::class)]
final class BilateralMetadataTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $irhpApplicationId = 30;

        $sut = BilateralMetadata::create(
            [
                'irhpApplication' => $irhpApplicationId,
            ]
        );
        $this->assertSame($irhpApplicationId, $sut->getIrhpApplication());
        $this->assertSame(
            [
                'irhpApplication' => $irhpApplicationId,
            ],
            $sut->getArrayCopy()
        );
    }
}
