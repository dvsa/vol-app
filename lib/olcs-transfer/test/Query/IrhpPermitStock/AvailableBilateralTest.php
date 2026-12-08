<?php

namespace Dvsa\OlcsTest\Transfer\Query\IrhpPermitStock;

use Dvsa\Olcs\Transfer\Query\IrhpPermitStock\AvailableBilateral;

/**
 * Available Bilateral test
 */
final class AvailableBilateralTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'country' => 'NO',

        ];

        $command = AvailableBilateral::create($data);

        $this->assertSame($data['country'], $command->getCountry());
    }
}
