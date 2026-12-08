<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Permits;

use Dvsa\Olcs\Api\Domain\QueryHandler\AbstractQueryHandler;
use Dvsa\Olcs\Api\Domain\Query\Permits\DeviationData as DeviationDataQry;
use Dvsa\Olcs\Api\Domain\Query\Permits\QueueRunScoringPermitted as QueueRunScoringPermittedQry;
use Dvsa\Olcs\Api\Domain\Query\Permits\QueueAcceptScoringAndPostScoringReportPermitted
    as QueueAcceptScoringAndPostScoringReportPermittedQry;
use Dvsa\Olcs\Api\Domain\QueryHandler\Permits\StockOperationsPermitted as StockOperationsPermittedHandler;
use Dvsa\Olcs\Api\Domain\Repository\IrhpApplication as IrhpApplicationRepo;
use Dvsa\Olcs\Api\Domain\Repository\IrhpPermitStock as IrhpPermitStockRepo;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Transfer\Query\Permits\StockOperationsPermitted as StockOperationsPermittedQry;
use Dvsa\Olcs\Transfer\Query\QueryInterface;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;

final class StockOperationsPermittedTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = m::mock(StockOperationsPermittedHandler::class)
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();

        $this->mockRepo('IrhpApplication', IrhpApplicationRepo::class);
        $this->mockRepo('IrhpPermitStock', IrhpPermitStockRepo::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $stockId = 7;
        $stockStatusId = IrhpPermitStock::STATUS_SCORING_NEVER_RUN;
        $stockStatusDescription = 'Stock scoring never run';

        $deviationSourceValues = [
            [
                'candidatePermitId' => 5,
                'applicationId' => 1,
                'licNo' => 123456,
                'permitsRequired' => 12
            ],
            [
                'candidatePermitId' => 8,
                'applicationId' => 2,
                'licNo' => 455123,
                'permitsRequired' => 6
            ]
        ];

        $this->repoMap['IrhpApplication']->expects('fetchDeviationSourceValues')
            ->with($stockId)
            ->andReturn($deviationSourceValues);

        $stockStatus = m::mock(RefData::class);
        $stockStatus->expects('getId')->withNoArgs()
            ->andReturn($stockStatusId);
        $stockStatus->expects('getDescription')->withNoArgs()
            ->andReturn($stockStatusDescription);

        $stock = m::mock(IrhpPermitStock::class);
        $stock->expects('getStatus')->withNoArgs()
            ->andReturn($stockStatus);

        $this->repoMap['IrhpPermitStock']->expects('fetchById')
            ->with($stockId)
            ->andReturn($stock);

        $queryHandler = m::mock(AbstractQueryHandler::class);

        $queryHandler->expects('handleQuery')
            ->with(m::type(QueueRunScoringPermittedQry::class))
            ->andReturnUsing(function (QueueRunScoringPermittedQry $query) use ($stockId) {
                $this->assertSame($stockId, $query->getId());

                return [
                    'result' => 'scoringPermittedResult',
                    'message' => 'scoringPermittedMessage'
                ];
            });

        $queryHandler->expects('handleQuery')
            ->with(m::type(QueueAcceptScoringAndPostScoringReportPermittedQry::class))
            ->andReturnUsing(function (QueueAcceptScoringAndPostScoringReportPermittedQry $query) use ($stockId) {
                $this->assertSame($stockId, $query->getId());

                return [
                    'result' => 'acceptAndPostScoringReportPermittedResult',
                    'message' => 'acceptAndPostScoringReportPermittedMessage'
                ];
            });

        $queryHandler->expects('handleQuery')
            ->with(m::type(DeviationDataQry::class))
            ->andReturnUsing(function (DeviationDataQry $query) use ($deviationSourceValues) {
                $this->assertSame($deviationSourceValues, $query->getSourceValues());

                return [
                    'licenceData' => [],
                    'meanDeviation' => 1.5,
                ];
            });

        $this->sut->shouldReceive('getQueryHandler')->withNoArgs()->twice()
            ->andReturn($queryHandler);

        $expectedResult = [
            'stockStatusId' => $stockStatusId,
            'stockStatusMessage' => $stockStatusDescription,
            'scoringPermitted' => 'scoringPermittedResult',
            'scoringMessage' => 'scoringPermittedMessage',
            'acceptAndPostScoringReportPermitted' => 'acceptAndPostScoringReportPermittedResult',
            'acceptAndPostScoringReportMessage' => 'acceptAndPostScoringReportPermittedMessage',
            'meanDeviation' => 1.5
        ];

        $result = $this->sut->handleQuery(StockOperationsPermittedQry::create(['id' => $stockId]));
        $this->assertSame($expectedResult, $result);
    }
}
