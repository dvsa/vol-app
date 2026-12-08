<?php

declare(strict_types=1);

/**
 * ByTransportManager Test
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Cases;

use Dvsa\Olcs\Api\Domain\QueryHandler\Cases\ByTransportManager;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository\Cases as CasesRepo;
use Dvsa\Olcs\Transfer\Query\Cases\ByTransportManager as Qry;
use Mockery as m;
use Doctrine\ORM\Query;

/**
 * ByTransportManager Test
 */
final class ByTransportManagerTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new ByTransportManager();
        $this->mockRepo('Cases', CasesRepo::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $query = Qry::create([]);

        $mockResult = m::mock();
        $mockResult->shouldReceive('serialize')->with([])->once()->andReturn('foo');

        $this->repoMap['Cases']->expects('fetchList')
            ->with($query, Query::HYDRATE_OBJECT)
            ->andReturn([$mockResult]);

        $this->repoMap['Cases']->expects('fetchCount')
            ->with($query)
            ->andReturn(2);

        $result = $this->sut->handleQuery($query);
        $this->assertSame(2, $result['count']);
        $this->assertSame($result['result'], ['foo']);
    }
}
