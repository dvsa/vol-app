<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\Bilateral;

use Dvsa\Olcs\Api\Domain\Command\Fee\CancelFee as CancelFeeCmd;
use Dvsa\Olcs\Api\Domain\CommandHandlerManager;
use Dvsa\Olcs\Api\Domain\Repository\Fee as FeeRepository;
use Dvsa\Olcs\Api\Entity\Fee\Fee;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Service\Cqrs\CommandCreator;
use Dvsa\Olcs\Api\Service\Permits\Bilateral\ApplicationFeesClearer;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * ApplicationFeesClearerTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class ApplicationFeesClearerTest extends MockeryTestCase
{
    public function testRemove(): void
    {
        $fee1Id = 27;
        $fee2Id = 46;
        $fee3Id = 61;

        $commandCreator = m::mock(CommandCreator::class);

        $commandHandlerManager = m::mock(CommandHandlerManager::class);

        $feeRepo = m::mock(FeeRepository::class);

        $fee1 = m::mock(Fee::class);
        $fee1->expects('getId')
            ->withNoArgs()
            ->andReturn($fee1Id);
        $fee1->shouldReceive('removeIrhpPermitApplicationAssociation')
            ->withNoArgs()
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $feeRepo->shouldReceive('save')
            ->with($fee1)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $fee2 = m::mock(Fee::class);
        $fee2->expects('getId')
            ->withNoArgs()
            ->andReturn($fee2Id);
        $fee2->shouldReceive('removeIrhpPermitApplicationAssociation')
            ->withNoArgs()
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $feeRepo->shouldReceive('save')
            ->with($fee2)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $fee3 = m::mock(Fee::class);
        $fee3->shouldReceive('removeIrhpPermitApplicationAssociation')
            ->withNoArgs()
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $feeRepo->shouldReceive('save')
            ->with($fee3)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $cancelFeeCommand1 = CancelFeeCmd::create([]);

        $cancelFeeCommand2 = CancelFeeCmd::create([]);

        $commandCreator->expects('create')
            ->with(CancelFeeCmd::class, ['id' => $fee1Id])
            ->andReturn($cancelFeeCommand1);
        $commandCreator->expects('create')
            ->with(CancelFeeCmd::class, ['id' => $fee2Id])
            ->andReturn($cancelFeeCommand2);

        $commandHandlerManager->shouldReceive('handleCommand')
            ->with($cancelFeeCommand1, false)
            ->once()
            ->andReturnNull();
        $commandHandlerManager->shouldReceive('handleCommand')
            ->with($cancelFeeCommand2, false)
            ->once()
            ->andReturnNull();

        $outstandingFees = [$fee1, $fee2];
        $fees = [$fee1, $fee2, $fee3];

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication->expects('getOutstandingFees')
            ->withNoArgs()
            ->andReturn($outstandingFees);
        $irhpPermitApplication->expects('getFees')
            ->withNoArgs()
            ->andReturn($fees);

        $applicationFeesClearer = new ApplicationFeesClearer($commandCreator, $commandHandlerManager, $feeRepo);

        $applicationFeesClearer->clear($irhpPermitApplication);
    }
}
