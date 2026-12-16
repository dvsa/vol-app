<?php

declare(strict_types=1);

namespace Dvsa\Olcs\Api\Service\CompaniesHouse;

use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Application\ApplicationOrganisationPerson;
use Dvsa\Olcs\Api\Entity\Person\Person;
use Dvsa\Olcs\Api\Entity\System\FeatureToggle;
use Dvsa\Olcs\Api\Service\Toggle\ToggleService;

class CompaniesHousePeople
{
    public function __construct(private readonly ToggleService $toggleService)
    {
    }

    public function canImportFromCompaniesHouse(Application $application): bool
    {
        return !$application->isVariation()
            && $application->getLicence()->getOrganisation()->getCompaniesHouseNumber() !== null
            && $this->toggleService->isEnabled(FeatureToggle::COMPANIES_HOUSE_PEOPLE_IMPORT);
    }

    /**
     * Only until the application is submitted: the section status is recalculated on every save, so asking
     * later would stop applications already with a caseworker from being granted
     */
    public function hasPeopleNotFromCompaniesHouse(Application $application): bool
    {
        if (!$application->isNotSubmitted() || !$this->canImportFromCompaniesHouse($application)) {
            return false;
        }

        foreach ($this->currentPeople($application) as $person) {
            if (!$person->isFromCompaniesHouse()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return Person[] The people currently on the application, by person id
     */
    public function currentPeople(Application $application): array
    {
        $people = [];

        foreach ($application->getLicence()->getOrganisation()->getOrganisationPersons() as $organisationPerson) {
            $people[$organisationPerson->getPerson()->getId()] = $organisationPerson->getPerson();
        }

        foreach ($application->getApplicationOrganisationPersons() as $applicationOrganisationPerson) {
            $person = $applicationOrganisationPerson->getPerson();

            if ($applicationOrganisationPerson->getAction() === ApplicationOrganisationPerson::ACTION_DELETE) {
                unset($people[$person->getId()]);
                continue;
            }

            if ($applicationOrganisationPerson->getOriginalPerson() !== null) {
                unset($people[$applicationOrganisationPerson->getOriginalPerson()->getId()]);
            }

            $people[$person->getId()] = $person;
        }

        return $people;
    }

    /**
     * @param Person[] $people
     */
    public function matchingPerson(array $officer, array $people): ?Person
    {
        foreach ($people as $person) {
            if (!empty($officer['officerId']) && $person->getCompaniesHouseOfficerId() === $officer['officerId']) {
                return $person;
            }
        }

        $namesake = null;

        foreach ($people as $person) {
            if ($person->isFromCompaniesHouse() || !$this->namesMatch($person, $officer)) {
                continue;
            }

            if ($this->birthMonthMatches($person, $officer)) {
                return $person;
            }

            $namesake ??= $person;
        }

        return $namesake;
    }

    public function birthMonthMatches(Person $person, array $officer): bool
    {
        $birthDate = $person->getBirthDate(true);

        if (!$birthDate instanceof \DateTimeInterface || ($officer['birthMonth'] ?? null) === null) {
            return true;
        }

        return (int) $birthDate->format('n') === $officer['birthMonth']
            && (int) $birthDate->format('Y') === $officer['birthYear'];
    }

    private function namesMatch(Person $person, array $officer): bool
    {
        return $this->normaliseName($person->getFamilyName()) === $this->normaliseName($officer['familyName'] ?? '')
            && $this->firstName($person->getForename()) === $this->firstName($officer['forename'] ?? '');
    }

    private function firstName(?string $forename): string
    {
        return explode(' ', $this->normaliseName($forename))[0];
    }

    private function normaliseName(?string $value): string
    {
        return mb_strtolower(trim((string) $value));
    }
}
