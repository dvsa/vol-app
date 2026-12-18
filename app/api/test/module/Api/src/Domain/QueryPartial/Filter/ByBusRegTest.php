<?php

declare(strict_types=1);

/**
 * Filter By Bus Reg Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryPartial\Filter;

use Dvsa\Olcs\Api\Domain\QueryPartial\Filter\ByBusReg;
use Dvsa\OlcsTest\Api\Domain\QueryPartial\QueryPartialTestCase;
use Mockery as m;
use Doctrine\ORM\Query\Expr;

/**
 * Filter By Bus Reg Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */
final class ByBusRegTest extends QueryPartialTestCase
{
    public function setUp(): void
    {
        $this->sut = new ByBusReg();

        parent::setUp();
    }

    public function testModifyQuery(): void
    {
        $busRegId = 69;

        $expr = m::mock(\Doctrine\ORM\Query\Expr\Comparison::class);

        $this->qb->expects('getRootAliases')->withNoArgs()
            ->andReturn(['a'])
            ->shouldReceive('andWhere')
            ->once()
            ->with($expr)
            ->andReturnSelf()
            ->shouldReceive('setParameter')
            ->once()
            ->with('busRegId', 69)
            ->andReturnSelf();

        $exprMock = m::mock(Expr::class);
        $this->qb->expects('expr')->withNoArgs()->andReturn($exprMock);
        $exprMock->expects('eq')
            ->with('a.busReg', ':busRegId')
            ->andReturn($expr);

        $this->sut->modifyQuery($this->qb, [$busRegId]);
    }
}
