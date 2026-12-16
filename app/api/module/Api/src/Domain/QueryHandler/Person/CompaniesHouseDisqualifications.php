<?php

declare(strict_types=1);

namespace Dvsa\Olcs\Api\Domain\QueryHandler\Person;

use Dvsa\Olcs\Api\Domain\QueryHandler\AbstractQueryHandler;
use Dvsa\Olcs\Api\Domain\ToggleAwareTrait;
use Dvsa\Olcs\Api\Domain\ToggleRequiredInterface;
use Dvsa\Olcs\Api\Entity\System\FeatureToggle;
use Dvsa\Olcs\CompaniesHouse\Service\DisqualificationLookup;
use Dvsa\Olcs\CompaniesHouse\Service\Exception\ServiceException;
use Dvsa\Olcs\Transfer\Query\QueryInterface;
use Psr\Container\ContainerInterface;

class CompaniesHouseDisqualifications extends AbstractQueryHandler implements ToggleRequiredInterface
{
    use ToggleAwareTrait;

    protected $toggleConfig = [FeatureToggle::COMPANIES_HOUSE_PEOPLE_IMPORT];

    protected $repoServiceName = 'Person';

    private DisqualificationLookup $disqualificationLookup;

    #[\Override]
    public function handleQuery(QueryInterface $query)
    {
        /** @var \Dvsa\Olcs\Api\Entity\Person\Person $person */
        $person = $this->getRepo()->fetchUsingId($query);
        $birthDate = $person->getBirthDate(true);

        try {
            $found = $this->disqualificationLookup->find(
                (string) $person->getForename(),
                (string) $person->getFamilyName(),
                $birthDate instanceof \DateTimeInterface ? $birthDate : null
            );
        } catch (ServiceException $exception) {
            throw new \Exception($exception->getMessage(), 0, $exception);
        }

        return ['count' => count($found['matches']), 'result' => $found['matches'], 'more' => $found['more']];
    }

    #[\Override]
    public function __invoke(ContainerInterface $container, $requestedName, ?array $options = null)
    {
        $this->disqualificationLookup = $container->get(DisqualificationLookup::class);

        return parent::__invoke($container, $requestedName, $options);
    }
}
