<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Cases\Si\Applied;

use Dvsa\Olcs\Api\Domain\CommandHandler\Cases\Si\Applied\Delete as DeletePenalty;
use Dvsa\Olcs\Api\Domain\Repository\SiPenalty as SiPenaltyRepo;
use Dvsa\Olcs\Api\Entity\Si\SiPenalty as SiPenaltyEntity;
use Dvsa\Olcs\Transfer\Command\Cases\Si\Applied\Delete as Cmd;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Si\SeriousInfringement;
use Dvsa\Olcs\Api\Entity\Cases\Cases;

/**
 * Delete Test
 */
final class DeleteTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new DeletePenalty();
        $this->mockRepo('SiPenalty', SiPenaltyRepo::class);

        parent::setUp();
    }

    public function testHandleCommand(): void
    {
        $penaltyId = 111;

        $command = Cmd::create(
            [
                'id' => $penaltyId,
            ]
        );

        $penaltyEntity = m::mock(SiPenaltyEntity::class)->makePartial();
        $penaltyEntity->shouldReceive('getId')->withNoArgs()->once()->andReturn($penaltyId);
        $seriousInfringement = m::mock(SeriousInfringement::class);
        $penaltyEntity->expects('getSeriousInfringement')->withNoArgs()->andReturn($seriousInfringement);
        $case = m::mock(Cases::class);
        $seriousInfringement->expects('getCase')->withNoArgs()->andReturn($case);
        $case->shouldReceive('isOpenErruCase')->withNoArgs()->once()->andReturn(true);

        $this->repoMap['SiPenalty']->shouldReceive('fetchUsingId')->with($command)->once()->andReturn($penaltyEntity);
        $this->repoMap['SiPenalty']->shouldReceive('delete')
            ->with(m::type(SiPenaltyEntity::class))
            ->once()
            ->andReturnNull();

        $expected = [
            'id' => [
                'id' => $penaltyId
            ],
            'messages' => [
                'Applied penalty deleted'
            ]
        ];

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(\Dvsa\Olcs\Api\Domain\Command\Result::class, $result);
        $this->assertSame($expected, $result->toArray());
    }

    public function testHandleCommandThrowsExceptionWhenNotOpenErruCase(): void
    {
        $this->expectException(\Dvsa\Olcs\Api\Domain\Exception\ValidationException::class);

        $penaltyId = 111;

        $command = Cmd::create(
            [
                'id' => $penaltyId,
            ]
        );

        $penaltyEntity = m::mock(SiPenaltyEntity::class)->makePartial();
        $seriousInfringement = m::mock(SeriousInfringement::class);
        $penaltyEntity->expects('getSeriousInfringement')->withNoArgs()->andReturn($seriousInfringement);
        $case = m::mock(Cases::class);
        $seriousInfringement->expects('getCase')->withNoArgs()->andReturn($case);
        $case->shouldReceive('isOpenErruCase')->withNoArgs()->once()->andReturn(false);

        $this->repoMap['SiPenalty']->shouldReceive('fetchUsingId')->with($command)->once()->andReturn($penaltyEntity);

        $this->sut->handleCommand($command);
    }
}
