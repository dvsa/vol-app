<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\Permits;

use Dvsa\Olcs\Transfer\Query\Permits\EmissionsByYear;

/**
 * Emissions By Year test
 */
final class EmissionsByYearTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $query = EmissionsByYear::create(['irhpPermitType' => 1, 'year' => 3000]);

        $this->assertEquals(1, $query->getIrhpPermitType());
        $this->assertEquals(3000, $query->getYear());
    }
}
