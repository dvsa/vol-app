<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Bus\Ebsr;

use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\CommandHandler\Bus\Ebsr\RequestMapQueue;
use Dvsa\Olcs\Api\Entity\Bus\BusReg as BusRegEntity;
use Dvsa\Olcs\Api\Entity\Queue\Queue;
use Dvsa\Olcs\Api\Entity\User\User as UserEntity;
use Dvsa\Olcs\Transfer\Command\Bus\Ebsr\RequestMap as RequestMapCmd;
use Dvsa\Olcs\Api\Domain\Repository\Bus as BusRepo;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use LmcRbacMvc\Service\AuthorizationService;
use Mockery as m;
use Dvsa\Olcs\Api\Rbac\Identity;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Doctrine\Common\Collections\ArrayCollection;

final class RequestMapQueueTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new RequestMapQueue();
        $this->mockRepo('Bus', BusRepo::class);

        $this->mockedSmServices = [
            AuthorizationService::class => m::mock(AuthorizationService::class)
        ];

        parent::setUp();
    }

    /**
     * Tests EBSR map requests are queued correctly
     */
    public function testHandleCommand(): void
    {
        $busRegId = 123;
        $userId = 456;
        $licenceId = 789;
        $regNo = '123/4567';
        $scale = 'small';

        $cmd = RequestMapCmd::create(
            [
                'id' => $busRegId,
                'scale' => $scale,
            ]
        );

        $busRegEntity = m::mock(BusRegEntity::class);
        $busRegEntity->shouldReceive('getRegNo')->withNoArgs()->once()->andReturn($regNo);
        $licence = m::mock(Licence::class);
        $busRegEntity->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->shouldReceive('getId')->withNoArgs()->once()->andReturn($licenceId);
        $ebsrSubmissions = m::mock(ArrayCollection::class);
        $busRegEntity->expects('getEbsrSubmissions')->withNoArgs()->andReturn($ebsrSubmissions);
        $ebsrSubmissions->shouldReceive('isEmpty')->withNoArgs()->once()->andReturn(false);

        $user = m::mock(UserEntity::class);
        $user->expects('getId')->withNoArgs()->andReturn($userId);

        $identity = m::mock(Identity::class);
        $identity->shouldReceive('getUser')->withNoArgs()->once()->andReturn($user);

        $this->mockedSmServices[AuthorizationService::class]
            ->shouldReceive('getIdentity')->withNoArgs()
            ->once()
            ->andReturn($identity);

        $this->repoMap['Bus']
            ->shouldReceive('fetchUsingId')
            ->with($cmd)
            ->once()
            ->andReturn($busRegEntity);

        $optionData = [
            'scale' => $scale,
            'id' => $busRegId,
            'regNo' => $regNo,
            'licence' => $licenceId,
            'user' => $userId
        ];

        $this->expectedQueueSideEffect($busRegId, Queue::TYPE_EBSR_REQUEST_MAP, $optionData);

        $result = $this->sut->handleCommand($cmd);

        $this->assertInstanceOf(Result::class, $result);
        $this->assertSame(RequestMapQueue::CONFIRM_MESSAGE, $result->getMessages()[0]);
    }

    /**
     * Tests exception thrown when no ebsr submission present
     */
    public function testHandleCommandNoSubmission(): void
    {
        $this->expectException(\Dvsa\Olcs\Api\Domain\Exception\NotFoundException::class);

        $busRegId = 123;
        $scale = 'small';

        $cmd = RequestMapCmd::create(
            [
                'id' => $busRegId,
                'scale' => $scale
            ]
        );

        $busRegEntity = m::mock(BusRegEntity::class);
        $ebsrSubmissions = m::mock(ArrayCollection::class);
        $busRegEntity->expects('getEbsrSubmissions')->withNoArgs()->andReturn($ebsrSubmissions);
        $ebsrSubmissions->shouldReceive('isEmpty')->withNoArgs()->once()->andReturn(true);

        $this->repoMap['Bus']
            ->shouldReceive('fetchUsingId')
            ->with($cmd)
            ->once()
            ->andReturn($busRegEntity);

        $this->sut->handleCommand($cmd);
    }
}
