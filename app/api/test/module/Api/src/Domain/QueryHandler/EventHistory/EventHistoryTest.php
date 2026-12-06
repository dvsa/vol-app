<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\EventHistory;

use Dvsa\Olcs\Api\Domain\QueryHandler\EventHistory\EventHistory as QueryHandler;
use Dvsa\Olcs\Api\Domain\QueryHandler\Result;
use Dvsa\Olcs\Api\Domain\Repository\EventHistory as EventHistoryRepo;
use Dvsa\Olcs\Api\Entity\EventHistory\EventHistory as Entity;
use Dvsa\Olcs\Transfer\Query\EventHistory\EventHistory as Qry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Domain\QueryHandler\EventHistory\EventHistory::class)]
final class EventHistoryTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new QueryHandler();
        $this->mockRepo('EventHistory', EventHistoryRepo::class);

        parent::setUp();
    }

    /**
     * Test handle query
     *
     * @param array $eventHistoryDetails,
     * @param string $entityType
     * @param int $entityPk
     * @param int $entityVersion
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('eventHistoryDetailsProvider')]
    public function testHandleQuery(mixed $details, mixed $entityType, mixed $entityPk, mixed $entityVersion): void
    {
        $query = Qry::create(['id' => 69]);

        $mockEventHistory = m::mock(Entity::class)
            ->shouldReceive('serialize')->with(['user' => ['contactDetails' => ['person']], 0 => 'eventHistoryType'])
            ->once()
            ->andReturn(
                [
                    'id' => 69,
                    'entityPk' => $entityPk,
                    'entityType' => $entityType,
                    'entityVersion' => $entityVersion,
                    'eventHistoryDetails' => $details
                ]
            )
            ->shouldReceive('getEntityPk')->withNoArgs()
            ->andReturn($entityPk)
            ->once()
            ->shouldReceive('getEntityType')->withNoArgs()
            ->andReturn($entityType)
            ->once()
            ->shouldReceive('getEntityVersion')->withNoArgs()
            ->andReturn($entityVersion)
            ->once()
            ->getMock();

        $this->repoMap['EventHistory']
            ->shouldReceive('disableSoftDeleteable')->withNoArgs()
            ->once()
            ->andReturnNull()
            ->shouldReceive('fetchUsingId')
            ->with($query)
            ->once()
            ->andReturn($mockEventHistory)
            ->shouldReceive('fetchEventHistoryDetails')
            ->with($entityPk, $entityVersion, $entityType . '_hist')
            ->andReturn($details);

        $result = $this->sut->handleQuery($query);

        $this->assertInstanceOf(Result::class, $result);

        $expected = [
            'id' => 69,
            'entityPk' => $entityPk,
            'entityType' => $entityType,
            'entityVersion' => $entityVersion,
            'eventHistoryDetails' => $details
        ];

        $this->assertEquals($expected, $result->serialize());
    }

    public static function eventHistoryDetailsProvider(): \Iterator
    {
        yield [['foo' => 'bar'], 'application', 1, 2];
        yield [[], 'application', 1, 2];
        yield [[], null, null, null];
    }

    public function testHandleQueryWithException(): void
    {
        $query = Qry::create(['id' => 69]);

        $mockEventHistory = m::mock(Entity::class)
            ->shouldReceive('serialize')->with(['user' => ['contactDetails' => ['person']], 0 => 'eventHistoryType'])
            ->once()
            ->andReturn(
                [
                    'id' => 69,
                    'entityPk' => 1,
                    'entityType' => 'application',
                    'entityVersion' => 2,
                    'eventHistoryDetails' => []
                ]
            )
            ->shouldReceive('getEntityPk')->withNoArgs()
            ->andReturn(1)
            ->once()
            ->shouldReceive('getEntityType')->withNoArgs()
            ->andReturn('application')
            ->once()
            ->shouldReceive('getEntityVersion')->withNoArgs()
            ->andReturn(2)
            ->once()
            ->getMock();

        $this->repoMap['EventHistory']
            ->shouldReceive('disableSoftDeleteable')->withNoArgs()
            ->once()
            ->andReturnNull()
            ->shouldReceive('fetchUsingId')
            ->with($query)
            ->once()
            ->andReturn($mockEventHistory)
            ->shouldReceive('fetchEventHistoryDetails')
            ->with(1, 2, 'application_hist')->once()
            ->andThrow(\Exception::class);

        $result = $this->sut->handleQuery($query);

        $this->assertInstanceOf(Result::class, $result);

        $expected = [
            'id' => 69,
            'entityPk' => 1,
            'entityType' => 'application',
            'entityVersion' => 2,
            'eventHistoryDetails' => []
        ];

        $this->assertEquals($expected, $result->serialize());
    }
}
