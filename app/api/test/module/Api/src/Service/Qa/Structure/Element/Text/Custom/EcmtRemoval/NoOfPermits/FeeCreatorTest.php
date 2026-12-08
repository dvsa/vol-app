<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\Element\Text\Custom\EcmtRemoval\NoOfPermits;

use Dvsa\Olcs\Api\Domain\Command\Fee\CancelFee as CancelFeeCmd;
use Dvsa\Olcs\Api\Domain\Command\Fee\CreateFee as CreateFeeCmd;
use Dvsa\Olcs\Api\Domain\CommandHandlerManager;
use Dvsa\Olcs\Api\Domain\Repository\FeeType as FeeTypeRepository;
use Dvsa\Olcs\Api\Entity\Fee\Fee as FeeEntity;
use Dvsa\Olcs\Api\Entity\Fee\FeeType as FeeTypeEntity;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication as IrhpApplicationEntity;
use Dvsa\Olcs\Api\Service\Common\CurrentDateTimeFactory;
use Dvsa\Olcs\Api\Service\Cqrs\CommandCreator;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Text\Custom\EcmtRemoval\NoOfPermits\FeeCreator;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use DateTime;
use Dvsa\Olcs\Api\Entity\Licence\Licence;

/**
 * FeeCreatorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class FeeCreatorTest extends MockeryTestCase
{
    public function testCreate(): void
    {
        $licenceId = 7;
        $irhpApplicationId = 53;

        $permitsRequired = 47;

        $currentDateFormatted = '2019-06-03';

        $feeTypeDescription = 'ECMT Permit';
        $feeDescription = 'ECMT Permit - 47 permits';
        $feeTypeId = 1003;

        $outstandingIssueFee1Id = 76;
        $outstandingIssueFee2Id = 78;

        $outstandingIssueFee1 = m::mock(FeeEntity::class);
        $outstandingIssueFee1->expects('getId')->withNoArgs()
            ->andReturn($outstandingIssueFee1Id);

        $outstandingIssueFee2 = m::mock(FeeEntity::class);
        $outstandingIssueFee2->expects('getId')->withNoArgs()
            ->andReturn($outstandingIssueFee2Id);

        $outstandingIssueFees = [
            $outstandingIssueFee1,
            $outstandingIssueFee2
        ];

        $irhpApplication = m::mock(IrhpApplicationEntity::class);
        $irhpApplication->expects('getId')->withNoArgs()
            ->andReturn($irhpApplicationId);
        $licence = m::mock(Licence::class);
        $irhpApplication->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->expects('getId')->withNoArgs()
            ->andReturn($licenceId);
        $irhpApplication->expects('getOutstandingIrfoPermitFees')->withNoArgs()
            ->andReturn($outstandingIssueFees);

        $currentDateTime = m::mock(DateTime::class);
        $currentDateTime->expects('format')
            ->with('Y-m-d')
            ->andReturn($currentDateFormatted);

        $feeType = m::mock(FeeTypeEntity::class);
        $feeType->expects('getId')->withNoArgs()
            ->andReturn($feeTypeId);
        $feeType->expects('getDescription')->withNoArgs()
            ->andReturn($feeTypeDescription);

        $feeTypeRepo = m::mock(FeeTypeRepository::class);
        $feeTypeRepo->expects('getLatestByProductReference')
            ->with(FeeTypeEntity::FEE_TYPE_ECMT_REMOVAL_ISSUE_PRODUCT_REF)
            ->andReturn($feeType);

        $cancelFeeCommand1 = CancelFeeCmd::create([]);

        $cancelFeeCommand2 = CancelFeeCmd::create([]);

        $createFeeCommand = CreateFeeCmd::create([]);

        $commandCreator = m::mock(CommandCreator::class);
        $commandCreator->expects('create')
            ->with(CancelFeeCmd::class, ['id' => $outstandingIssueFee1Id])
            ->andReturn($cancelFeeCommand1);
        $commandCreator->expects('create')
            ->with(CancelFeeCmd::class, ['id' => $outstandingIssueFee2Id])
            ->andReturn($cancelFeeCommand2);
        $commandCreator->expects('create')
            ->with(
                CreateFeeCmd::class,
                [
                    'licence' => $licenceId,
                    'irhpApplication' => $irhpApplicationId,
                    'invoicedDate' => $currentDateFormatted,
                    'description' => $feeDescription,
                    'feeType' => $feeTypeId,
                    'feeStatus' => FeeEntity::STATUS_OUTSTANDING,
                    'quantity' => $permitsRequired
                ]
            )
            ->andReturn($createFeeCommand);

        $commandHandlerManager = m::mock(CommandHandlerManager::class);
        $commandHandlerManager->shouldReceive('handleCommand')
            ->with($cancelFeeCommand1, false)
            ->once()
            ->andReturnNull();
        $commandHandlerManager->shouldReceive('handleCommand')
            ->with($cancelFeeCommand2, false)
            ->once()
            ->andReturnNull();
        $commandHandlerManager->shouldReceive('handleCommand')
            ->with($createFeeCommand, false)
            ->once()
            ->andReturnNull();

        $currentDateTimeFactory = m::mock(CurrentDateTimeFactory::class);
        $currentDateTimeFactory->expects('create')->withNoArgs()
            ->andReturn($currentDateTime);

        $feeCreator = new FeeCreator(
            $feeTypeRepo,
            $commandCreator,
            $commandHandlerManager,
            $currentDateTimeFactory
        );

        $feeCreator->create($irhpApplication, $permitsRequired);
    }
}
