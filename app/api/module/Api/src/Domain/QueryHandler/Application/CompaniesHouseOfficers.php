<?php

declare(strict_types=1);

namespace Dvsa\Olcs\Api\Domain\QueryHandler\Application;

use Dvsa\Olcs\Api\Domain\CompaniesHousePeopleTrait;
use Dvsa\Olcs\Api\Domain\QueryHandler\AbstractQueryHandler;
use Dvsa\Olcs\Api\Domain\ToggleAwareTrait;
use Dvsa\Olcs\Api\Domain\ToggleRequiredInterface;
use Dvsa\Olcs\Api\Entity\System\FeatureToggle;
use Dvsa\Olcs\CompaniesHouse\Service\Exception\ServiceException;
use Dvsa\Olcs\CompaniesHouse\Service\PeopleLookup;
use Dvsa\Olcs\Transfer\Query\QueryInterface;
use Psr\Container\ContainerInterface;

class CompaniesHouseOfficers extends AbstractQueryHandler implements ToggleRequiredInterface
{
    use ToggleAwareTrait;
    use CompaniesHousePeopleTrait;

    protected $toggleConfig = [FeatureToggle::COMPANIES_HOUSE_PEOPLE_IMPORT];

    protected $repoServiceName = 'Application';

    private PeopleLookup $peopleLookup;

    #[\Override]
    public function handleQuery(QueryInterface $query)
    {
        /** @var \Dvsa\Olcs\Api\Entity\Application\Application $application */
        $application = $this->getRepo()->fetchUsingId($query);
        if (!$this->canImportFromCompaniesHouse($application)) {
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

        $people = $this->currentPeople($application);

        foreach ($officers as $key => $officer) {
            $person = $officer['isCorporate'] ? null : $this->matchingPerson($officer, $people);
            $officers[$key]['alreadyAdded'] = $person !== null
                && ($person->isFromCompaniesHouse() || $this->birthMonthMatches($person, $officer));
        }

        return ['count' => count($officers), 'result' => $officers];
    }

    #[\Override]
    public function __invoke(ContainerInterface $container, $requestedName, ?array $options = null)
    {
        $this->peopleLookup = $container->get(PeopleLookup::class);

        return parent::__invoke($container, $requestedName, $options);
    }
}
