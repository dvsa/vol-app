<?php

declare(strict_types=1);

namespace CommonTest\Common\Service\Cqrs\Query;

use Common\Service\Cqrs\Query\CachingQueryService;
use Common\Service\Cqrs\Query\QuerySender;
use Dvsa\Olcs\Transfer\Query\QueryContainerInterface;
use Dvsa\Olcs\Transfer\Query\QueryInterface;
use Psr\Container\ContainerInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Transfer\Util\Annotation\AnnotationBuilder;

final class QuerySenderTest extends MockeryTestCase
{
    private QuerySender $sut;

    private CachingQueryService&m\MockInterface $mockQueryService;

    private AnnotationBuilder&m\MockInterface $mockAnnotationBuilder;

    #[\Override]
    protected function setUp(): void
    {
        $this->sut = new QuerySender();

        $this->mockQueryService = m::mock(CachingQueryService::class);
        $this->mockAnnotationBuilder = m::mock(AnnotationBuilder::class);

        $sm = m::mock(ContainerInterface::class);
        $sm->expects('get')->with('QueryService')->andReturn($this->mockQueryService);
        $sm->expects('get')->with('TransferAnnotationBuilder')->andReturn($this->mockAnnotationBuilder);

        $this->sut->__invoke($sm, QuerySender::class);
    }

    public function testSend(): void
    {
        $query = m::mock(QueryInterface::class);
        $constructedQuery = m::mock(QueryContainerInterface::class);

        $this->mockAnnotationBuilder->shouldReceive('createQuery')
            ->once()
            ->with($query)
            ->andReturn($constructedQuery);

        $this->mockQueryService
            ->shouldReceive('setRecoverHttpClientException')->with(false)
            ->once()
            ->andReturnNull()
            ->shouldReceive('send')
            ->once()
            ->with($constructedQuery)
            ->andReturn('RESULT');

        $this->assertSame('RESULT', $this->sut->send($query));
    }
}
