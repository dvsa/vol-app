<?php

declare(strict_types=1);

/**
 * Local Authority List Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\LocalAuthority;

use Dvsa\Olcs\Api\Domain\QueryHandler\LocalAuthority\LocalAuthorityList;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository\LocalAuthority as LocalAuthorityRepo;
use Dvsa\Olcs\Transfer\Query\LocalAuthority\LocalAuthorityList as Qry;
use Mockery as m;
use Doctrine\ORM\Query;

/**
 * Local Authority List Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class LocalAuthorityListTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new LocalAuthorityList();
        $this->mockRepo('LocalAuthority', LocalAuthorityRepo::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $count = 25;
        $query = Qry::create([]);

        $mockResult = m::mock();
        $mockResult->shouldReceive('serialize')->with(['trafficArea'])->once()->andReturn('foo');

        $this->repoMap['LocalAuthority']->expects('fetchList')
            ->with($query, Query::HYDRATE_OBJECT)
            ->andReturn([$mockResult]);

        $this->repoMap['LocalAuthority']->expects('fetchCount')
            ->with($query)
            ->andReturn($count);

        $result = $this->sut->handleQuery($query);
        $this->assertSame($result['count'], $count);
        $this->assertSame($result['result'], ['foo']);
    }
}
