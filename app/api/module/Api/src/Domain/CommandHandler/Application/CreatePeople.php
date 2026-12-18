<?php

/**
 * CreatePeople
 *
 * @author Mat Evans <mat.evans@valtech.co.uk>
 */

namespace Dvsa\Olcs\Api\Domain\CommandHandler\Application;

use Dvsa\Olcs\Api\Domain\CommandHandler\AbstractCommandHandler;
use Dvsa\Olcs\Api\Domain\CommandHandler\TransactionedInterface;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\Exception\ValidationException;
use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Service\CompaniesHouse\CompaniesHousePeople;
use Dvsa\Olcs\CompaniesHouse\Service\Exception\ServiceException;
use Dvsa\Olcs\CompaniesHouse\Service\PeopleLookup;
use Dvsa\Olcs\Transfer\Command\Application\CreatePeople as CreatePeopleCmd;
use Dvsa\Olcs\Transfer\Command\CommandInterface;
use Laminas\Http\Exception\ExceptionInterface as HttpException;
use Psr\Container\ContainerInterface;

/**
 * CreatePeople
 *
 * @author Mat Evans <mat.evans@valtech.co.uk>
 */
final class CreatePeople extends AbstractCommandHandler implements TransactionedInterface
{
    public const ERROR_OFFICER_NOT_FOUND = 'people.companies-house.officer-not-found';
    public const ERROR_OFFICER_ALREADY_ADDED = 'people.companies-house.officer-already-added';
    public const ERROR_BIRTH_DATE_MISMATCH = 'people.companies-house.birth-date-mismatch';
    public const ERROR_COMPANIES_HOUSE_UNAVAILABLE = 'people.companies-house.unavailable';

    protected $repoServiceName = 'Application';
    protected $extraRepos = ['OrganisationPerson', 'ApplicationOrganisationPerson', 'Person'];

    private PeopleLookup $peopleLookup;

    private CompaniesHousePeople $companiesHousePeople;

    #[\Override]
    public function handleCommand(CommandInterface $command)
    {
        /* @var $command \Dvsa\Olcs\Transfer\Command\Application\CreatePeople */

        /* @var $application \Dvsa\Olcs\Api\Entity\Application\Application */
        $application = $this->getRepo()->fetchUsingId($command);
        $result = new Result();

        $officer = (string) $command->getCompaniesHouseOfficer() === ''
            ? null
            : $this->companiesHouseOfficer($application, $command);

        // create a Person
        $person = new \Dvsa\Olcs\Api\Entity\Person\Person();
        $person->updatePerson(
            $officer['forename'] ?? $command->getForename(),
            $officer['familyName'] ?? $command->getFamilyName(),
            $this->getRepo()->getRefdataReference($officer['title'] ?? $command->getTitle()),
            $command->getBirthDate()
        );
        $person->setOtherName($officer === null ? $command->getOtherName() : $officer['otherName']);
        // Must come last: once set, the entity refuses changes to the details above
        $person->setCompaniesHouseOfficerId($officer['officerId'] ?? null);
        $this->getRepo('Person')->save($person);

        if ($application->useDeltasInPeopleSection()) {
            $applicationPerson = new \Dvsa\Olcs\Api\Entity\Application\ApplicationOrganisationPerson(
                $application,
                $application->getLicence()->getOrganisation(),
                $person
            );
            $applicationPerson->setAction('A');
            $applicationPerson->setPosition($command->getPosition());

            $this->getRepo('ApplicationOrganisationPerson')->save($applicationPerson);
            $application->getApplicationOrganisationPersons()->add($applicationPerson);
            $result->addId('applicationOrganisationPerson', $applicationPerson->getId());
        } else {
            $organisationPerson = new \Dvsa\Olcs\Api\Entity\Organisation\OrganisationPerson();
            $organisationPerson->setOrganisation($application->getLicence()->getOrganisation());
            $organisationPerson->setPerson($person);
            $organisationPerson->setPosition($command->getPosition());

            $this->getRepo('OrganisationPerson')->save($organisationPerson);
            $application->getLicence()->getOrganisation()->getOrganisationPersons()->add($organisationPerson);
            $result->addId('organisatonPerson', $organisationPerson->getId());
        }

        $dtoData = ['id' => $application->getId(), 'section' => 'people'];
        $result->merge(
            $this->handleSideEffect(
                \Dvsa\Olcs\Api\Domain\Command\Application\UpdateApplicationCompletion::create($dtoData)
            )
        );

        $result->addMessage('Person added to Application');
        $result->addId('person', $person->getId());
        return $result;
    }

    private function companiesHouseOfficer(Application $application, CreatePeopleCmd $command): array
    {
        if (!$this->companiesHousePeople->canImportFromCompaniesHouse($application)) {
            throw new ValidationException([self::ERROR_OFFICER_NOT_FOUND]);
        }

        try {
            $officer = $this->peopleLookup->getPerson(
                $application->getLicence()->getOrganisation()->getCompaniesHouseNumber(),
                $command->getCompaniesHouseOfficer()
            );
        } catch (ServiceException | HttpException) {
            throw new ValidationException([self::ERROR_COMPANIES_HOUSE_UNAVAILABLE]);
        }

        if ($officer === null) {
            throw new ValidationException([self::ERROR_OFFICER_NOT_FOUND]);
        }

        foreach ($this->companiesHousePeople->currentPeople($application) as $person) {
            if ($person->getCompaniesHouseOfficerId() === $officer['officerId']) {
                throw new ValidationException([self::ERROR_OFFICER_ALREADY_ADDED]);
            }
        }

        $birthDate = \DateTime::createFromFormat('!Y-m-d', (string) $command->getBirthDate());

        if (
            $birthDate === false
            || ($officer['birthMonth'] !== null
                && $birthDate->format('Y-n') !== $officer['birthYear'] . '-' . $officer['birthMonth'])
        ) {
            throw new ValidationException([self::ERROR_BIRTH_DATE_MISMATCH]);
        }

        return $officer;
    }

    #[\Override]
    public function __invoke(ContainerInterface $container, $requestedName, ?array $options = null)
    {
        $this->peopleLookup = $container->get(PeopleLookup::class);
        $this->companiesHousePeople = $container->get(CompaniesHousePeople::class);

        return parent::__invoke($container, $requestedName, $options);
    }
}
