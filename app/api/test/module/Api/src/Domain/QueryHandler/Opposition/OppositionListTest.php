<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Opposition;

use Dvsa\Olcs\Api\Domain\QueryHandler\Opposition\OppositionList;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository\Opposition as OppositionRepo;
use Dvsa\Olcs\Transfer\Query\Opposition\OppositionList as Qry;
use Mockery as m;
use Doctrine\ORM\Query;

/**
 * @author Shaun Lizzio <shaun@lizzio.co.uk>
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Domain\QueryHandler\Opposition\OppositionList::class)]
final class OppositionListTest extends QueryHandlerTestCase
{
    /** @var  OppositionList */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = new OppositionList();
        $this->mockRepo('Opposition', OppositionRepo::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $query = Qry::create([]);

        $mockResult = m::mock();
        $mockResult->shouldReceive('serialize')
            ->with(['case' => ['application'], 0 => 'grounds', 'opposer' => ['contactDetails' => ['person']]])->times(2)->andReturn('foo');

        $this->repoMap['Opposition']->expects('fetchList')
            ->with($query, Query::HYDRATE_OBJECT)
            ->andReturn([$mockResult, clone $mockResult]);

        $result = $this->sut->handleQuery($query);
        $this->assertSame(2, $result['count']);
        $this->assertSame($result['result'], ['foo', 'foo']);
    }
}
