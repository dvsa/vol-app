<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Cases\Si\Applied;

use Dvsa\Olcs\Api\Domain\CommandHandler\Cases\Si\Applied\Update as UpdatePenalty;
use Dvsa\Olcs\Api\Domain\Repository\SiPenalty as SiPenaltyRepo;
use Dvsa\Olcs\Api\Entity\Si\SiPenalty as SiPenaltyEntity;
use Dvsa\Olcs\Api\Entity\Si\SiPenaltyErruRequested as SiPenaltyErruRequestedEntity;
use Dvsa\Olcs\Api\Entity\Si\SiPenaltyType as SiPenaltyTypeEntity;
use Dvsa\Olcs\Transfer\Command\Cases\Si\Applied\Update as Cmd;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Si\SeriousInfringement;
use Dvsa\Olcs\Api\Entity\Cases\Cases;

/**
 * Update Test
 */
final class UpdateTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new UpdatePenalty();
        $this->mockRepo('SiPenalty', SiPenaltyRepo::class);

        parent::setUp();
    }

    #[\Override]
    protected function initReferences(): void
    {
        $this->references = [
            SiPenaltyTypeEntity::class => [
                999 => m::mock(SiPenaltyTypeEntity::class)
            ],
            SiPenaltyErruRequestedEntity::class => [
                888 => m::mock(SiPenaltyErruRequestedEntity::class)
            ]
        ];

        parent::initReferences();
    }

    public function testHandleCommand(): void
    {
        $siPenaltyType = 999;
        $erruRequested = 888;
        $penaltyId = 111;
        $startDate = '2015-12-25';
        $endDate = '2015-12-26';
        $imposed = 'Y';
        $imposedReason = 'reason';

        $command = Cmd::create(
            [
                'id' => $penaltyId,
                'siPenaltyType' => $siPenaltyType,
                'imposed' => $imposed,
                'startDate' => $startDate,
                'endDate' => $endDate,
                'imposedReason' => $imposedReason,
                'erruPenaltyRequested' => $erruRequested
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
        $this->repoMap['SiPenalty']->shouldReceive('save')
            ->with(m::type(SiPenaltyEntity::class))
            ->once()
            ->andReturnNull();

        $expected = [
            'id' => [
                'penalty' => $penaltyId
            ],
            'messages' => [
                'Applied penalty updated'
            ]
        ];

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(\Dvsa\Olcs\Api\Domain\Command\Result::class, $result);
        $this->assertSame($expected, $result->toArray());
    }

    public function testHandleCommandThrowsExceptionWhenCaseClosed(): void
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
