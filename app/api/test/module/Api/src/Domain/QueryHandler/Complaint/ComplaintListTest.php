<?php

declare(strict_types=1);

/**
 * ComplaintList Test
 *
 * @author Shaun Lizzio <shaun@lizzio.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Complaint;

use Dvsa\Olcs\Api\Domain\QueryHandler\Complaint\ComplaintList;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository\Complaint as ComplaintRepo;
use Dvsa\Olcs\Transfer\Query\Complaint\ComplaintList as Qry;
use Mockery as m;
use Doctrine\ORM\Query;

/**
 * ComplaintList Test
 *
 * @author Shaun Lizzio <shaun@lizzio.co.uk>
 */
final class ComplaintListTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new ComplaintList();
        $this->mockRepo('Complaint', ComplaintRepo::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $query = Qry::create([]);

        $mockResult = m::mock();
        $mockResult->shouldReceive('serialize')
            ->with([0 => 'case', 'complainantContactDetails' => ['person'], 'operatingCentres' => ['address']])->once()->andReturn('foo');

        $this->repoMap['Complaint']->expects('fetchList')
            ->with($query, Query::HYDRATE_OBJECT)
            ->andReturn([$mockResult]);

        $this->repoMap['Complaint']->expects('fetchCount')
            ->with($query)
            ->andReturn(2);

        $result = $this->sut->handleQuery($query);
        $this->assertSame(2, $result['count']);
        $this->assertSame($result['result'], ['foo']);
    }
}
