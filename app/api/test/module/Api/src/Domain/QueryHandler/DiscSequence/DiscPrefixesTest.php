<?php

declare(strict_types=1);

/**
 * Disc Prefixes Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\DiscSequence;

use Dvsa\Olcs\Api\Domain\QueryHandler\DiscSequence\DiscPrefixes as QueryHandler;
use Dvsa\Olcs\Api\Domain\QueryHandler\Result;
use Dvsa\Olcs\Api\Domain\Repository\DiscSequence as DiscSequenceRepo;
use Dvsa\Olcs\Transfer\Query\DiscSequence\DiscPrefixes as Qry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\System\DiscSequence;

/**
 * Disc Prefixes Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class DiscPrefixesTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new QueryHandler();
        $this->mockRepo('DiscSequence', DiscSequenceRepo::class);

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('emptyParamsProvider')]
    public function testHandleQueryEmpty(mixed $params): void
    {
        $query = Qry::create($params);
        $this->assertSame(['result' => [], 'count' => 0], $this->sut->handleQuery($query));
    }

    public static function emptyParamsProvider(): \Iterator
    {
        yield [['niFlag' => 'N', 'licenceType' => 'ltyp_r']];
        yield [['niFlag' => 'Y', 'operatorType' => 'lcat_gv']];
    }

    public function testHandleQuery(): void
    {
        $niFlag = 'N';
        $operatorType = 'lcat_gv';
        $licenceType = 'ltyp_r';

        $query = Qry::create(
            ['niFlag' => $niFlag, 'operatorType' => $operatorType, 'licenceType' => $licenceType]
        );

        $mockDiscSequence = m::mock(DiscSequence::class)
            ->shouldReceive('getDiscPrefix')
            ->with($licenceType)
            ->andReturn('AB')
            ->once()
            ->shouldReceive('getId')->withNoArgs()
            ->andReturn(1)
            ->once()
            ->getMock();

        $this->repoMap['DiscSequence']
            ->shouldReceive('fetchDiscPrefixes')
            ->with($niFlag, $operatorType)
            ->once()
            ->andReturn([$mockDiscSequence]);

        $this->assertSame(['result' => [1 => 'AB'], 'count' => 1], $this->sut->handleQuery($query));
    }
}
