<?php

declare(strict_types=1);

/**
 * Refuse Bus Reg By Short Notice Test
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Bus;

use Doctrine\ORM\Query;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\CommandHandler\Bus\RefuseBusRegByShortNotice;
use Dvsa\Olcs\Api\Domain\Repository\Bus as BusRepo;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Transfer\Command\Bus\RefuseBusRegByShortNotice as Cmd;
use Dvsa\Olcs\Api\Entity\Bus\BusReg as BusRegEntity;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEbsrRefusedBySn;
use Doctrine\Common\Collections\ArrayCollection;

/**
 * Refuse Bus Reg By Short Notice Test
 */
final class RefuseBusRegByShortNoticeTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new RefuseBusRegByShortNotice();
        $this->mockRepo('Bus', BusRepo::class);

        parent::setUp();
    }

    /**
     * test handleCommand when Ebsr
     */
    public function testHandleCommandEbsr(): void
    {
        $id = 99;
        $ebsrId = 55;

        $command = Cmd::Create(
            [
                'id' => $id,
            ]
        );

        /** @var BusRegEntity $busReg */
        $busReg = m::mock(BusRegEntity::class);
        $busReg->shouldReceive('refuseByShortNotice')->with(null)->once()->andReturnNull();
        $busReg->expects('getId')->withNoArgs()->andReturn($id);
        $busReg->shouldReceive('isFromEbsr')->withNoArgs()->once()->andReturn(true);
        $ebsrSubmissions = m::mock(ArrayCollection::class);
        $busReg->expects('getEbsrSubmissions')->withNoArgs()->andReturn($ebsrSubmissions);
        $first = m::mock();
        $ebsrSubmissions->expects('first')->withNoArgs()->andReturn($first);
        $first->shouldReceive('getId')->withNoArgs()->once()->andReturn($ebsrId);
        $this->expectedEmailQueueSideEffect(SendEbsrRefusedBySn::class, ['id' => $ebsrId], $ebsrId, new Result());

        $this->repoMap['Bus']->expects('fetchUsingId')
            ->with($command, Query::HYDRATE_OBJECT)
            ->andReturn($busReg)
            ->shouldReceive('save')
            ->with(m::type(BusRegEntity::class))
            ->once()
            ->andReturnNull();

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(Result::class, $result);
    }

    /**
     * test handleCommand when not Ebsr
     */
    public function testHandleCommandNotEbsr(): void
    {
        $id = 99;

        $command = Cmd::Create(
            [
                'id' => $id,
            ]
        );

        /** @var BusRegEntity $busReg */
        $busReg = m::mock(BusRegEntity::class);
        $busReg->shouldReceive('refuseByShortNotice')->with(null)->once()->andReturnNull();
        $busReg->expects('getId')->withNoArgs()->andReturn($id);
        $busReg->shouldReceive('isFromEbsr')->withNoArgs()->once()->andReturn(false);
        $busReg->shouldNotReceive('getEbsrSubmissions');

        $this->repoMap['Bus']->expects('fetchUsingId')
            ->with($command, Query::HYDRATE_OBJECT)
            ->andReturn($busReg)
            ->shouldReceive('save')
            ->with(m::type(BusRegEntity::class))
            ->once()
            ->andReturnNull();

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(Result::class, $result);
    }
}
