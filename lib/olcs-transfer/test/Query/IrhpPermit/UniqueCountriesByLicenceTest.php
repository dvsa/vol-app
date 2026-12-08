<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\IrhpPermit;

use Dvsa\Olcs\Transfer\Query\IrhpPermit\UniqueCountriesByLicence;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Query\IrhpPermit\UniqueCountriesByLicence::class)]
final class UniqueCountriesByLicenceTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $sut = UniqueCountriesByLicence::create(
            [
                'licence' => 7,
                'irhpPermitType' => 2,
            ]
        );
        $this->assertSame(7, $sut->getLicence());
        $this->assertSame(2, $sut->getIrhpPermitType());
        $this->assertNull($sut->getValidOnly());
        $this->assertSame([
            'licence' => 7,
            'irhpPermitType' => 2,
            'validOnly' => null,
        ], $sut->getArrayCopy());
    }

    public function testStructureOptional(): void
    {
        $sut = UniqueCountriesByLicence::create(
            [
                'licence' => 7,
                'irhpPermitType' => 2,
                'validOnly' => true,
            ]
        );
        $this->assertSame(7, $sut->getLicence());
        $this->assertSame(2, $sut->getIrhpPermitType());
        $this->assertSame(true, $sut->getValidOnly());
        $this->assertSame([
            'licence' => 7,
            'irhpPermitType' => 2,
            'validOnly' => true,
        ], $sut->getArrayCopy());
    }
}
