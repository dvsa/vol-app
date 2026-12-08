<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Permits;

use Dvsa\Olcs\Api\Domain\Query\Permits\QueueRunScoringPermitted;
use Dvsa\Olcs\Api\Domain\Repository\IrhpPermitStock;
use Dvsa\Olcs\Api\Domain\CommandHandler\Permits\QueueRunScoring;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock as IrhpPermitStockEntity;
use Dvsa\Olcs\Api\Entity\Queue\Queue;
use Dvsa\Olcs\Transfer\Command\CommandInterface;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;

final class QueueRunScoringTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->mockRepo('IrhpPermitStock', IrhpPermitStock::class);

        $this->sut = m::mock(QueueRunScoring::class)
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();

        parent::setUp();
    }

    #[\Override]
    protected function initReferences(): void
    {
        $this->refData = [
            IrhpPermitStockEntity::STATUS_SCORING_PENDING
        ];

        parent::initReferences();
    }

    public function testHandleCommand(): void
    {
        $stockId = 47;
        $deviation = 1.5;

        $command = m::mock(CommandInterface::class);
        $command->shouldAllowMockingMethod('getId')->expects('getId')->withNoArgs()
            ->andReturn($stockId);
        $command->shouldAllowMockingMethod('getDeviation')->expects('getDeviation')->withNoArgs()
            ->andReturn($deviation);

        $this->sut->expects('handleQuery')
            ->andReturnUsing(function (QueueRunScoringPermitted $query) use ($stockId) {
                $this->assertInstanceOf(QueueRunScoringPermitted::class, $query);
                $this->assertSame($stockId, $query->getId());

                return [
                    'result' => true,
                    'message' => 'ok'
                ];
            });

        $this->expectedQueueSideEffect($stockId, Queue::TYPE_RUN_ECMT_SCORING, ['deviation' => 1.5]);

        $stock = m::mock(IrhpPermitStockEntity::class);
        $stock->shouldReceive('proceedToScoringPending')
            ->with($this->refData[IrhpPermitStockEntity::STATUS_SCORING_PENDING])
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->repoMap['IrhpPermitStock']->expects('fetchById')
            ->with($stockId)
            ->andReturn($stock);

        $this->repoMap['IrhpPermitStock']->shouldReceive('save')
            ->with($stock)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->sut->handleCommand($command);
    }

    public function testHandleCommandPermittedQueryFailed(): void
    {
        $stockId = 47;

        $command = m::mock(CommandInterface::class);
        $command->shouldAllowMockingMethod('getId')->expects('getId')->withNoArgs()
            ->andReturn($stockId);

        $this->sut->expects('handleQuery')
            ->andReturnUsing(function (QueueRunScoringPermitted $query) use ($stockId) {
                $this->assertInstanceOf(QueueRunScoringPermitted::class, $query);
                $this->assertSame($stockId, $query->getId());

                return [
                    'result' => false,
                    'message' => 'prerequisites failed'
                ];
            });

        $this->sut->handleCommand($command);
    }
}
