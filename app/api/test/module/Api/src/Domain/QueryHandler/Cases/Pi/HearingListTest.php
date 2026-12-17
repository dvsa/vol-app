<?php

declare(strict_types=1);

/**
 * HearingList Test
 *
 * @author Ian Lindsay <ian@hemera-business-services.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Cases\Pi;

use Dvsa\Olcs\Api\Domain\QueryHandler\Cases\Pi\HearingList;
use Dvsa\Olcs\Api\Domain\Repository\PiHearing as PiHearingRepo;
use Dvsa\Olcs\Transfer\Query\Cases\Impounding\ImpoundingList as Qry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use Doctrine\ORM\Query;

/**
 * HearingList Test
 *
 * @author Ian Lindsay <ian@hemera-business-services.co.uk>
 */
final class HearingListTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new HearingList();
        $this->mockRepo('PiHearing', PiHearingRepo::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $count = 25;
        $query = Qry::create([]);

        $mockResult = m::mock();
        $mockResult->shouldReceive('serialize')->with(['pi', 'venue'])->once()->andReturn('foo');

        $this->repoMap['PiHearing']->expects('fetchList')
            ->with($query, Query::HYDRATE_OBJECT)
            ->andReturn([$mockResult]);

        $this->repoMap['PiHearing']->expects('fetchCount')
            ->with($query)
            ->andReturn($count);

        $result = $this->sut->handleQuery($query);
        $this->assertSame($result['count'], $count);
        $this->assertSame($result['result'], ['foo']);
    }
}
