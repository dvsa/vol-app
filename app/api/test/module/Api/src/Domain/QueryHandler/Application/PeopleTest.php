<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Application;

use DMS\PHPUnitExtensions\ArraySubset\Assert;
use Dvsa\Olcs\Api\Domain\QueryHandler\Application\People;
use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Api\Entity;
use Dvsa\Olcs\Api\Entity\Licence\Licence as LicenceEntity;
use Dvsa\Olcs\Transfer\Query\Application\People as Query;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Service\CompaniesHouse\CompaniesHousePeople;
use Dvsa\Olcs\Api\Service\Toggle\ToggleService;

/**
 * @author Mat Evans <mat.evans@valtech.co.uk>
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Domain\QueryHandler\Application\People::class)]
final class PeopleTest extends QueryHandlerTestCase
{
    /** @var  People */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = new People();

        $this->mockRepo('Application', Repository\Application::class);
        $this->mockRepo('Licence', Repository\Licence::class);
        $this->mockRepo('OrganisationPerson', Repository\OrganisationPerson::class);
        $this->mockRepo('ApplicationOrganisationPerson', Repository\ApplicationOrganisationPerson::class);
        $this->mockedSmServices[ToggleService::class] = m::mock(ToggleService::class);
        $this->mockedSmServices[CompaniesHousePeople::class] = new CompaniesHousePeople(
            $this->mockedSmServices[ToggleService::class]
        );

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $orgId = 923;
        $appId = 111;

        $query = Query::create(['id' => $appId]);

        $organisation = new Entity\Organisation\Organisation();
        $organisation->setId($orgId)->setType(new Entity\System\RefData());

        $licence = new \Dvsa\Olcs\Api\Entity\Licence\Licence($organisation, new Entity\System\RefData());
        $licence->setId(432);

        $application = new Entity\Application\Application(
            $licence,
            new Entity\System\RefData(),
            1
        );
        $application->setId($appId);

        $mockOp = m::mock()
            ->shouldReceive('serialize')->with(['person' => ['title']])->once()->andReturn(['OP'])
            ->getMock();

        $mockAop = m::mock()
            ->shouldReceive('serialize')->with(['person', 'originalPerson'])->once()->andReturn(['AOP'])
            ->getMock();

        $this->repoMap['Application']->expects('fetchUsingId')->with($query)->andReturn($application);
        $this->repoMap['OrganisationPerson']
            ->expects('fetchListForOrganisation')->with($orgId)->andReturn([$mockOp]);
        $this->repoMap['ApplicationOrganisationPerson']
            ->expects('fetchListForApplication')->with($appId)->andReturn([$mockAop]);

        $this->repoMap['Licence']
            ->shouldReceive('fetchByOrganisationIdAndStatuses')
            ->with(
                $orgId,
                [
                    LicenceEntity::LICENCE_STATUS_VALID,
                    LicenceEntity::LICENCE_STATUS_SURRENDERED,
                    LicenceEntity::LICENCE_STATUS_CURTAILED,
                ]
            )
            ->andReturn(['foo', 'bar'])
            ->once()
            ->getMock();

        $response = $this->sut->handleQuery($query);
        $responseArray = $response->serialize();

        $this->assertIsArray($responseArray);
        $this->assertSame(111, $responseArray['id']);
        $this->assertFalse($responseArray['hasInforceLicences']);
        $this->assertFalse($responseArray['isExceptionalType']);
        $this->assertFalse($responseArray['isSoleTrader']);
        $this->assertTrue($responseArray['hasMoreThanOneValidCurtailedOrSuspendedLicences']);
        $this->assertFalse($responseArray['canImportFromCompaniesHouse']);
        $this->assertFalse($responseArray['companiesHouseExplanationRequired']);

        $this->assertIsArray($responseArray['people']);
        $this->assertCount(1, $responseArray['people']);
        $this->assertSame(['OP'], $responseArray['people'][0]);

        $this->assertIsArray($responseArray['application-people']);
        $this->assertCount(1, $responseArray['application-people']);
        $this->assertSame(['AOP'], $responseArray['application-people'][0]);
    }
    #[\PHPUnit\Framework\Attributes\DataProvider('dpCompaniesHouse')]
    public function testCompaniesHouseFlags(
        bool $toggle,
        int $isVariation,
        string $status,
        ?string $officerId,
        bool $expectedCanImport,
        bool $expectedExplanationRequired
    ): void {
        $query = Query::create(['id' => 111]);

        $person = new Entity\Person\Person();
        $person->setId(5)->setCompaniesHouseOfficerId($officerId);
        $organisationPerson = new Entity\Organisation\OrganisationPerson();
        $organisationPerson->setPerson($person);

        $organisation = new Entity\Organisation\Organisation();
        $organisation->setId(923)
            ->setType(new Entity\System\RefData(Entity\Organisation\Organisation::ORG_TYPE_REGISTERED_COMPANY))
            ->setCompanyOrLlpNo('12345678')
            ->setOrganisationPersons(new \Doctrine\Common\Collections\ArrayCollection([$organisationPerson]));

        $licence = new LicenceEntity($organisation, new Entity\System\RefData());
        $application = new Entity\Application\Application($licence, new Entity\System\RefData($status), $isVariation);
        $application->setId(111);

        $this->mockedSmServices[ToggleService::class]->shouldReceive('isEnabled')
            ->with(Entity\System\FeatureToggle::COMPANIES_HOUSE_PEOPLE_IMPORT)->andReturn($toggle);
        $this->repoMap['Application']->expects('fetchUsingId')->with($query)->andReturn($application);
        $this->repoMap['OrganisationPerson']->expects('fetchListForOrganisation')->with(923)->andReturn([]);
        $this->repoMap['ApplicationOrganisationPerson']->expects('fetchListForApplication')->with(111)->andReturn([]);
        $this->repoMap['Licence']->expects('fetchByOrganisationIdAndStatuses')
            ->with(923, [LicenceEntity::LICENCE_STATUS_VALID, LicenceEntity::LICENCE_STATUS_SURRENDERED, LicenceEntity::LICENCE_STATUS_CURTAILED])->andReturn([]);

        $response = $this->sut->handleQuery($query)->serialize();

        $this->assertSame($expectedCanImport, $response['canImportFromCompaniesHouse']);
        $this->assertSame($expectedExplanationRequired, $response['companiesHouseExplanationRequired']);
    }

    public static function dpCompaniesHouse(): array
    {
        $notSubmitted = Entity\Application\Application::APPLICATION_STATUS_NOT_SUBMITTED;
        $underConsideration = Entity\Application\Application::APPLICATION_STATUS_UNDER_CONSIDERATION;

        return [
            'hand-entered person on a new application' => [true, 0, $notSubmitted, null, true, true],
            'everyone imported' => [true, 0, $notSubmitted, 'aB1_cD2-e', true, false],
            'already submitted' => [true, 0, $underConsideration, null, true, false],
            'variation' => [true, 1, $notSubmitted, null, false, false],
            'toggle off' => [false, 0, $notSubmitted, null, false, false],
        ];
    }
}
