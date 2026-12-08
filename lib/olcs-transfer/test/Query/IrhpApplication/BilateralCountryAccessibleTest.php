<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\IrhpApplication;

use Dvsa\Olcs\Transfer\Query\IrhpApplication\BilateralCountryAccessible;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Query\IrhpApplication\BilateralCountryAccessible::class)]
final class BilateralCountryAccessibleTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $id = 25;
        $country = 'DE';

        $sut = BilateralCountryAccessible::create(
            [
                'id' => $id,
                'country' => $country,
            ]
        );
        $this->assertSame($id, $sut->getId());
        $this->assertSame($country, $sut->getCountry());
        $this->assertSame(
            [
                'id' => $id,
                'country' => $country,
            ],
            $sut->getArrayCopy()
        );
    }
}
