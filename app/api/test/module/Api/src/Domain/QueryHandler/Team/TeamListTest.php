<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Team;

use Dvsa\Olcs\Api\Domain\Query\Team\TeamListByTrafficArea;
use Dvsa\Olcs\Api\Domain\QueryHandler\Result;
use Dvsa\Olcs\Api\Domain\QueryHandler\Team\TeamList as QueryHandler;
use Dvsa\Olcs\Transfer\Query\Team\TeamList as Query;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository\Team as TeamRepo;
use Mockery as m;
use Doctrine\ORM\Query as DoctrineQuery;

/**
 * @see QueryHandler
 */
final class TeamListTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new QueryHandler();
        $this->mockRepo('Team', TeamRepo::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $query = Query::create(['id' => 1]);

        $userData = [
            'dataAccess' => [
                'canAccessAll' => true,
            ],
        ];

        $this->expectedUserDataCacheCall($userData);

        $mockTeam = m::mock();
        $mockTeam->shouldReceive('serialize')->with([])->once()->andReturn('foo');

        $this->repoMap['Team']
            ->shouldReceive('fetchList')
            ->with($query, DoctrineQuery::HYDRATE_OBJECT)
            ->once()
            ->andReturn([$mockTeam])
            ->shouldReceive('fetchCount')
            ->with($query)
            ->once()
            ->andReturn(1)
            ->getMock();

        $this->assertSame(
            [
                'result'    => ['foo'],
                'count'     => 1,
            ],
            $this->sut->handleQuery($query)
        );
    }

    public function testRedirectWhenNotFullAccess(): void
    {
        $trafficAreas = ['B','C'];

        $initialQueryData = [
            'sort' => 'id',
            'order' => 'ASC',
            'sortWhitelist' => [],
        ];

        $teamByTaQueryData = [
            'sort' => 'id',
            'order' => 'ASC',
            'sortWhitelist' => [],
            'trafficAreas' => $trafficAreas,
        ];

        $query = Query::create($initialQueryData);

        $userData = [
            'dataAccess' => [
                'canAccessAll' => false,
                'trafficAreas' => $trafficAreas,
            ],
        ];

        $queryResult = new Result();
        $this->expectedUserDataCacheCall($userData);
        $this->expectedQuery(TeamListByTrafficArea::class, $teamByTaQueryData, $queryResult);
        $this->assertSame($queryResult, $this->sut->handleQuery($query));
    }
}
