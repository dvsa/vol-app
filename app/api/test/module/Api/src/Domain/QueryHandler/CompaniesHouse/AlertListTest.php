<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\CompaniesHouse;

use Doctrine\ORM\Query;
use Dvsa\Olcs\Api\Domain\QueryHandler\CompaniesHouse\AlertList;
use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Transfer\Query\CompaniesHouse\AlertList as Qry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Domain\QueryHandler\CompaniesHouse\AlertList::class)]
final class AlertListTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new AlertList();
        $this->mockRepo('CompaniesHouseAlert', Repository\CompaniesHouseAlert::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $query = Qry::create([]);
        $mockOrganisation = m::mock(Organisation::class);
        $mockLicence = m::mock(Licence::class);
        $mockLicence->shouldReceive('serialize')
            ->with(['licenceType' => ['description']])->twice()->andReturn(['licNo' => 'test']);
        $mockOrganisation->shouldReceive('getLicences')->withNoArgs()->twice()->andReturn([$mockLicence])->getMock();
        $mockOrganisation->shouldReceive('serialize')->with([])->twice()->andReturn(['name' => 'test']);

        $alert1 = m::mock()->expects('serialize')
            ->with(['reasons' => ['reasonType']])->andReturn(['id' => 1])->getMock();
        $alert2 = m::mock()->expects('serialize')
            ->with(['reasons' => ['reasonType']])->andReturn(['id' => 2])->getMock();
        $mockList = [$alert1, $alert2];
        $alert1->shouldReceive('getOrganisation')->withNoArgs()->twice()
            ->andReturn($mockOrganisation);
        $alert2->shouldReceive('getOrganisation')->withNoArgs()->twice()
            ->andReturn($mockOrganisation);

        $userData = [
            'dataAccess' => [
                'trafficAreas' => ['A', 'B'],
            ],
        ];

        $this->expectedUserDataCacheCall($userData);

        $this->repoMap['CompaniesHouseAlert']
            ->shouldReceive('fetchList')
            ->with($query, Query::HYDRATE_OBJECT)
            ->once()
            ->andReturn($mockList)

            ->shouldReceive('fetchCount')
            ->with($query)->once()
            ->andReturn(2)
            ->shouldReceive('getReasonValueOptions')->withNoArgs()
            ->once()
            ->andReturn(['foo' => 'bar']);

        $result = $this->sut->handleQuery($query);

        $expected = [
            'result' => [
                ['id' => 1,'licence' => ['licNo' => 'test'], 'organisation' => ['name' => 'test']],
                ['id' => 2, 'licence' => ['licNo' => 'test'], 'organisation' => ['name' => 'test']],
            ],
            'count' => 2,
            'valueOptions' => [
                'companiesHouseAlertReason' => [
                    'foo' => 'bar',
                ],
            ],
        ];

        $this->assertEquals($expected, $result);
    }
}
