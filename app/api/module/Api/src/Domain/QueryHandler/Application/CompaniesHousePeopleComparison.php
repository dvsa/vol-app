<?php

declare(strict_types=1);

namespace Dvsa\Olcs\Api\Domain\QueryHandler\Application;

use Dvsa\Olcs\Api\Domain\QueryHandler\AbstractQueryHandler;
use Dvsa\Olcs\Api\Domain\ToggleAwareTrait;
use Dvsa\Olcs\Api\Domain\ToggleRequiredInterface;
use Dvsa\Olcs\Api\Entity\Person\Person;
use Dvsa\Olcs\Api\Entity\System\FeatureToggle;
use Dvsa\Olcs\Api\Service\CompaniesHouse\CompaniesHousePeople;
use Dvsa\Olcs\CompaniesHouse\Service\Exception\ServiceException;
use Dvsa\Olcs\CompaniesHouse\Service\PeopleLookup;
use Dvsa\Olcs\Transfer\Query\QueryInterface;
use Psr\Container\ContainerInterface;

class CompaniesHousePeopleComparison extends AbstractQueryHandler implements ToggleRequiredInterface
{
    use ToggleAwareTrait;

    public const RESULT_MATCH = 'match';
    public const RESULT_BIRTH_DATE_DIFFERS = 'birth-date-differs';
    public const RESULT_NOT_ON_APPLICATION = 'not-on-application';
    public const RESULT_NOT_AT_COMPANIES_HOUSE = 'not-at-companies-house';
    public const RESULT_CORPORATE = 'corporate';

    protected $toggleConfig = [FeatureToggle::COMPANIES_HOUSE_PEOPLE_IMPORT];

    protected $repoServiceName = 'Application';

    private PeopleLookup $peopleLookup;

    private CompaniesHousePeople $companiesHousePeople;

    #[\Override]
    public function handleQuery(QueryInterface $query)
    {
        /** @var \Dvsa\Olcs\Api\Entity\Application\Application $application */
        $application = $this->getRepo()->fetchUsingId($query);
        $companyNumber = $application->getLicence()->getOrganisation()->getCompaniesHouseNumber();

        if ($companyNumber === null) {
            return ['count' => 0, 'result' => []];
        }

        try {
            $officers = $this->peopleLookup->getPeople($companyNumber);
        } catch (ServiceException $exception) {
            throw new \Exception($exception->getMessage(), 0, $exception);
        }

        $people = $this->companiesHousePeople->currentPeople($application);
        $rows = [];

        foreach ($officers as $officer) {
            $person = $officer['isCorporate'] ? null : $this->companiesHousePeople->matchingPerson($officer, $people);

            if ($person !== null) {
                unset($people[$person->getId()]);
            }

            $rows[] = [
                'name' => $officer['name'],
                'onApplication' => $person !== null,
                'applicationBirthDate' => $this->birthDate($person),
                'role' => $officer['role'],
                'birthMonth' => $officer['birthMonth'] ?? null,
                'birthYear' => $officer['birthYear'] ?? null,
                'result' => $this->comparisonResult($officer, $person),
            ];
        }

        foreach ($people as $person) {
            $rows[] = [
                'name' => trim($person->getForename() . ' ' . $person->getFamilyName()),
                'onApplication' => true,
                'applicationBirthDate' => $this->birthDate($person),
                'role' => null,
                'birthMonth' => null,
                'birthYear' => null,
                'result' => self::RESULT_NOT_AT_COMPANIES_HOUSE,
            ];
        }

        return ['count' => count($rows), 'result' => $rows];
    }

    private function comparisonResult(array $officer, ?Person $person): string
    {
        if ($officer['isCorporate']) {
            return self::RESULT_CORPORATE;
        }

        if ($person === null) {
            return self::RESULT_NOT_ON_APPLICATION;
        }

        return $this->companiesHousePeople->birthMonthMatches($person, $officer)
            ? self::RESULT_MATCH
            : self::RESULT_BIRTH_DATE_DIFFERS;
    }

    private function birthDate(?Person $person): ?string
    {
        $birthDate = $person?->getBirthDate(true);

        return $birthDate instanceof \DateTimeInterface ? $birthDate->format('Y-m-d') : null;
    }

    #[\Override]
    public function __invoke(ContainerInterface $container, $requestedName, ?array $options = null)
    {
        $this->peopleLookup = $container->get(PeopleLookup::class);
        $this->companiesHousePeople = $container->get(CompaniesHousePeople::class);

        return parent::__invoke($container, $requestedName, $options);
    }
}
