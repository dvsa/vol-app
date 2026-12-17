<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Organisation;

use Dvsa\Olcs\Api\Domain\QueryHandler\Organisation\Organisation;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository\Organisation as OrganisationRepo;
use Dvsa\Olcs\Api\Domain\Repository\TrafficArea as TrafficAreaRepo;
use Dvsa\Olcs\Transfer\Query\Organisation\Organisation as Qry;
use Mockery as m;
use Doctrine\Common\Collections\ArrayCollection;

final class OrganisationTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new Organisation();
        $this->mockRepo('Organisation', OrganisationRepo::class);
        $this->mockRepo('TrafficArea', TrafficAreaRepo::class);

        parent::setUp();
    }

    public function testHandleQueryDisqualified(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockOrganisation = m::mock(\Dvsa\Olcs\Api\Entity\Organisation\Organisation::class)->makePartial();
        $mockOrganisation->expects('serialize')->with(['disqualifications'])->andReturn(['foo' => 'bar']);
        $disqualifications = m::mock(ArrayCollection::class);
        $mockOrganisation->expects('getDisqualifications')->withNoArgs()->andReturn($disqualifications);
        $disqualifications->expects('count')->withNoArgs()->andReturn(2);
        $mockOrganisation->shouldReceive('getAllowedOperatorLocation')->withNoArgs()->andReturn('GB')->once();
        $mockOrganisation->expects('hasOperatorAdmin')->withNoArgs()->andReturnTrue();

        $mockTa = m::mock()
            ->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn(1)
            ->shouldReceive('getName')->withNoArgs()
            ->once()
            ->andReturn('foo')
            ->getMock();

        $this->repoMap['TrafficArea']
            ->shouldReceive('fetchListForNewApplication')
            ->with('GB')
            ->andReturn([$mockTa])
            ->once();

        $this->repoMap['Organisation']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($mockOrganisation);

        $expected = [
            'foo' => 'bar',
            'isDisqualified' => true,
            'allowedOperatorLocation' => 'GB',
            'hasOperatorAdmin' => true,
            'taValueOptions' => [1 => 'foo'],
        ];

        $this->assertEquals($expected, $this->sut->handleQuery($query)->serialize());
    }

    public function testHandleQueryNotDisqualified(): void
    {
        $query = Qry::create(['id' => 111]);

        $mockOrganisation = m::mock(\Dvsa\Olcs\Api\Entity\Organisation\Organisation::class)->makePartial();
        $mockOrganisation->expects('serialize')->with(['disqualifications'])->andReturn(['foo' => 'bar']);
        $disqualifications = m::mock(ArrayCollection::class);
        $mockOrganisation->expects('getDisqualifications')->withNoArgs()->andReturn($disqualifications);
        $disqualifications->expects('count')->withNoArgs()->andReturn(0);
        $mockOrganisation->shouldReceive('getAllowedOperatorLocation')->withNoArgs()->andReturn('GB')->once();
        $mockOrganisation->expects('hasOperatorAdmin')->withNoArgs()->andReturnFalse();

        $mockTa = m::mock()
            ->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn(1)
            ->shouldReceive('getName')->withNoArgs()
            ->once()
            ->andReturn('foo')
            ->getMock();

        $this->repoMap['TrafficArea']
            ->shouldReceive('fetchListForNewApplication')
            ->with('GB')
            ->andReturn([$mockTa])
            ->once();

        $this->repoMap['Organisation']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($mockOrganisation);

        $expected = [
            'foo' => 'bar',
            'isDisqualified' => false,
            'allowedOperatorLocation' => 'GB',
            'hasOperatorAdmin' => false,
            'taValueOptions' => [1 => 'foo'],
        ];

        $this->assertEquals($expected, $this->sut->handleQuery($query)->serialize());
    }
}
