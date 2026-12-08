<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Application;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Domain\QueryHandler\Application\PsvVehicles;
use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Api\Entity;
use Dvsa\Olcs\Transfer\Query\Application\PsvVehicles as Qry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use Doctrine\ORM\Query;
use Dvsa\Olcs\Api\Entity\Licence\Licence;

/**
 * Psv Vehicles Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class PsvVehiclesTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new PsvVehicles();
        $this->mockRepo('Application', Repository\Application::class);
        $this->mockRepo('LicenceVehicle', Repository\LicenceVehicle::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $query = Qry::create(
            [
                'id' => 111,
                'includeRemoved' => true
            ]
        );

        $mockQb = m::mock(\Doctrine\ORM\QueryBuilder::class);
        /** @var Entity\Application\Application|m\MockInterface $application */
        $application = m::mock(Entity\Application\Application::class);
        $application->expects('serialize')
            ->with([])
            ->andReturn(['foo' => 'bar'])
            ->shouldReceive('getId')->withNoArgs()
            ->andReturn(111)
            ->once()
            ->shouldReceive('getLicence')->withNoArgs()
            ->andReturn(
                m::mock(Licence::class)
                ->shouldReceive('getId')->withNoArgs()
                ->andReturn(222)
                ->once()
                ->getMock()
            )
            ->once()
            ->shouldReceive('getTotAuthVehicles')->withNoArgs()
            ->andReturn(0)
            ->once()
            ->shouldReceive('getActiveLicenceVehiclesCount')->withNoArgs()
            ->andReturn(1)
            ->once()
            ->getMock();

        $this->repoMap['Application']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($application);

        $mockList = m::mock()
            ->shouldReceive('serialize')->with(['vehicle'])
            ->andReturn(['foo' => 'bar'])
            ->once()
            ->getMock();

        $this->repoMap['LicenceVehicle']
            ->shouldReceive('createPaginatedVehiclesDataForApplicationQueryPsv')
            ->with($query, 111, 222)
            ->andReturn($mockQb)
            ->once()
            ->shouldReceive('fetchPaginatedList')
            ->with($mockQb, Query::HYDRATE_OBJECT)
            ->andReturn([$mockList])
            ->once()
            ->shouldReceive('fetchPaginatedCount')
            ->andReturn(1)
            ->with($mockQb)
            ->once()
            ->shouldReceive('fetchAllVehiclesCount')
            ->with(222)
            ->andReturn(3)
            ->once()
            ->getMock();

        $result = $this->sut->handleQuery($query);

        $data = $result->serialize();

        $expected = [
            'foo' => 'bar',
            'canTransfer' => false,
            'hasBreakdown' => false,
            'licenceVehicles' => ['results' => [['foo' => 'bar']], 'count' => 1],
            'activeVehicleCount' => 1,
            'allVehicleCount' => 3
        ];

        $this->assertEquals($expected, $data);
    }
}
