<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\IrhpApplication;

use Dvsa\Olcs\Api\Domain\Exception\ForbiddenException;
use Dvsa\Olcs\Api\Domain\QueryHandler\IrhpApplication\FeePerPermit;
use Dvsa\Olcs\Api\Domain\Repository\FeeType as FeeTypeRepo;
use Dvsa\Olcs\Api\Domain\Repository\IrhpApplication as IrhpApplicationRepo;
use Dvsa\Olcs\Api\Entity\Fee\FeeType;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitType;
use Dvsa\Olcs\Transfer\Query\IrhpApplication\FeePerPermit as FeePerPermitQry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;

final class FeePerPermitTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new FeePerPermit();

        $this->mockRepo('IrhpApplication', IrhpApplicationRepo::class);
        $this->mockRepo('FeeType', FeeTypeRepo::class);

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestHandleQuerySupportedPermitType')]
    public function testHandleQuerySupportedPermitType(mixed $permitTypeId): void
    {
        $applicationFeeProdRef = 'APPLICATION_FEE_PROD_REF';

        $irhpPermitApplication2019Id = 7;
        $issueFee2019ProdRef = 'ISSUE_FEE_2019_PROD_REF';
        $feePerPermit2019 = 103;

        $irhpPermitApplication2020Id = 10;
        $issueFee2020ProdRef = 'ISSUE_FEE_2020_PROD_REF';
        $feePerPermit2020 = 133;

        $irhpPermitApplication2019 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication2019->expects('getId')->withNoArgs()
            ->andReturn($irhpPermitApplication2019Id);
        $irhpPermitApplication2019->expects('getIssueFeeProductReference')->withNoArgs()
            ->andReturn($issueFee2019ProdRef);

        $irhpPermitApplication2020 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication2020->expects('getId')->withNoArgs()
            ->andReturn($irhpPermitApplication2020Id);
        $irhpPermitApplication2020->expects('getIssueFeeProductReference')->withNoArgs()
            ->andReturn($issueFee2020ProdRef);

        $irhpPermitApplications = [$irhpPermitApplication2019, $irhpPermitApplication2020];

        $applicationFeeType = m::mock(FeeType::class);
        $issueFeeType2019 = m::mock(FeeType::class);
        $issueFeeType2020 = m::mock(FeeType::class);

        $this->repoMap['FeeType']->expects('getLatestByProductReference')
            ->with($applicationFeeProdRef)
            ->andReturn($applicationFeeType);

        $this->repoMap['FeeType']->expects('getLatestByProductReference')
            ->with($issueFee2019ProdRef)
            ->andReturn($issueFeeType2019);

        $this->repoMap['FeeType']->expects('getLatestByProductReference')
            ->with($issueFee2020ProdRef)
            ->andReturn($issueFeeType2020);

        $irhpApplication = m::mock(IrhpApplication::class)->makePartial();
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')->withNoArgs()
            ->andReturn($permitTypeId);
        $irhpApplication->expects('getApplicationFeeProductReference')->withNoArgs()
            ->andReturn($applicationFeeProdRef);
        $irhpApplication->expects('getFeePerPermit')
            ->with($applicationFeeType, $issueFeeType2019)
            ->andReturn($feePerPermit2019);
        $irhpApplication->expects('getFeePerPermit')
            ->with($applicationFeeType, $issueFeeType2020)
            ->andReturn($feePerPermit2020);
        $irhpApplication->expects('getIrhpPermitApplications')->withNoArgs()
            ->andReturn($irhpPermitApplications);

        $query = m::mock(FeePerPermitQry::class);

        $this->repoMap['IrhpApplication']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($irhpApplication);

        $expectedResult = [
            7 => 103,
            10 => 133
        ];

        $result = $this->sut->handleQuery($query);

        $this->assertSame($expectedResult, $result);
    }

    public static function dpTestHandleQuerySupportedPermitType(): \Iterator
    {
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestHandleQueryUnsupportedPermitType')]
    public function testHandleQueryUnsupportedPermitType(mixed $permitTypeId): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('FeePerPermit query only supports bilateral and multilateral types');

        $irhpApplication = m::mock(IrhpApplication::class)->makePartial();
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')->withNoArgs()
            ->andReturn($permitTypeId);

        $query = m::mock(FeePerPermitQry::class);

        $this->repoMap['IrhpApplication']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($irhpApplication);

        $this->sut->handleQuery($query);
    }

    public static function dpTestHandleQueryUnsupportedPermitType(): \Iterator
    {
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM];
    }
}
