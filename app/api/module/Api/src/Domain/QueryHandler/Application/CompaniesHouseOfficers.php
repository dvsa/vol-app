<?php

declare(strict_types=1);

namespace Dvsa\Olcs\Api\Domain\QueryHandler\Application;

use Dvsa\Olcs\Api\Domain\QueryHandler\AbstractQueryHandler;
use Dvsa\Olcs\Api\Domain\ToggleAwareTrait;
use Dvsa\Olcs\Api\Domain\ToggleRequiredInterface;
use Dvsa\Olcs\Api\Entity\System\FeatureToggle;
use Dvsa\Olcs\Api\Service\CompaniesHouse\CompaniesHousePeople;
use Dvsa\Olcs\CompaniesHouse\Service\Exception\ServiceException;
use Dvsa\Olcs\CompaniesHouse\Service\PeopleLookup;
use Dvsa\Olcs\Transfer\Query\QueryInterface;
use Psr\Container\ContainerInterface;

class CompaniesHouseOfficers extends AbstractQueryHandler implements ToggleRequiredInterface
{
    use ToggleAwareTrait;

    protected $toggleConfig = [FeatureToggle::COMPANIES_HOUSE_PEOPLE_IMPORT];

    protected $repoServiceName = 'Application';

    private PeopleLookup $peopleLookup;

    private CompaniesHousePeople $companiesHousePeople;

    #[\Override]
    public function handleQuery(QueryInterface $query)
    {
        /** @var \Dvsa\Olcs\Api\Entity\Application\Application $application */
        $application = $this->getRepo()->fetchUsingId($query);
        if (!$this->companiesHousePeople->canImportFromCompaniesHouse($application)) {
            return ['count' => 0, 'result' => []];
        }

        $companyNumber = $application->getLicence()->getOrganisation()->getCompaniesHouseNumber();

        try {
            if ($query->getOfficer() !== null) {
                $officer = $this->peopleLookup->getPerson($companyNumber, $query->getOfficer());

                return ['count' => $officer === null ? 0 : 1, 'result' => $officer === null ? [] : [$officer]];
            }

            $officers = $this->peopleLookup->getPeople($companyNumber);
        } catch (ServiceException $exception) {
            throw new \Exception($exception->getMessage(), 0, $exception);
        }

        $people = $this->companiesHousePeople->currentPeople($application);

        foreach ($officers as $key => $officer) {
            $person = $officer['isCorporate'] ? null : $this->companiesHousePeople->matchingPerson($officer, $people);
            $officers[$key]['alreadyAdded'] = $person !== null
                && ($person->isFromCompaniesHouse()
                    || $this->companiesHousePeople->birthMonthMatches($person, $officer));
        }

        return ['count' => count($officers), 'result' => $officers];
    }

    #[\Override]
    public function __invoke(ContainerInterface $container, $requestedName, ?array $options = null)
    {
        $this->peopleLookup = $container->get(PeopleLookup::class);
        $this->companiesHousePeople = $container->get(CompaniesHousePeople::class);

        return parent::__invoke($container, $requestedName, $options);
    }
}
