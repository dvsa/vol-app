<?php

declare(strict_types=1);

namespace Dvsa\Olcs\Api\Domain\CommandHandler\Application;

use Dvsa\Olcs\Api\Domain\Command\Application\UpdateApplicationCompletion;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\CommandHandler\AbstractCommandHandler;
use Dvsa\Olcs\Api\Domain\CommandHandler\TransactionedInterface;
use Dvsa\Olcs\Api\Domain\ToggleAwareTrait;
use Dvsa\Olcs\Api\Domain\ToggleRequiredInterface;
use Dvsa\Olcs\Api\Entity\System\FeatureToggle;
use Dvsa\Olcs\Transfer\Command\CommandInterface;

final class UpdatePeopleCompaniesHouseDetails extends AbstractCommandHandler implements
    ToggleRequiredInterface,
    TransactionedInterface
{
    use ToggleAwareTrait;

    protected $toggleConfig = [FeatureToggle::COMPANIES_HOUSE_PEOPLE_IMPORT];

    protected $repoServiceName = 'Application';

    #[\Override]
    public function handleCommand(CommandInterface $command)
    {
        /** @var \Dvsa\Olcs\Api\Entity\Application\Application $application */
        $application = $this->getRepo()->fetchUsingId($command);
        $application->setPeopleCompaniesHouseDetails($command->getDetails() === '' ? null : $command->getDetails());

        $this->getRepo()->save($application);

        $result = new Result();
        $result->addId('application', $application->getId());
        $result->addMessage('Companies House explanation updated');

        $result->merge(
            $this->handleSideEffect(
                UpdateApplicationCompletion::create(['id' => $application->getId(), 'section' => 'people'])
            )
        );

        return $result;
    }
}
