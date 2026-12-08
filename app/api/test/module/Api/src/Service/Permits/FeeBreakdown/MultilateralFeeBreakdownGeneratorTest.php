<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\FeeBreakdown;

use DateTime;
use DateTimeZone;
use Dvsa\Olcs\Api\Entity\Fee\Fee;
use Dvsa\Olcs\Api\Entity\Fee\FeeType;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;
use Dvsa\Olcs\Api\Service\Permits\FeeBreakdown\MultilateralFeeBreakdownGenerator;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;

/**
 * MultilateralFeeBreakdownGeneratorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class MultilateralFeeBreakdownGeneratorTest extends MockeryTestCase
{
    public function testGenerate(): void
    {
        $applicationFeeType = m::mock(FeeType::class);

        $issueFeePartialProdRef = 'PRODUCT_REFERENCE_MULTILATERAL_ISSUE_PARTIAL';
        $issueFeeFullProdRef = 'PRODUCT_REFERENCE_MULTILATERAL_ISSUE_FULL';

        $issueFeeTypePartial = m::mock(FeeType::class);
        $issueFeeTypePartial->expects('getProductReference')->withNoArgs()
            ->andReturn($issueFeePartialProdRef);

        $issueFeeTypeFull = m::mock(FeeType::class);
        $issueFeeTypeFull->expects('getProductReference')->withNoArgs()
            ->andReturn($issueFeeFullProdRef);

        $outstandingIssueFee1 = m::mock(Fee::class);
        $outstandingIssueFee1->expects('getFeeType')->withNoArgs()
            ->andReturn($issueFeeTypePartial);
        $outstandingIssueFee1->expects('getInvoicedDate')->with(true)
            ->andReturn(new DateTime('2019-06-01 13:14:26', new DateTimeZone('+0000')));

        $outstandingIssueFee2 = m::mock(Fee::class);
        $outstandingIssueFee2->expects('getFeeType')->withNoArgs()
            ->andReturn($issueFeeTypeFull);

        $outstandingIssueFees = [
            $outstandingIssueFee1,
            $outstandingIssueFee2,
        ];

        $irhpPermitApplication2019 = $this->createIrhpPermitApplicationMock(
            5,
            $this->createIrhpPermitStockMock(2019),
            $issueFeePartialProdRef
        );

        $irhpPermitApplication2020 = $this->createIrhpPermitApplicationMock(
            7,
            $this->createIrhpPermitStockMock(2020),
            $issueFeeFullProdRef
        );

        $irhpPermitApplication2021 = $this->createIrhpPermitApplicationMock(
            6,
            $this->createIrhpPermitStockMock(2021),
            $issueFeeFullProdRef
        );

        $irhpPermitApplication2022 = $this->createIrhpPermitApplicationMock(
            0,
            $this->createIrhpPermitStockMock(2022),
            $issueFeeFullProdRef
        );

        $irhpPermitApplications = [
            $irhpPermitApplication2019,
            $irhpPermitApplication2020,
            $irhpPermitApplication2021,
            $irhpPermitApplication2022,
        ];

        $partialFeePerPermit = 75;
        $fullFeePerPermit = 100;

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpApplication->expects('getIrhpPermitApplications')->withNoArgs()
            ->andReturn($irhpPermitApplications);
        $latestOutstandingApplicationFee = m::mock(Fee::class);
        $irhpApplication
            ->expects('getLatestOutstandingApplicationFee')
            ->withNoArgs()
            ->andReturn($latestOutstandingApplicationFee);
        $latestOutstandingApplicationFee->expects('getFeeType')->withNoArgs()
            ->andReturn($applicationFeeType);
        $irhpApplication->expects('getOutstandingIssueFees')->withNoArgs()
            ->andReturn($outstandingIssueFees);
        $irhpApplication->expects('getFeePerPermit')
            ->with($applicationFeeType, $issueFeeTypePartial)
            ->andReturn($partialFeePerPermit);
        $irhpApplication->shouldReceive('getFeePerPermit')
            ->with($applicationFeeType, $issueFeeTypeFull)->twice()
            ->andReturn($fullFeePerPermit);

        $expectedResult = [
            [
                'year' => '2019',
                'validFromTimestamp' => 1559394866,
                'validToTimestamp' => 1577836799,
                'feePerPermit' => 75,
                'numberOfPermits' => 5,
                'totalFee' => 375,
            ],
            [
                'year' => '2020',
                'validFromTimestamp' => 1577836800,
                'validToTimestamp' => 1609459199,
                'feePerPermit' => 100,
                'numberOfPermits' => 7,
                'totalFee' => 700,
            ],
            [
                'year' => '2021',
                'validFromTimestamp' => 1609459200,
                'validToTimestamp' => 1640995199,
                'feePerPermit' => 100,
                'numberOfPermits' => 6,
                'totalFee' => 600,
            ],
        ];

        $multilateralFeeBreakdownGenerator = new MultilateralFeeBreakdownGenerator();

        $this->assertSame(
            $expectedResult,
            $multilateralFeeBreakdownGenerator->generate($irhpApplication)
        );
    }

    private function createIrhpPermitApplicationMock(mixed $permitsRequired, mixed $irhpPermitStock, mixed $issueFeeProductReference): mixed
    {
        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication->shouldReceive('countPermitsRequired')->withNoArgs()
            ->andReturn($permitsRequired);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication
            ->shouldReceive('getIrhpPermitWindow')
            ->withNoArgs()
            ->zeroOrMoreTimes()
            ->andReturn($irhpPermitWindow);
        $irhpPermitWindow->shouldReceive('getIrhpPermitStock')->withNoArgs()
            ->andReturn($irhpPermitStock);
        $irhpPermitApplication->shouldReceive('getIssueFeeProductReference')
            ->andReturn($issueFeeProductReference);

        return $irhpPermitApplication;
    }

    private function createIrhpPermitStockMock(mixed $year): mixed
    {
        $dateTimeZone = new DateTimeZone('+0000');

        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitStock->shouldReceive('getValidFrom')->with(true)
            ->andReturn(new DateTime($year . '-01-01 00:00:00', $dateTimeZone));
        $irhpPermitStock->shouldReceive('getValidTo')->with(true)
            ->andReturn(new DateTime($year . '-12-31 23:59:59', $dateTimeZone));

        return $irhpPermitStock;
    }
}
