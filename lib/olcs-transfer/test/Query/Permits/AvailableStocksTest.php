<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\Permits;

use Dvsa\Olcs\Transfer\Query\Permits\AvailableStocks;

/**
 * AvailableStocks test
 */
final class AvailableStocksTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $query = AvailableStocks::create(['irhpPermitType' => 1, 'year' => 2020]);

        $this->assertEquals(1, $query->getIrhpPermitType());
        $this->assertEquals(2020, $query->getYear());
    }
}
