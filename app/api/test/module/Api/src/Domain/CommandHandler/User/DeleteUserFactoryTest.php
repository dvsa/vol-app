<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\User;

use Dvsa\Olcs\Api\Domain\CommandHandler\TransactioningCommandHandler;
use Dvsa\Olcs\Api\Domain\CommandHandler\User\DeleteUserFactory;
use Dvsa\Olcs\Auth\Adapter\IdentityProviderAdapterInterface;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\MocksAbstractCommandHandlerServicesTrait;
use Dvsa\OlcsTest\Api\Domain\Repository\MocksUserRepositoryTrait;
use Dvsa\OlcsTest\MocksServicesTrait;
use Laminas\Authentication\Adapter\ValidatableAdapterInterface;
use Laminas\ServiceManager\ServiceManager;
use LmcRbacMvc\Service\AuthorizationService;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * @see DeleteUserFactory
 */
final class DeleteUserFactoryTest extends MockeryTestCase
{
    use MocksServicesTrait;
    use MocksAbstractCommandHandlerServicesTrait;
    use MocksUserRepositoryTrait;

    private DeleteUserFactory $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->setUpServiceManager();
    }

    private function setUpSut(): void
    {
        $this->sut = new DeleteUserFactory();
    }

    public function testServiceCreated(): void
    {
        // Setup
        $this->setUpSut();

        // Execute
        $result = $this->sut->__invoke($this->serviceManager, DeleteUser::class);

        // Assert
        $this->assertInstanceOf(TransactioningCommandHandler::class, $result);
    }

    protected function setUpDefaultServices(ServiceManager $serviceManager): void
    {
        $this->setUpAbstractCommandHandlerServices();
        $this->getMockServiceWithName(IdentityProviderAdapterInterface::class, ValidatableAdapterInterface::class);
        $this->getMockService(AuthorizationService::class);
        $this->userRepository();
    }
}
