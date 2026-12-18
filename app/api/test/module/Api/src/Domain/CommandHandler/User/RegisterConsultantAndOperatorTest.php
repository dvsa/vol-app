<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\User;

use Dvsa\Olcs\Api\Domain\Command\User\RegisterUserSelfserveByOrganisation as RegisterUserSelfServeByOrganisationCommand;
use Dvsa\Olcs\Api\Domain\CommandHandler\User\RegisterConsultantAndOperator;
use Dvsa\Olcs\Api\Domain\Exception\ValidationException;
use Dvsa\Olcs\Api\Domain\Repository\User as UserRepo;
use Dvsa\Olcs\Api\Entity\User\Role;
use Dvsa\Olcs\Api\Entity\User\User as UserEntity;
use Dvsa\Olcs\Transfer\Command\User\RegisterConsultantAndOperator as RegisterConsultantAndOperatorCommand;
use Dvsa\Olcs\Transfer\Command\User\RegisterUserSelfserve as RegisterUserSelfServeCommand;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Mockery as m;
use Doctrine\Common\Collections\ArrayCollection;

final class RegisterConsultantAndOperatorTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new RegisterConsultantAndOperator();
        $this->mockRepo('User', UserRepo::class);
        $this->mockRepo('Role', \Dvsa\Olcs\Api\Domain\Repository\Role::class);

        $mockAuthService = m::mock(\LmcRbacMvc\Service\AuthorizationService::class);
        $this->mockedSmServices[\LmcRbacMvc\Service\AuthorizationService::class] = $mockAuthService;

        parent::setUp();
    }

    public function testHandleCommand(): void
    {
        $operatorDetails = ['organisationName' => 'Operator Org', 'loginId' => 'operator'];
        $operatorModifiedDetails = $operatorDetails + ['createdByConsultant' => true];

        $command = RegisterConsultantAndOperatorCommand::create(
            [
                'operatorDetails' => $operatorDetails,
                'consultantDetails' => ['loginId' => 'consultant']
            ]
        );

        $this->expectUsernameChecks(['consultant' => [], 'operator' => []]);

        $operatorResult = new Result();
        $operatorResult->addId('user', 100)->addMessage('User created successfully');

        $this->expectedSideEffect(
            RegisterUserSelfServeCommand::class,
            $operatorModifiedDetails,
            $operatorResult
        );

        $organisationId = 200;
        $organisation = m::mock();
        $organisation->expects('getId')->withNoArgs()->andReturn($organisationId);

        $organisationUser = m::mock();
        $organisationUser->expects('getOrganisation')->withNoArgs()->andReturn($organisation);

        $user = m::mock(UserEntity::class)->makePartial();
        $organisationUsers = m::mock(ArrayCollection::class);
        $user->expects('getOrganisationUsers')->withNoArgs()->andReturn($organisationUsers);
        $organisationUsers->expects('first')->withNoArgs()->andReturn($organisationUser);

        $this->repoMap['User']->expects('fetchById')->with(100)->andReturn($user);

        // The consultant is linked to the operator's just-created organisation via the internal,
        // routeless RegisterUserSelfserveByOrganisation command (VOL-7370), not the public command.
        $consultantDetails = ['loginId' => 'consultant', 'organisation' => $organisationId];

        $consultantResult = new Result();
        $consultantResult->addId('user', 101)->addMessage('User created successfully');

        $consultant = m::mock(UserEntity::class)->makePartial();
        $this->repoMap['User']->expects('fetchById')->with(101)->andReturn($consultant);

        $consultant->shouldReceive('setRoles')
            ->with(m::type(\Doctrine\Common\Collections\ArrayCollection::class))
            ->once()
            ->andReturnSelf();

        $consultant->expects('agreeTermsAndConditions')->withNoArgs()->andReturnSelf();

        $this->repoMap['User']->expects('save')->with($consultant)->andReturnNull();

        $mockRole = m::mock(Role::class);
        $this->repoMap['Role']->expects('fetchByRole')->with(Role::ROLE_OPERATOR_TC)->andReturn($mockRole);

        $this->expectedSideEffect(
            RegisterUserSelfServeByOrganisationCommand::class,
            $consultantDetails,
            $consultantResult
        );

        $result = $this->sut->handleCommand($command);
        $this->assertSame(['User created successfully', 'User created successfully'], $result->getMessages());
    }

    public function testConsultantUsernameClash(): void
    {
        $command = RegisterConsultantAndOperatorCommand::create(
            [
                'operatorDetails' => ['loginId' => 'operator'],
                'consultantDetails' => ['loginId' => 'consultant']
            ]
        );

        $this->expectUsernameChecks(['consultant' => [m::mock(UserEntity::class)]]);

        try {
            $this->sut->handleCommand($command);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertSame(['loginId' => ['ERR_USERNAME_EXISTS']], $e->getMessages());
        }
    }

    public function testOperatorUsernameClash(): void
    {
        $command = RegisterConsultantAndOperatorCommand::create(
            [
                'operatorDetails' => ['loginId' => 'operator'],
                'consultantDetails' => ['loginId' => 'consultant']
            ]
        );

        $this->expectUsernameChecks(['consultant' => [], 'operator' => [m::mock(UserEntity::class)]]);

        try {
            $this->sut->handleCommand($command);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertSame(['operatorLoginId' => ['ERR_USERNAME_EXISTS']], $e->getMessages());
        }
    }

    /**
     * @param array<string, list<UserEntity>> $usersByLoginId existing users found for each username, in the order checked
     */
    private function expectUsernameChecks(array $usersByLoginId): void
    {
        foreach ($usersByLoginId as $loginId => $users) {
            $this->repoMap['User']->expects('disableSoftDeleteable')->withNoArgs()->andReturnNull();
            $this->repoMap['User']->expects('fetchByLoginId')->with($loginId)->andReturn($users);
            $this->repoMap['User']->expects('enableSoftDeleteable')->withNoArgs()->andReturnNull();
        }
    }
}
