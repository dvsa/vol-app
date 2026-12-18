<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Application;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Domain\QueryHandler\Application\CompaniesHouseOfficers;
use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Api\Entity;
use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Application\ApplicationOrganisationPerson;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Entity\System\FeatureToggle;
use Dvsa\Olcs\Api\Service\CompaniesHouse\CompaniesHousePeople;
use Dvsa\Olcs\Api\Service\Toggle\ToggleService;
use Dvsa\Olcs\CompaniesHouse\Service\Exception\RateLimitException;
use Dvsa\Olcs\CompaniesHouse\Service\PeopleLookup;
use Dvsa\Olcs\Transfer\Query\Application\CompaniesHouseOfficers as Query;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;

#[\PHPUnit\Framework\Attributes\CoversClass(CompaniesHouseOfficers::class)]
final class CompaniesHouseOfficersTest extends QueryHandlerTestCase
{
    private const int APP_ID = 111;

    /** @var CompaniesHouseOfficers */
    protected $sut;

    private Organisation $organisation;

    private Application $application;

    public function setUp(): void
    {
        $this->sut = new CompaniesHouseOfficers();
        $this->mockRepo('Application', Repository\Application::class);
        $this->mockedSmServices[PeopleLookup::class] = m::mock(PeopleLookup::class);
        $this->mockedSmServices[ToggleService::class] = m::mock(ToggleService::class);
        $this->mockedSmServices[CompaniesHousePeople::class] = new CompaniesHousePeople(
            $this->mockedSmServices[ToggleService::class]
        );
        $this->mockedSmServices[ToggleService::class]->shouldReceive('isEnabled')
            ->with(FeatureToggle::COMPANIES_HOUSE_PEOPLE_IMPORT)->andReturnTrue();

        parent::setUp();
    }

    public function testOfficersAreReturnedWithExistingPeopleMarked(): void
    {
        $query = $this->expectApplication(Organisation::ORG_TYPE_REGISTERED_COMPANY, ' 12345678 ');

        $this->mockedSmServices[PeopleLookup::class]->shouldReceive('getPeople')->with('12345678')->once()->andReturn(
            [
                $this->officer('Jordan Lee', 'SMITHSON', 3, 1985),
                $this->officer('Sian', 'JONES', 1, 1980),
                $this->officer('Removed', 'PERSON', 2, 1970),
                $this->officer('Wrong', 'MONTH', 3, 1975),
                $this->officer('No', 'BIRTHDATE', 4, 1960),
                $this->officer('Zoë', 'MÜLLER', 5, 1990),
                ['name' => 'HOLDINGS LIMITED', 'role' => 'corporate-director', 'isCorporate' => true],
            ]
        );

        $removed = $this->person(3, 'Removed', 'Person', '1970-02-10');
        $beforeEdit = $this->person(4, 'Old', 'Name', '1980-01-05');

        $this->expectPeople(
            [
                $this->person(1, 'jordan', 'Smithson', '1985-03-01'),
                $removed,
                $beforeEdit,
                $this->person(5, 'Wrong', 'Month', '1975-04-01'),
                $this->person(6, 'No', 'Birthdate', null),
                $this->person(8, 'ZOË', 'Müller', '1990-05-09'),
            ],
            [
                $this->applicationPerson(ApplicationOrganisationPerson::ACTION_DELETE, $removed),
                $this->applicationPerson(
                    ApplicationOrganisationPerson::ACTION_UPDATE,
                    $this->person(7, 'Sian', 'Jones', '1980-01-05'),
                    $beforeEdit
                ),
            ]
        );

        $result = $this->sut->handleQuery($query);

        $this->assertSame(7, $result['count']);
        $this->assertSame(
            [
                'SMITHSON' => true,
                'JONES' => true,
                'PERSON' => false,
                'MONTH' => false,
                'BIRTHDATE' => true,
                'MÜLLER' => true,
            ],
            array_column(array_slice($result['result'], 0, 6), 'alreadyAdded', 'familyName')
        );
        $this->assertFalse($result['result'][6]['alreadyAdded']);
    }

    public function testAnImportedPersonIsMatchedByOfficerId(): void
    {
        $query = $this->expectApplication(Organisation::ORG_TYPE_REGISTERED_COMPANY, '12345678');

        $this->mockedSmServices[PeopleLookup::class]->expects('getPeople')->with('12345678')->andReturn(
            [['officerId' => 'aB1_cD2-e'] + $this->officer('Jordan Lee', 'SMITHSON', 3, 1985)]
        );

        $imported = $this->person(1, 'Renamed', 'Since', '1985-03-14');
        $imported->setCompaniesHouseOfficerId('aB1_cD2-e');
        $this->expectPeople([$imported]);

        $this->assertTrue($this->sut->handleQuery($query)['result'][0]['alreadyAdded']);
    }

    public function testNamesakesArePairedByMonthOfBirth(): void
    {
        $query = $this->expectApplication(Organisation::ORG_TYPE_REGISTERED_COMPANY, '12345678');

        $this->mockedSmServices[PeopleLookup::class]->expects('getPeople')->with('12345678')->andReturn(
            [
                $this->officer('John', 'SMITH', 3, 1950),
                $this->officer('John', 'SMITH', 6, 1980),
            ]
        );
        $this->expectPeople(
            [
                $this->person(1, 'John', 'Smith', '1980-06-02'),
                $this->person(2, 'John', 'Smith', '1950-03-09'),
            ]
        );

        $this->assertSame(
            [true, true],
            array_column($this->sut->handleQuery($query)['result'], 'alreadyAdded')
        );
    }

    public function testSingleOfficerIsReturnedWithoutTouchingExistingPeople(): void
    {
        $query = $this->expectApplication(Organisation::ORG_TYPE_REGISTERED_COMPANY, '12345678', 'aB1_cD2-e');
        $officer = $this->officer('Jordan', 'SMITHSON', 3, 1985);

        $this->mockedSmServices[PeopleLookup::class]
            ->shouldReceive('getPerson')->with('12345678', 'aB1_cD2-e')->once()->andReturn($officer);
        $this->mockedSmServices[PeopleLookup::class]->shouldReceive('getPeople')->never();

        $this->assertSame(['count' => 1, 'result' => [$officer]], $this->sut->handleQuery($query));
    }

    public function testUnknownSingleOfficerReturnsNothing(): void
    {
        $query = $this->expectApplication(Organisation::ORG_TYPE_REGISTERED_COMPANY, '12345678', 'nobody');

        $this->mockedSmServices[PeopleLookup::class]
            ->shouldReceive('getPerson')->with('12345678', 'nobody')->once()->andReturnNull();

        $this->assertSame(['count' => 0, 'result' => []], $this->sut->handleQuery($query));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpNotLookedUp')]
    public function testNothingIsLookedUpWithoutACompany(
        string $orgType,
        ?string $companyNumber,
        int $isVariation
    ): void {
        $query = $this->expectApplication($orgType, $companyNumber, null, $isVariation);

        $this->mockedSmServices[PeopleLookup::class]->shouldReceive('getPeople')->never();

        $this->assertSame(['count' => 0, 'result' => []], $this->sut->handleQuery($query));
    }

    public static function dpNotLookedUp(): array
    {
        return [
            'no company number' => [Organisation::ORG_TYPE_REGISTERED_COMPANY, null, 0],
            'blank company number' => [Organisation::ORG_TYPE_LLP, '  ', 0],
            'not a company number' => [Organisation::ORG_TYPE_LLP, '12/45?78', 0],
            'sole trader' => [Organisation::ORG_TYPE_SOLE_TRADER, '12345678', 0],
            'partnership' => [Organisation::ORG_TYPE_PARTNERSHIP, '12345678', 0],
            'variation' => [Organisation::ORG_TYPE_REGISTERED_COMPANY, '12345678', 1],
        ];
    }

    public function testServiceFailure(): void
    {
        $query = $this->expectApplication(Organisation::ORG_TYPE_LLP, 'OC123456');

        $this->mockedSmServices[PeopleLookup::class]
            ->shouldReceive('getPeople')
            ->with('OC123456')->once()->andThrow(new RateLimitException('Rate limit exceeded'));

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Rate limit exceeded');

        $this->sut->handleQuery($query);
    }

    public function testAShortCompanyNumberIsPaddedWithLeadingZeros(): void
    {
        $query = $this->expectApplication(Organisation::ORG_TYPE_REGISTERED_COMPANY, '3127414');

        $this->mockedSmServices[PeopleLookup::class]->shouldReceive('getPeople')->with('03127414')->once()
            ->andReturn([]);

        $this->assertSame(['count' => 0, 'result' => []], $this->sut->handleQuery($query));
    }

    private function expectApplication(
        string $orgType,
        ?string $companyNumber,
        ?string $officer = null,
        int $isVariation = 0
    ): Query {
        $query = Query::create(['id' => self::APP_ID, 'officer' => $officer]);

        $this->organisation = new Organisation();
        $this->organisation->setType(new Entity\System\RefData($orgType))->setCompanyOrLlpNo($companyNumber);

        $licence = new Entity\Licence\Licence($this->organisation, new Entity\System\RefData());
        $this->application = new Application($licence, new Entity\System\RefData(), $isVariation);
        $this->application->setId(self::APP_ID);

        $this->repoMap['Application']->expects('fetchUsingId')->with($query)->andReturn($this->application);

        return $query;
    }

    /**
     * @param Entity\Person\Person[] $organisationPeople
     * @param ApplicationOrganisationPerson[] $applicationPeople
     */
    private function expectPeople(array $organisationPeople, array $applicationPeople = []): void
    {
        $organisationPersons = array_map(
            static function (Entity\Person\Person $person) {
                $organisationPerson = new Entity\Organisation\OrganisationPerson();
                $organisationPerson->setPerson($person);

                return $organisationPerson;
            },
            $organisationPeople
        );

        $this->organisation->setOrganisationPersons(new ArrayCollection($organisationPersons));
        $this->application->setApplicationOrganisationPersons(new ArrayCollection($applicationPeople));
    }

    private function officer(string $forename, string $familyName, int $month, int $year): array
    {
        return [
            'isCorporate' => false,
            'forename' => $forename,
            'familyName' => $familyName,
            'birthMonth' => $month,
            'birthYear' => $year,
        ];
    }

    private function person(int $id, string $forename, string $familyName, ?string $birthDate): Entity\Person\Person
    {
        $person = new Entity\Person\Person();
        $person->setId($id)->setForename($forename)->setFamilyName($familyName)->setBirthDate($birthDate);

        return $person;
    }

    private function applicationPerson(
        string $action,
        Entity\Person\Person $person,
        ?Entity\Person\Person $original = null
    ): ApplicationOrganisationPerson {
        $applicationPerson = new ApplicationOrganisationPerson($this->application, $this->organisation, $person);
        $applicationPerson->setAction($action);
        $applicationPerson->setOriginalPerson($original);

        return $applicationPerson;
    }
}
