<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\IrhpApplication;

use Dvsa\Olcs\Api\Domain\QueryHandler\IrhpApplication\FeeBreakdown;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitType;
use Dvsa\Olcs\Api\Domain\Repository\IrhpApplication as IrhpApplicationRepo;
use Dvsa\Olcs\Api\Service\Permits\FeeBreakdown\BilateralFeeBreakdownGenerator;
use Dvsa\Olcs\Api\Service\Permits\FeeBreakdown\MultilateralFeeBreakdownGenerator;
use Dvsa\Olcs\Transfer\Query\QueryInterface;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;

final class FeeBreakdownTest extends QueryHandlerTestCase
{
    private IrhpApplication&m\MockInterface $irhpApplication;

    private QueryInterface&m\MockInterface $query;

    public function setUp(): void
    {
        $this->irhpApplication = m::mock(IrhpApplication::class);

        $this->query = m::mock(QueryInterface::class);

        $this->mockRepo('IrhpApplication', IrhpApplicationRepo::class);

        $this->repoMap['IrhpApplication']->expects('fetchUsingId')
            ->with($this->query)
            ->andReturn($this->irhpApplication);

        $this->sut = new FeeBreakdown();

        $this->mockedSmServices = [
            'PermitsBilateralFeeBreakdownGenerator' => m::mock(BilateralFeeBreakdownGenerator::class),
            'PermitsMultilateralFeeBreakdownGenerator' => m::mock(MultilateralFeeBreakdownGenerator::class),
        ];

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGenerateFeeBreakdownAvailable')]
    public function testGenerateFeeBreakdownAvailable(mixed $irhpPermitTypeId, mixed $expectedServiceName): void
    {
        $feeBreakdown = [
            'row1' => [
                'row1_column1' => 'row1_value1',
                'row1_column1' => 'row1_value1',
            ],
            'row1' => [
                'row1_column1' => 'row1_value1',
                'row1_column1' => 'row1_value1',
            ],
        ];

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $this->irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')
            ->withNoArgs()
            ->andReturn($irhpPermitTypeId);

        $this->mockedSmServices[$expectedServiceName]->shouldReceive('generate')
            ->with($this->irhpApplication)
            ->once()
            ->andReturn($feeBreakdown);

        $this->assertSame(
            $feeBreakdown,
            $this->sut->handleQuery($this->query)
        );
    }

    public static function dpGenerateFeeBreakdownAvailable(): \Iterator
    {
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL,
            'PermitsBilateralFeeBreakdownGenerator',
        ];
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL,
            'PermitsMultilateralFeeBreakdownGenerator',
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGenerateFeeBreakdownNotAvailable')]
    public function testGenerateFeeBreakdownNotAvailable(mixed $irhpPermitTypeId): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $this->irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')
            ->withNoArgs()
            ->andReturn($irhpPermitTypeId);

        $this->assertSame(
            [],
            $this->sut->handleQuery($this->query)
        );
    }

    public static function dpGenerateFeeBreakdownNotAvailable(): \Iterator
    {
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL];
    }
}
