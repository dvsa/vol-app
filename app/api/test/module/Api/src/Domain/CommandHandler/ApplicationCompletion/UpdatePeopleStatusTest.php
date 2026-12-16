<?php

declare(strict_types=1);

/**
 * Update People Status Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\ApplicationCompletion;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Domain\Command\ApplicationCompletion\UpdatePeopleStatus as Cmd;
use Dvsa\Olcs\Api\Domain\CommandHandler\ApplicationCompletion\UpdatePeopleStatus;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Application\ApplicationCompletion as ApplicationCompletionEntity;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Application\ApplicationOrganisationPerson;
use Dvsa\Olcs\Api\Entity\Organisation\OrganisationPerson;
use Dvsa\Olcs\Api\Entity\Person\Person;
use Dvsa\Olcs\Api\Entity\System\FeatureToggle;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Service\CompaniesHouse\CompaniesHousePeople;
use Dvsa\Olcs\Api\Service\Toggle\ToggleService;

/**
 * Update People Status Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class UpdatePeopleStatusTest extends AbstractUpdateStatusTestCase
{
    private Organisation&m\MockInterface $organisation;

    protected $section = 'People';

    public function setUp(): void
    {
        $this->sut = new UpdatePeopleStatus();
        $this->command = Cmd::create(['id' => 111]);
        $this->mockedSmServices[ToggleService::class] = m::mock(ToggleService::class);
        $this->mockedSmServices[CompaniesHousePeople::class] = new CompaniesHousePeople(
            $this->mockedSmServices[ToggleService::class]
        );

        parent::setUp();

        $this->organisation = m::mock(Organisation::class)->makePartial();
        $this->organisation->initCollections();
        $this->licence->setOrganisation($this->organisation);
        $this->application->setApplicationOrganisationPersons(new \Doctrine\Common\Collections\ArrayCollection());
    }

    public function testHandleCommandWithChange(): void
    {
        $this->organisation->setOrganisationPersons(new ArrayCollection());
        $this->applicationCompletion->setPeopleStatus(ApplicationCompletionEntity::STATUS_NOT_STARTED);

        $this->expectStatusChange(ApplicationCompletionEntity::STATUS_INCOMPLETE);
    }

    public function testHandleCommandWithoutChange(): void
    {
        $this->organisation->setOrganisationPersons(new ArrayCollection());
        $this->applicationCompletion->setPeopleStatus(ApplicationCompletionEntity::STATUS_INCOMPLETE);

        $this->expectStatusUnchanged(ApplicationCompletionEntity::STATUS_INCOMPLETE);
    }

    public function testHandleCommandDeletedAop(): void
    {
        $this->applicationCompletion->setPeopleStatus(ApplicationCompletionEntity::STATUS_NOT_STARTED);

        $this->organisation->setOrganisationPersons(new ArrayCollection(['foo']));

        $aop1 = m::mock(\Dvsa\Olcs\Api\Entity\Application\ApplicationOrganisationPerson::class)->makePartial();
        $aop1->setAction('D');
        $this->application->setApplicationOrganisationPersons(
            new \Doctrine\Common\Collections\ArrayCollection([$aop1])
        );

        $this->expectStatusChange(ApplicationCompletionEntity::STATUS_INCOMPLETE);
    }

    public function testHandleCommand(): void
    {
        $this->applicationCompletion->setPeopleStatus(ApplicationCompletionEntity::STATUS_NOT_STARTED);

        $this->organisation->setOrganisationPersons(['foo']);

        $aop1 = m::mock(\Dvsa\Olcs\Api\Entity\Application\ApplicationOrganisationPerson::class)->makePartial();
        $aop1->setAction('D');
        $aop2 = m::mock(\Dvsa\Olcs\Api\Entity\Application\ApplicationOrganisationPerson::class)->makePartial();
        $aop2->setAction('A');
        $this->application->setApplicationOrganisationPersons(
            new \Doctrine\Common\Collections\ArrayCollection([$aop1, $aop2])
        );

        $this->expectStatusChange(ApplicationCompletionEntity::STATUS_COMPLETE);
    }
    #[\PHPUnit\Framework\Attributes\DataProvider('dpCompaniesHouseExplanation')]
    public function testACompanyMustExplainPeopleNotImportedFromCompaniesHouse(
        bool $toggle,
        ?string $officerId,
        ?string $details,
        int $isVariation,
        int $expected,
        string $applicationStatus = Application::APPLICATION_STATUS_NOT_SUBMITTED
    ): void {
        $this->applicationCompletion->setPeopleStatus(ApplicationCompletionEntity::STATUS_NOT_STARTED);
        $this->application->setStatus(new RefData($applicationStatus));
        $this->application->setIsVariation($isVariation);
        $this->application->setPeopleCompaniesHouseDetails($details);
        $this->organisation->setType(new RefData(Organisation::ORG_TYPE_REGISTERED_COMPANY));
        $this->organisation->setCompanyOrLlpNo('12345678');
        $this->mockedSmServices[ToggleService::class]->shouldReceive('isEnabled')
            ->with(FeatureToggle::COMPANIES_HOUSE_PEOPLE_IMPORT)->andReturn($toggle);

        $imported = new Person();
        $imported->setId(1)->setCompaniesHouseOfficerId('aB1_cD2-e');
        $removed = new Person();
        $removed->setId(2);
        $added = new Person();
        $added->setId(3)->setCompaniesHouseOfficerId($officerId);

        $this->organisation->setOrganisationPersons(
            new ArrayCollection([$this->organisationPerson($imported), $this->organisationPerson($removed)])
        );

        $deleted = new ApplicationOrganisationPerson($this->application, $this->organisation, $removed);
        $deleted->setAction('D');
        $addition = new ApplicationOrganisationPerson($this->application, $this->organisation, $added);
        $addition->setAction('A');
        $this->application->setApplicationOrganisationPersons(new ArrayCollection([$deleted, $addition]));

        $this->expectStatusChange($expected);
    }

    public static function dpCompaniesHouseExplanation(): array
    {
        return [
            'hand-entered person, no explanation' => [
                true, null, null, 0, ApplicationCompletionEntity::STATUS_INCOMPLETE,
            ],
            'hand-entered person, explained' => [
                true, null, 'Appointed last week', 0, ApplicationCompletionEntity::STATUS_COMPLETE,
            ],
            'everyone imported' => [
                true, 'Zy9_xW8-v', null, 0, ApplicationCompletionEntity::STATUS_COMPLETE,
            ],
            'toggle off' => [
                false, null, null, 0, ApplicationCompletionEntity::STATUS_COMPLETE,
            ],
            'already submitted' => [
                true, null, null, 0, ApplicationCompletionEntity::STATUS_COMPLETE,
                Application::APPLICATION_STATUS_UNDER_CONSIDERATION,
            ],
            'variation' => [
                true, null, null, 1, ApplicationCompletionEntity::STATUS_COMPLETE,
            ],
        ];
    }

    public function testAnEditedCopyOfAnImportedPersonNeedsNoExplanation(): void
    {
        $this->applicationCompletion->setPeopleStatus(ApplicationCompletionEntity::STATUS_NOT_STARTED);
        $this->application->setStatus(new RefData(Application::APPLICATION_STATUS_NOT_SUBMITTED));
        $this->application->setIsVariation(0);
        $this->organisation->setType(new RefData(Organisation::ORG_TYPE_LLP));
        $this->organisation->setCompanyOrLlpNo('OC123456');
        $this->mockedSmServices[ToggleService::class]->expects('isEnabled')
            ->with(FeatureToggle::COMPANIES_HOUSE_PEOPLE_IMPORT)->andReturnTrue();

        $original = new Person();
        $original->setId(1);
        $edited = new Person();
        $edited->setId(2)->setCompaniesHouseOfficerId('aB1_cD2-e');

        $this->organisation->setOrganisationPersons(new ArrayCollection([$this->organisationPerson($original)]));

        $update = new ApplicationOrganisationPerson($this->application, $this->organisation, $edited);
        $update->setAction('U');
        $update->setOriginalPerson($original);
        $this->application->setApplicationOrganisationPersons(new ArrayCollection([$update]));

        $this->expectStatusChange(ApplicationCompletionEntity::STATUS_COMPLETE);
    }

    private function organisationPerson(Person $person): OrganisationPerson
    {
        $organisationPerson = new OrganisationPerson();
        $organisationPerson->setPerson($person);

        return $organisationPerson;
    }
}
