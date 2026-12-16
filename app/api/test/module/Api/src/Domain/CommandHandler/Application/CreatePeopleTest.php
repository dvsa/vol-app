<?php

declare(strict_types=1);

/**
 * CreatePeopleTest
 *
 * @author Mat Evans <mat.evans@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Application;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Domain\CommandHandler\Application\CreatePeople as CommandHandler;
use Dvsa\Olcs\Api\Domain\Repository\ApplicationOrganisationPerson as ApplicationOrganisationPersonRepo;
use Dvsa\Olcs\Api\Domain\Repository\Application as ApplicationRepo;
use Dvsa\Olcs\Api\Domain\Repository\OrganisationPerson as OrganisationPersonRepo;
use Dvsa\Olcs\Api\Domain\Repository\Person as PersonRepo;
use Dvsa\Olcs\Api\Entity\Licence\Licence as LicenceEntity;
use Dvsa\Olcs\Api\Domain\Exception\ValidationException;
use Dvsa\Olcs\Api\Entity\Person\Person;
use Dvsa\Olcs\Api\Entity\System\FeatureToggle;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Service\CompaniesHouse\CompaniesHousePeople;
use Dvsa\Olcs\Api\Service\Toggle\ToggleService;
use Dvsa\Olcs\CompaniesHouse\Service\Exception\ServiceException;
use Dvsa\Olcs\CompaniesHouse\Service\PeopleLookup;
use Mockery as m;
use Dvsa\Olcs\Transfer\Command\Application\CreatePeople as Command;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;

/**
 * CreatePeopleTest
 *
 * @author Mat Evans <mat.evans@valtech.co.uk>
 */
final class CreatePeopleTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new CommandHandler();
        $this->mockRepo('Application', ApplicationRepo::class);
        $this->mockRepo('OrganisationPerson', OrganisationPersonRepo::class);
        $this->mockRepo('ApplicationOrganisationPerson', ApplicationOrganisationPersonRepo::class);
        $this->mockRepo('Person', PersonRepo::class);
        $this->mockedSmServices[PeopleLookup::class] = m::mock(PeopleLookup::class);
        $this->mockedSmServices[ToggleService::class] = m::mock(ToggleService::class);
        $this->mockedSmServices[CompaniesHousePeople::class] = new CompaniesHousePeople(
            $this->mockedSmServices[ToggleService::class]
        );

        parent::setUp();
    }

    #[\Override]
    protected function initReferences(): void
    {
        $this->refData = [
            'title_mr', 'title_dr', 'org_t_llp', 'org_t_p', 'org_t_rc'
        ];

        $this->references = [];

        parent::initReferences();
    }

    public function testHandleCommandNoDelta(): void
    {
        $data = [
            'id' => 52,
            'forename' => 'Foo',
            'familyName' => 'Bar',
            'title' => 'title_mr',
            'birthDate' => '1966-05-21',
            'otherName' => 'Jerry',
            'position' => 'CFO',
        ];
        $command = Command::create($data);

        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $organisation->setType($this->refData['org_t_p']);
        $licence = new LicenceEntity($organisation, new RefData());
        $application = new \Dvsa\Olcs\Api\Entity\Application\Application($licence, new RefData(), 0);
        $application->setId(52);

        $this->repoMap['Application']->shouldReceive('fetchUsingId')->with($command)->once()->andReturn($application);

        $this->repoMap['Person']->shouldReceive('save')->once()->andReturnUsing(
            function (\Dvsa\Olcs\Api\Entity\Person\Person $person) use ($data) {
                $this->assertSame($data['forename'], $person->getForename());
                $this->assertSame($data['familyName'], $person->getFamilyName());
                $this->assertSame($this->refData[$data['title']], $person->getTitle());
                $this->assertEquals(new \DateTime($data['birthDate']), $person->getBirthDate());
                $this->assertSame($data['otherName'], $person->getOtherName());
                $person->setId(753);
            }
        );

        $this->repoMap['OrganisationPerson']->shouldReceive('save')->once()->andReturnUsing(
            function (\Dvsa\Olcs\Api\Entity\Organisation\OrganisationPerson $op) use ($data, $organisation) {
                $this->assertSame($organisation, $op->getOrganisation());
                $this->assertSame(753, $op->getPerson()->getId());
                $this->assertSame('CFO', $op->getPosition());
                $op->setId(43);
            }
        );

        $this->expectedSideEffect(
            \Dvsa\Olcs\Api\Domain\Command\Application\UpdateApplicationCompletion::class,
            ['section' => 'people', 'id' => 52],
            new \Dvsa\Olcs\Api\Domain\Command\Result()
        );

        $result = $this->sut->handleCommand($command);

        $this->assertSame(['organisatonPerson' => 43, 'person' => 753], $result->getIds());
    }

    public function testHandleCommandDelta(): void
    {
        $data = [
            'id' => 52,
            'forename' => 'Foo',
            'familyName' => 'Bar',
            'title' => 'title_mr',
            'birthDate' => '1966-05-21',
            'otherName' => 'Jerry',
            'position' => 'CFO',
        ];
        $command = Command::create($data);

        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $organisation->setType($this->refData['org_t_llp']);
        $licence = new LicenceEntity($organisation, new RefData());
        $application = new \Dvsa\Olcs\Api\Entity\Application\Application($licence, new RefData(), 1);
        $application->setId(52);

        $this->repoMap['Application']->shouldReceive('fetchUsingId')->with($command)->once()->andReturn($application);

        $this->repoMap['Person']->shouldReceive('save')->once()->andReturnUsing(
            function (\Dvsa\Olcs\Api\Entity\Person\Person $person) use ($data) {
                $this->assertSame($data['forename'], $person->getForename());
                $this->assertSame($data['familyName'], $person->getFamilyName());
                $this->assertSame($this->refData[$data['title']], $person->getTitle());
                $this->assertEquals(new \DateTime($data['birthDate']), $person->getBirthDate());
                $this->assertSame($data['otherName'], $person->getOtherName());
                $person->setId(753);
            }
        );

        $this->repoMap['ApplicationOrganisationPerson']->shouldReceive('save')->once()->andReturnUsing(
            function (\Dvsa\Olcs\Api\Entity\Application\ApplicationOrganisationPerson $aop) use (
                $data,
                $organisation,
                $application
            ) {
                $this->assertSame('A', $aop->getAction());
                $this->assertSame($organisation, $aop->getOrganisation());
                $this->assertSame($application, $aop->getApplication());
                $this->assertSame(753, $aop->getPerson()->getId());
                $this->assertSame($data['position'], $aop->getPosition());
                $aop->setId(43);
            }
        );

        $this->expectedSideEffect(
            \Dvsa\Olcs\Api\Domain\Command\Application\UpdateApplicationCompletion::class,
            ['section' => 'people', 'id' => 52],
            new \Dvsa\Olcs\Api\Domain\Command\Result()
        );

        $result = $this->sut->handleCommand($command);

        $this->assertSame(['applicationOrganisationPerson' => 43, 'person' => 753], $result->getIds());
    }

    public function testCompaniesHouseOfficerDetailsReplaceWhatWasPosted(): void
    {
        $command = $this->companiesHouseCommand(['birthDate' => '1985-03-14', 'title' => 'title_dr']);
        $this->companiesHouseApplication($command, []);

        $this->mockedSmServices[PeopleLookup::class]->shouldReceive('getPerson')
            ->with('01234567', 'aB1_cD2-e')->once()->andReturn($this->officer());

        $this->repoMap['Person']->shouldReceive('save')->once()->andReturnUsing(
            function (Person $person) {
                $this->assertSame('Jordan Lee', $person->getForename());
                $this->assertSame('SMITHSON', $person->getFamilyName());
                $this->assertSame('Jo SMYTH', $person->getOtherName());
                $this->assertSame($this->refData['title_mr'], $person->getTitle());
                $this->assertEquals(new \DateTime('1985-03-14'), $person->getBirthDate());
                $this->assertSame('aB1_cD2-e', $person->getCompaniesHouseOfficerId());
                $person->setId(753);
            }
        );
        $this->repoMap['OrganisationPerson']->shouldReceive('save')->once()->andReturnNull();
        $this->expectedSideEffect(
            \Dvsa\Olcs\Api\Domain\Command\Application\UpdateApplicationCompletion::class,
            ['section' => 'people', 'id' => 52],
            new \Dvsa\Olcs\Api\Domain\Command\Result()
        );

        $this->assertSame(753, $this->sut->handleCommand($command)->getId('person'));
    }

    public function testPostedTitleIsUsedWhenCompaniesHouseHasNone(): void
    {
        $command = $this->companiesHouseCommand(['birthDate' => '1985-03-14', 'title' => 'title_dr']);
        $this->companiesHouseApplication($command, []);

        $this->mockedSmServices[PeopleLookup::class]->expects('getPerson')->with('01234567', 'aB1_cD2-e')
            ->andReturn(['title' => null] + $this->officer());

        $this->repoMap['Person']->shouldReceive('save')->once()->andReturnUsing(
            fn(Person $person) => $this->assertSame($this->refData['title_dr'], $person->getTitle())
        );
        $this->repoMap['OrganisationPerson']->shouldReceive('save')->once()->andReturnNull();
        $this->expectedSideEffect(
            \Dvsa\Olcs\Api\Domain\Command\Application\UpdateApplicationCompletion::class,
            ['section' => 'people', 'id' => 52],
            new \Dvsa\Olcs\Api\Domain\Command\Result()
        );

        $this->sut->handleCommand($command);
    }

    public function testABlankOfficerIsAnOrdinaryPerson(): void
    {
        $command = Command::create(
            ['id' => 52, 'forename' => 'Foo', 'familyName' => 'Bar', 'companiesHouseOfficer' => '']
        );
        $this->companiesHouseApplication($command, []);

        $this->mockedSmServices[PeopleLookup::class]->shouldReceive('getPerson')->never();
        $this->repoMap['Person']->shouldReceive('save')->once()->andReturnUsing(
            function (Person $person) {
                $this->assertSame('Foo', $person->getForename());
                $this->assertFalse($person->isFromCompaniesHouse());
            }
        );
        $this->repoMap['OrganisationPerson']->shouldReceive('save')->once()->andReturnNull();
        $this->expectedSideEffect(
            \Dvsa\Olcs\Api\Domain\Command\Application\UpdateApplicationCompletion::class,
            ['section' => 'people', 'id' => 52],
            new \Dvsa\Olcs\Api\Domain\Command\Result()
        );

        $this->sut->handleCommand($command);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpRejected')]
    public function testCompaniesHouseOfficerIsRejected(
        array $commandData,
        bool $toggle,
        string $orgType,
        mixed $lookupResult,
        ?string $existingOfficerId,
        string $expectedError,
        int $isVariation = 0
    ): void {
        $command = $this->companiesHouseCommand($commandData);
        $existing = [];

        if ($existingOfficerId !== null) {
            $person = new Person();
            $person->setId(9)->setCompaniesHouseOfficerId($existingOfficerId);
            $organisationPerson = new \Dvsa\Olcs\Api\Entity\Organisation\OrganisationPerson();
            $organisationPerson->setPerson($person);
            $existing[] = $organisationPerson;
        }

        $this->companiesHouseApplication($command, $existing, $toggle, $orgType, $isVariation);

        if ($lookupResult instanceof \Throwable) {
            $this->mockedSmServices[PeopleLookup::class]->expects('getPerson')
                ->with('01234567', 'aB1_cD2-e')->andThrow($lookupResult);
        } else {
            $this->mockedSmServices[PeopleLookup::class]->shouldReceive('getPerson')->andReturn($lookupResult);
        }

        $this->repoMap['Person']->shouldReceive('save')->never();

        try {
            $this->sut->handleCommand($command);
            $this->fail('Expected a validation error');
        } catch (ValidationException $exception) {
            $this->assertSame([$expectedError], $exception->getMessages());
        }
    }

    public static function dpRejected(): array
    {
        $officer = self::officer();

        return [
            'toggle off' => [
                ['birthDate' => '1985-03-14'], false, 'org_t_rc', $officer, null,
                CommandHandler::ERROR_OFFICER_NOT_FOUND,
            ],
            'not a company' => [
                ['birthDate' => '1985-03-14'], true, 'org_t_p', $officer, null,
                CommandHandler::ERROR_OFFICER_NOT_FOUND,
            ],
            'officer not at the company' => [
                ['birthDate' => '1985-03-14'], true, 'org_t_rc', null, null,
                CommandHandler::ERROR_OFFICER_NOT_FOUND,
            ],
            'an officer id of 0 is looked up, not taken as none' => [
                ['birthDate' => '1985-03-14', 'companiesHouseOfficer' => '0'], true, 'org_t_rc', null, null,
                CommandHandler::ERROR_OFFICER_NOT_FOUND,
            ],
            'companies house down' => [
                ['birthDate' => '1985-03-14'], true, 'org_t_rc', new ServiceException('down'), null,
                CommandHandler::ERROR_COMPANIES_HOUSE_UNAVAILABLE,
            ],
            'already added' => [
                ['birthDate' => '1985-03-14'], true, 'org_t_rc', $officer, 'aB1_cD2-e',
                CommandHandler::ERROR_OFFICER_ALREADY_ADDED,
            ],
            'wrong month' => [
                ['birthDate' => '1985-04-14'], true, 'org_t_rc', $officer, null,
                CommandHandler::ERROR_BIRTH_DATE_MISMATCH,
            ],
            'no date of birth' => [
                [], true, 'org_t_rc', $officer, null,
                CommandHandler::ERROR_BIRTH_DATE_MISMATCH,
            ],
            'variation' => [
                ['birthDate' => '1985-03-14'], true, 'org_t_rc', $officer, null,
                CommandHandler::ERROR_OFFICER_NOT_FOUND, 1,
            ],
            'companies house unreachable' => [
                ['birthDate' => '1985-03-14'], true, 'org_t_rc',
                new \Laminas\Http\Client\Adapter\Exception\TimeoutException('timed out'), null,
                CommandHandler::ERROR_COMPANIES_HOUSE_UNAVAILABLE,
            ],
        ];
    }

    private function companiesHouseCommand(array $data): Command
    {
        return Command::create(
            $data + [
                'id' => 52,
                'forename' => 'Posted',
                'familyName' => 'Name',
                'otherName' => 'Posted other',
                'companiesHouseOfficer' => 'aB1_cD2-e',
            ]
        );
    }

    private function companiesHouseApplication(
        Command $command,
        array $organisationPersons,
        bool $toggle = true,
        string $orgType = 'org_t_rc',
        int $isVariation = 0
    ): void {
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $organisation->setId(7)->setType($this->refData[$orgType])->setCompanyOrLlpNo('1234567');
        $organisation->setOrganisationPersons(new ArrayCollection($organisationPersons));
        $licence = new LicenceEntity($organisation, new RefData());
        $application = new \Dvsa\Olcs\Api\Entity\Application\Application($licence, new RefData(), $isVariation);
        $application->setId(52);

        $this->repoMap['Application']->expects('fetchUsingId')->with($command)->andReturn($application);
        $this->mockedSmServices[ToggleService::class]->shouldReceive('isEnabled')
            ->with(FeatureToggle::COMPANIES_HOUSE_PEOPLE_IMPORT)->andReturn($toggle);
    }

    private static function officer(): array
    {
        return [
            'officerId' => 'aB1_cD2-e',
            'title' => 'title_mr',
            'forename' => 'Jordan Lee',
            'familyName' => 'SMITHSON',
            'otherName' => 'Jo SMYTH',
            'birthMonth' => 3,
            'birthYear' => 1985,
        ];
    }
}
