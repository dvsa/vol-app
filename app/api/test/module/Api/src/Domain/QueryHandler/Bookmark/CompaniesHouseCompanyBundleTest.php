<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Bookmark;

use Dvsa\Olcs\Api\Domain\Query\Bookmark\CompaniesHouseCompanyBundle as Qry;
use Dvsa\Olcs\Api\Domain\QueryHandler\Bookmark\CompaniesHouseCompanyBundle;
use Dvsa\Olcs\Api\Domain\Repository\CompaniesHouseCompany;
use Dvsa\Olcs\Api\Domain\Repository\Licence;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Licence\Licence as LicenceEntity;
use Dvsa\Olcs\Api\Entity\CompaniesHouse\CompaniesHouseCompany as CompaniesHouseCompanyEntity;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;

final class CompaniesHouseCompanyBundleTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new CompaniesHouseCompanyBundle();
        $this->mockRepo('CompaniesHouseCompany', CompaniesHouseCompany::class);
        $this->mockRepo('Licence', Licence::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $licenceEntity = m::mock(LicenceEntity::class);
        $companiesHouseCompanyEntity = m::mock(CompaniesHouseCompanyEntity::class);

        $organisation = m::mock(Organisation::class);
        $licenceEntity->expects('getOrganisation')->withNoArgs()->andReturn($organisation);
        $organisation->expects('getCompanyOrLlpNo')->withNoArgs()->andReturn(12345678);

        $this->repoMap['CompaniesHouseCompany']->shouldReceive('getLatestByCompanyNumber')->with(12345678)->once()
            ->andReturn($companiesHouseCompanyEntity);

        $this->repoMap['Licence']->expects('fetchById')->with(111)
            ->andReturn($licenceEntity);

        $companiesHouseCompanyEntity->shouldReceive('serialize')->with([])->once()
            ->andReturn(['SERIALIZED']);

        $query = Qry::create(['id' => 111, 'bundle' => []]);

        $this->assertSame(['SERIALIZED'], $this->sut->handleQuery($query));
    }
}
