<?php

declare(strict_types=1);

/**
 * ImpoundingList Test
 *
 * @author Shaun Lizzio <shaun@lizzio.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Cases\Impounding;

use Dvsa\Olcs\Api\Domain\QueryHandler\Cases\Impounding\ImpoundingList;
use Dvsa\Olcs\Api\Domain\Repository\Impounding as ImpoundingRepo;
use Dvsa\Olcs\Transfer\Query\Cases\Impounding\ImpoundingList as Qry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use Doctrine\ORM\Query;

/**
 * ImpoundingList Test
 *
 * @author Shaun Lizzio <shaun@lizzio.co.uk>
 */
final class ImpoundingListTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new ImpoundingList();
        $this->mockRepo('Impounding', ImpoundingRepo::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $query = Qry::create([]);

        $mockResult = m::mock();
        $mockResult->shouldReceive('serialize')->with(['presidingTc'])->once()->andReturn('foo');

        $this->repoMap['Impounding']->expects('fetchList')
            ->with($query, Query::HYDRATE_OBJECT)
            ->andReturn([$mockResult]);

        $this->repoMap['Impounding']->expects('fetchCount')
            ->with($query)
            ->andReturn(2);

        $result = $this->sut->handleQuery($query);
        $this->assertSame(2, $result['count']);
        $this->assertSame($result['result'], ['foo']);
    }
}
