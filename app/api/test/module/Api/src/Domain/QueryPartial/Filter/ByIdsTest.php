<?php

declare(strict_types=1);

/**
 * Filter By Ids Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryPartial\Filter;

use Dvsa\Olcs\Api\Domain\QueryPartial\Filter\ByIds;
use Dvsa\OlcsTest\Api\Domain\QueryPartial\QueryPartialTestCase;
use Mockery as m;
use Doctrine\ORM\Query\Expr;

/**
 * Filter By Ids Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */
final class ByIdsTest extends QueryPartialTestCase
{
    public function setUp(): void
    {
        $this->sut = new ByIds();

        parent::setUp();
    }

    public function testModifyQuery(): void
    {
        $ids = [111, 222];

        $expr = m::mock(\Doctrine\ORM\Query\Expr\Func::class);

        $this->qb->expects('getRootAliases')->withNoArgs()
            ->andReturn(['a'])
            ->shouldReceive('andWhere')
            ->once()
            ->with($expr)
            ->andReturnSelf()
            ->shouldReceive('setParameter')
            ->once()
            ->with('byIds', [111, 222])
            ->andReturnSelf();

        $exprMock = m::mock(Expr::class);
        $this->qb->expects('expr')->withNoArgs()->andReturn($exprMock);
        $exprMock->expects('in')
            ->with('a.id', ':byIds')
            ->andReturn($expr);

        $this->sut->modifyQuery($this->qb, [$ids]);
    }
}
