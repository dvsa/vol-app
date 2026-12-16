<?php

declare(strict_types=1);

/**
 * Filter By Licence Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryPartial\Filter;

use Dvsa\Olcs\Api\Domain\QueryPartial\Filter\ByLicence;
use Dvsa\OlcsTest\Api\Domain\QueryPartial\QueryPartialTestCase;
use Mockery as m;
use Doctrine\ORM\Query\Expr;

/**
 * Filter By Licence Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */
final class ByLicenceTest extends QueryPartialTestCase
{
    public function setUp(): void
    {
        $this->sut = new ByLicence();

        parent::setUp();
    }

    public function testModifyQuery(): void
    {
        $licenceId = 69;

        $expr = m::mock(\Doctrine\ORM\Query\Expr\Comparison::class);

        $this->qb->expects('getRootAliases')->withNoArgs()
            ->andReturn(['a'])
            ->shouldReceive('andWhere')
            ->once()
            ->with($expr)
            ->andReturnSelf()
            ->shouldReceive('setParameter')
            ->once()
            ->with('licenceId', 69)
            ->andReturnSelf();

        $exprMock = m::mock(Expr::class);
        $this->qb->expects('expr')->withNoArgs()->andReturn($exprMock);
        $exprMock->expects('eq')
            ->with('a.licence', ':licenceId')
            ->andReturn($expr);

        $this->sut->modifyQuery($this->qb, [$licenceId]);
    }
}
