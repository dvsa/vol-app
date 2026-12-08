<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\IrhpPermit;

use Dvsa\Olcs\Transfer\Query\IrhpPermit\GetListByLicence;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Query\IrhpPermit\GetListByLicence::class)]
final class GetListByLicenceTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $sut = GetListByLicence::create(
            [
                'licence' => 7,
                'page' => 1,
                'limit' => 10,
            ]
        );
        $this->assertSame(7, $sut->getLicence());
        $this->assertSame(1, $sut->getPage());
        $this->assertSame(10, $sut->getLimit());
        $this->assertNull($sut->getIrhpPermitType());
        $this->assertNull($sut->getCountry());
        $this->assertNull($sut->getStatus());
        $this->assertNull($sut->getValidOnly());
        $this->assertEquals([
            'licence' => 7,
            'page' => 1,
            'limit' => 10,
            'irhpPermitType' => null,
            'country' => null,
            'status' => null,
            'validOnly' => null,
        ], $sut->getArrayCopy());
    }

    public function testStructureOptional(): void
    {
        $sut = GetListByLicence::create(
            [
                'licence' => 7,
                'irhpPermitType' => 2,
                'country' => 'DE',
                'page' => 1,
                'limit' => 10,
                'status' => 'permit_status',
                'validOnly' => true,
            ]
        );
        $this->assertSame(7, $sut->getLicence());
        $this->assertSame(1, $sut->getPage());
        $this->assertSame(10, $sut->getLimit());
        $this->assertSame(2, $sut->getIrhpPermitType());
        $this->assertSame('DE', $sut->getCountry());
        $this->assertSame('permit_status', $sut->getStatus());
        $this->assertSame(true, $sut->getValidOnly());
        $this->assertEquals([
            'licence' => 7,
            'irhpPermitType' => 2,
            'country' => 'DE',
            'page' => 1,
            'limit' => 10,
            'status' => 'permit_status',
            'validOnly' => true,
        ], $sut->getArrayCopy());
    }
}
