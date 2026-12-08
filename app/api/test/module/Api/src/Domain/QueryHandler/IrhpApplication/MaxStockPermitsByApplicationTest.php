<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\IrhpApplication;

use Dvsa\Olcs\Api\Domain\QueryHandler\AbstractQueryHandler;
use Dvsa\Olcs\Api\Domain\QueryHandler\IrhpApplication\MaxStockPermitsByApplication;
use Dvsa\Olcs\Api\Domain\Repository\IrhpApplication as IrhpApplicationRepo;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Transfer\Query\IrhpApplication\MaxStockPermits as MaxStockPermitsQry;
use Dvsa\Olcs\Transfer\Query\IrhpApplication\MaxStockPermitsByApplication as MaxStockPermitsByApplicationQry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Licence\Licence;

final class MaxStockPermitsByApplicationTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = m::mock(MaxStockPermitsByApplication::class)
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();

        $this->mockRepo('IrhpApplication', IrhpApplicationRepo::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $irhpApplicationId = 5;
        $licenceId = 8;

        $expectedResult = [
            'result' => [
                7 => 5,
                8 => 10,
                9 => 15
            ]
        ];

        $queryHandler = m::mock(AbstractQueryHandler::class);
        $queryHandler->expects('handleQuery')
            ->with(m::type(MaxStockPermitsQry::class))
            ->andReturnUsing(function (MaxStockPermitsQry $query) use ($licenceId, $expectedResult) {
                $this->assertSame($licenceId, $query->getLicence());

                return $expectedResult;
            });

        $this->sut->expects('getQueryHandler')->withNoArgs()
            ->andReturn($queryHandler);

        $irhpApplication = m::mock(IrhpApplication::class);
        $licence = m::mock(Licence::class);
        $irhpApplication->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->expects('getId')->withNoArgs()
            ->andReturn($licenceId);

        $this->repoMap['IrhpApplication']->expects('fetchById')
            ->with($irhpApplicationId)
            ->andReturn($irhpApplication);

        $result = $this->sut->handleQuery(MaxStockPermitsByApplicationQry::create(['id' => $irhpApplicationId]));
        $this->assertSame($expectedResult, $result);
    }
}
