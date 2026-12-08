<?php

declare(strict_types=1);

/**
 * By Id Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryPartial;

use Dvsa\Olcs\Api\Domain\QueryPartial\ById;
use Doctrine\ORM\Query\Expr;

/**
 * By Id Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ByIdTest extends QueryPartialTestCase
{
    public function setUp(): void
    {
        $this->sut = new ById();

        parent::setUp();
    }

    public function testModifyQuery(): void
    {
        $id = 111;
        $expr = \Mockery::mock(\Doctrine\ORM\Query\Expr\Comparison::class);

        $this->qb->expects('getRootAliases')->withNoArgs()
            ->andReturn(['a'])
            ->shouldReceive('andWhere')
            ->once()
            ->with($expr)
            ->andReturnSelf()
            ->shouldReceive('setParameter')
            ->once()
            ->with('byId', 111)
            ->andReturnSelf();

        $exprMock = \Mockery::mock(Expr::class);
        $this->qb->expects('expr')->withNoArgs()->andReturn($exprMock);
        $exprMock->expects('eq')
            ->with('a.id', ':byId')
            ->andReturn($expr);

        $this->sut->modifyQuery($this->qb, [$id]);
    }
}
