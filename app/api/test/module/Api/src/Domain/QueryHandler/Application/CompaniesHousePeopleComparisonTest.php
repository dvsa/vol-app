<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Application;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Domain\QueryHandler\Application\CompaniesHousePeopleComparison;
use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Api\Entity;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Service\CompaniesHouse\CompaniesHousePeople;
use Dvsa\Olcs\Api\Service\Toggle\ToggleService;
use Dvsa\Olcs\CompaniesHouse\Service\Exception\RateLimitException;
use Dvsa\Olcs\CompaniesHouse\Service\PeopleLookup;
use Dvsa\Olcs\Transfer\Query\Application\CompaniesHousePeopleComparison as Query;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;

#[\PHPUnit\Framework\Attributes\CoversClass(CompaniesHousePeopleComparison::class)]
final class CompaniesHousePeopleComparisonTest extends QueryHandlerTestCase
{
    private const int APP_ID = 111;

    /** @var CompaniesHousePeopleComparison */
    protected $sut;

    private Organisation $organisation;

    public function setUp(): void
    {
        $this->sut = new CompaniesHousePeopleComparison();
        $this->mockRepo('Application', Repository\Application::class);
        $this->mockedSmServices[PeopleLookup::class] = m::mock(PeopleLookup::class);
        $this->mockedSmServices[CompaniesHousePeople::class] = new CompaniesHousePeople(
            m::mock(ToggleService::class)
        );

        parent::setUp();
    }

    public function testEachPersonAndOfficerGetsAResult(): void
    {
        $query = $this->expectApplication(Organisation::ORG_TYPE_REGISTERED_COMPANY, '12345678');

        $this->mockedSmServices[PeopleLookup::class]->shouldReceive('getPeople')->with('12345678')->once()->andReturn(
            [
                $this->officer('id-imported', 'SMITHSON, Jordan Lee', 'Jordan Lee', 'SMITHSON', 3, 1985),
                $this->officer('id-typed', 'JONES, Sian', 'Sian', 'JONES', 1, 1980),
                $this->officer('id-differs', 'MONTH, Wrong', 'Wrong', 'MONTH', 3, 1975),
                $this->officer('id-missing', 'ABSENT, Alex', 'Alex', 'ABSENT', 2, 1970),
                ['name' => 'HOLDINGS LIMITED', 'role' => 'corporate-director', 'isCorporate' => true],
            ]
        );

        $imported = $this->person(1, 'Renamed', 'Since', '1985-03-14');
        $imported->setCompaniesHouseOfficerId('id-imported');

        $this->expectPeople(
            [
                $imported,
                $this->person(2, 'sian', 'Jones', '1980-01-05'),
                $this->person(3, 'Wrong', 'Month', '1975-04-01'),
                $this->person(4, 'Only', 'Here', null),
            ]
        );

        $result = $this->sut->handleQuery($query);

        $this->assertSame(6, $result['count']);
        $this->assertSame(
            [
                'SMITHSON, Jordan Lee' => CompaniesHousePeopleComparison::RESULT_MATCH,
                'JONES, Sian' => CompaniesHousePeopleComparison::RESULT_MATCH,
                'MONTH, Wrong' => CompaniesHousePeopleComparison::RESULT_BIRTH_DATE_DIFFERS,
                'ABSENT, Alex' => CompaniesHousePeopleComparison::RESULT_NOT_ON_APPLICATION,
                'HOLDINGS LIMITED' => CompaniesHousePeopleComparison::RESULT_CORPORATE,
                'Only Here' => CompaniesHousePeopleComparison::RESULT_NOT_AT_COMPANIES_HOUSE,
            ],
            array_column($result['result'], 'result', 'name')
        );
        $this->assertSame(
            [
                'name' => 'SMITHSON, Jordan Lee',
                'onApplication' => true,
                'applicationBirthDate' => '1985-03-14',
                'role' => 'director',
                'birthMonth' => 3,
                'birthYear' => 1985,
                'result' => CompaniesHousePeopleComparison::RESULT_MATCH,
            ],
            $result['result'][0]
        );
        $this->assertSame(
            [
                'name' => 'Only Here',
                'onApplication' => true,
                'applicationBirthDate' => null,
                'role' => null,
                'birthMonth' => null,
                'birthYear' => null,
                'result' => CompaniesHousePeopleComparison::RESULT_NOT_AT_COMPANIES_HOUSE,
            ],
            $result['result'][5]
        );
    }

    public function testAPersonIsMatchedToOneOfficerOnly(): void
    {
        $query = $this->expectApplication(Organisation::ORG_TYPE_LLP, 'OC123456');

        $this->mockedSmServices[PeopleLookup::class]->expects('getPeople')->with('OC123456')->andReturn(
            [
                $this->officer('id-1', 'JONES, Sian', 'Sian', 'JONES', 1, 1980),
                $this->officer('id-2', 'JONES, Sian', 'Sian', 'JONES', 1, 1980),
            ]
        );
        $this->expectPeople([$this->person(2, 'Sian', 'Jones', '1980-01-05')]);

        $this->assertSame(
            [
                CompaniesHousePeopleComparison::RESULT_MATCH,
                CompaniesHousePeopleComparison::RESULT_NOT_ON_APPLICATION,
            ],
            array_column($this->sut->handleQuery($query)['result'], 'result')
        );
    }

    public function testNamesakesArePairedByMonthOfBirth(): void
    {
        $query = $this->expectApplication(Organisation::ORG_TYPE_REGISTERED_COMPANY, '12345678');

        $this->mockedSmServices[PeopleLookup::class]->expects('getPeople')->with('12345678')->andReturn(
            [
                $this->officer('id-1', 'SMITH, John', 'John', 'SMITH', 3, 1950),
                $this->officer('id-2', 'SMITH, John', 'John', 'SMITH', 6, 1980),
            ]
        );
        $this->expectPeople(
            [
                $this->person(1, 'John', 'Smith', '1980-06-02'),
                $this->person(2, 'John', 'Smith', '1950-03-09'),
            ]
        );

        $result = $this->sut->handleQuery($query)['result'];

        $this->assertSame(
            [CompaniesHousePeopleComparison::RESULT_MATCH, CompaniesHousePeopleComparison::RESULT_MATCH],
            array_column($result, 'result')
        );
        $this->assertSame(['1950-03-09', '1980-06-02'], array_column($result, 'applicationBirthDate'));
    }

    public function testAnImportedPersonIsFlaggedWhenTheRegistersMonthOfBirthHasChanged(): void
    {
        $query = $this->expectApplication(Organisation::ORG_TYPE_REGISTERED_COMPANY, '12345678');

        $this->mockedSmServices[PeopleLookup::class]->expects('getPeople')->with('12345678')->andReturn(
            [$this->officer('id-imported', 'SMITHSON, Jordan Lee', 'Jordan Lee', 'SMITHSON', 4, 1985)]
        );

        $imported = $this->person(1, 'Jordan Lee', 'Smithson', '1985-03-14');
        $imported->setCompaniesHouseOfficerId('id-imported');
        $this->expectPeople([$imported]);

        $this->assertSame(
            [CompaniesHousePeopleComparison::RESULT_BIRTH_DATE_DIFFERS],
            array_column($this->sut->handleQuery($query)['result'], 'result')
        );
    }

    public function testNothingIsLookedUpWithoutACompany(): void
    {
        $query = $this->expectApplication(Organisation::ORG_TYPE_PARTNERSHIP, '12345678');

        $this->mockedSmServices[PeopleLookup::class]->shouldReceive('getPeople')->never();

        $this->assertSame(['count' => 0, 'result' => []], $this->sut->handleQuery($query));
    }

    public function testServiceFailure(): void
    {
        $query = $this->expectApplication(Organisation::ORG_TYPE_LLP, 'OC123456');

        $this->mockedSmServices[PeopleLookup::class]
            ->expects('getPeople')->with('OC123456')->andThrow(new RateLimitException('Rate limit exceeded'));

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Rate limit exceeded');

        $this->sut->handleQuery($query);
    }

    private function expectApplication(string $orgType, ?string $companyNumber): Query
    {
        $query = Query::create(['id' => self::APP_ID]);

        $this->organisation = new Organisation();
        $this->organisation->setType(new Entity\System\RefData($orgType))->setCompanyOrLlpNo($companyNumber);

        $licence = new Entity\Licence\Licence($this->organisation, new Entity\System\RefData());
        $application = new Entity\Application\Application($licence, new Entity\System\RefData(), 1);
        $application->setId(self::APP_ID);

        $this->repoMap['Application']->expects('fetchUsingId')->with($query)->andReturn($application);

        return $query;
    }

    private function officer(
        string $officerId,
        string $name,
        string $forename,
        string $familyName,
        int $month,
        int $year
    ): array {
        return [
            'officerId' => $officerId,
            'name' => $name,
            'role' => 'director',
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

    /**
     * @param Entity\Person\Person[] $people
     */
    private function expectPeople(array $people): void
    {
        $organisationPersons = array_map(
            static function (Entity\Person\Person $person) {
                $organisationPerson = new Entity\Organisation\OrganisationPerson();
                $organisationPerson->setPerson($person);

                return $organisationPerson;
            },
            $people
        );

        $this->organisation->setOrganisationPersons(new ArrayCollection($organisationPersons));
    }
}
