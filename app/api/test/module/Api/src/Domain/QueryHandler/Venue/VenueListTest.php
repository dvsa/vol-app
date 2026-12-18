<?php

declare(strict_types=1);

/**
 * Venue List Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Venue;

use Dvsa\Olcs\Api\Domain\QueryHandler\Venue\VenueList;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository\Venue as VenueRepo;
use Dvsa\Olcs\Transfer\Query\Venue\VenueList as Qry;
use Mockery as m;
use Doctrine\ORM\Query;

/**
 * Venue List Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class VenueListTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new VenueList();
        $this->mockRepo('Venue', VenueRepo::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $count = 25;
        $query = Qry::create([]);

        $mockResult = m::mock();
        $mockResult->shouldReceive('serialize')->with([])->once()->andReturn('foo');

        $this->repoMap['Venue']->expects('fetchList')
            ->with($query, Query::HYDRATE_OBJECT)
            ->andReturn([$mockResult]);

        $this->repoMap['Venue']->expects('fetchCount')
            ->with($query)
            ->andReturn($count);

        $result = $this->sut->handleQuery($query);
        $this->assertSame($result['count'], $count);
        $this->assertSame($result['result'], ['foo']);
    }
}
