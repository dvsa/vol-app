<?php

declare(strict_types=1);

/**
 * GoodsVehicles Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Application;

use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Dvsa\Olcs\Api\Domain\QueryHandler\Result;
use Dvsa\Olcs\Api\Entity\Licence\LicenceVehicle;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\User\Permission;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\QueryHandler\Application\GoodsVehicles;
use Dvsa\Olcs\Api\Entity\Application\Application as ApplicationEntity;
use Dvsa\Olcs\Api\Entity\Licence\Licence as LicenceEntity;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository\Application as ApplicationRepo;
use Dvsa\Olcs\Api\Domain\Repository\LicenceVehicle as LicenceVehicleRepo;
use Dvsa\Olcs\Transfer\Query\Application\GoodsVehicles as Qry;
use LmcRbacMvc\Service\AuthorizationService;

/**
 * GoodsVehicles Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class GoodsVehiclesTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new GoodsVehicles();
        $this->mockRepo('Application', ApplicationRepo::class);
        $this->mockRepo('LicenceVehicle', LicenceVehicleRepo::class);

        $this->mockedSmServices[AuthorizationService::class] = m::mock(AuthorizationService::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $query = Qry::create(['id' => 111]);

        $qb = m::mock(QueryBuilder::class);

        $licenceVehicle = m::mock(LicenceVehicle::class)->makePartial();
        $licenceVehicle->expects('serialize')
            ->with(['vehicle', 'goodsDiscs', 'interimApplication'])
            ->andReturn(['foo' => 'bar']);

        $licenceVehicles = [
            $licenceVehicle
        ];

        // Internal user
        $this->mockedSmServices[AuthorizationService::class]->expects('isGranted')
            ->with(Permission::INTERNAL_USER, null)
            ->andReturn(true);

        // Status allows reprint
        $status = m::mock(RefData::class)->makePartial();
        $status->setId(ApplicationEntity::APPLICATION_STATUS_GRANTED);

        /** @var LicenceEntity $licence */
        $licence = m::mock(LicenceEntity::class)->makePartial();
        $licence->setId(222);

        /** @var ApplicationEntity $application */
        $application = m::mock(ApplicationEntity::class)->makePartial();
        $application->setId(111);
        $application->setStatus($status);
        $application->setLicence($licence);
        $application->expects('getRemainingSpaces')->withNoArgs()->andReturn(3);
        $application->expects('getActiveLicenceVehiclesCount')->withNoArgs()->andReturn(2);

        $this->repoMap['Application']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($application);

        $this->repoMap['LicenceVehicle']->expects('createPaginatedVehiclesDataForApplicationQuery')
            ->with($query, 111, 222)
            ->andReturn($qb)
            ->shouldReceive('fetchPaginatedList')
            ->with($qb, Query::HYDRATE_OBJECT)->once()
            ->andReturn($licenceVehicles)
            ->shouldReceive('fetchPaginatedCount')
            ->with($qb)->once()
            ->andReturn(10)
            ->shouldReceive('fetchAllVehiclesCount')
            ->with(222)
            ->andReturn(4)
            ->once()
            ->getMock();

        $result = $this->sut->handleQuery($query);

        $this->assertInstanceOf(Result::class, $result);

        $application->expects('serialize')
            ->with([])
            ->andReturn(['foo' => 'bar']);

        $expected = [
            'foo' => 'bar',
            'canReprint' => true,
            'canTransfer' => false,
            'canExport' => false,
            'canPrintVehicle' => true,
            'licenceVehicles' => [
                'results' => [
                    ['foo' => 'bar']
                ],
                'count' => 10
            ],
            'spacesRemaining' => 3,
            'activeVehicleCount' => 2,
            'allVehicleCount' => 4
        ];

        $this->assertEquals($expected, $result->serialize());
    }
}
