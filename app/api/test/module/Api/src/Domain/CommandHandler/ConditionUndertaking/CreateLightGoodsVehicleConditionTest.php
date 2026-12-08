<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\ConditionUndertaking;

use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Api\Domain\CommandHandler\ConditionUndertaking\CreateLightGoodsVehicleCondition as CommandHandler;
use Dvsa\Olcs\Api\Domain\Command\ConditionUndertaking\CreateLightGoodsVehicleCondition as Command;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\Repository\Application as ApplicationRepo;
use Dvsa\Olcs\Api\Domain\Repository\ConditionUndertaking as ConditionUndertakingRepo;
use Dvsa\Olcs\Api\Entity\Application\Application as ApplicationEntity;
use Dvsa\Olcs\Api\Entity\Cases\ConditionUndertaking as ConditionUndertakingEntity;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Transfer\Command\ConditionUndertaking\Create as CreateConditionUndertakingCmd;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Licence\Licence;

/**
 * Create light goods vehicle condition test
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
final class CreateLightGoodsVehicleConditionTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new CommandHandler();
        $this->mockRepo('Application', ApplicationRepo::class);
        $this->mockRepo('ConditionUndertaking', ConditionUndertakingRepo::class);

        parent::setUp();
    }

    public function testHandleCommand(): void
    {
        $applicationId = 42;
        $licenceId = 62;

        $application = m::mock(ApplicationEntity::class);
        $vehicleType = m::mock(RefData::class);
        $application->expects('getVehicleType')->withNoArgs()->andReturn($vehicleType);
        $vehicleType->expects('getId')
            ->withNoArgs()
            ->andReturn(RefData::APP_VEHICLE_TYPE_LGV);
        $licence = m::mock(Licence::class);
        $application->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->expects('getId')
            ->withNoArgs()
            ->andReturn($licenceId);

        $this->repoMap['Application']->shouldReceive('fetchById')
            ->with($applicationId)
            ->once()
            ->andReturn($application);

        $this->repoMap['ConditionUndertaking']->expects('hasLightGoodsVehicleUndertakings')
            ->with($licenceId)
            ->andReturnFalse();

        $data = [
            'attachedTo' => ConditionUndertakingEntity::ATTACHED_TO_LICENCE,
            'conditionCategory' => ConditionUndertakingEntity::CATEGORY_OTHER,
            'type' => ConditionUndertakingEntity::TYPE_UNDERTAKING,
            'notes' => ConditionUndertakingEntity::LIGHT_GOODS_VEHICLE_UNDERTAKINGS,
            'application' => $applicationId
        ];

        $this->expectedSideEffect(CreateConditionUndertakingCmd::class, $data, new Result());
        $command = Command::create(['applicationId' => $applicationId]);

        $this->sut->handleCommand($command);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpHandleCommandNoUndertakingRequired')]
    public function testHandleCommandNoUndertakingRequired(mixed $vehicleTypeId, mixed $hasLightGoodsVehicleUndertakings): void
    {
        $applicationId = 44;
        $licenceId = 31;

        $application = m::mock(ApplicationEntity::class);
        $vehicleType = m::mock(RefData::class);
        $application->expects('getVehicleType')->withNoArgs()->andReturn($vehicleType);
        $vehicleType->expects('getId')
            ->withNoArgs()
            ->andReturn($vehicleTypeId);

        $licence = m::mock(Licence::class);
        $application->shouldReceive('getLicence')->withNoArgs()->zeroOrMoreTimes()->andReturn($licence);
        $licence->shouldReceive('getId')
            ->withNoArgs()
            ->andReturn($licenceId);

        $this->repoMap['Application']->shouldReceive('fetchById')
            ->with($applicationId)
            ->once()
            ->andReturn($application);

        $this->repoMap['ConditionUndertaking']->shouldReceive('hasLightGoodsVehicleUndertakings')
            ->with($licenceId)
            ->andReturn($hasLightGoodsVehicleUndertakings);

        $command = Command::create(['applicationId' => $applicationId]);

        $this->sut->handleCommand($command);
    }

    public static function dpHandleCommandNoUndertakingRequired(): \Iterator
    {
        yield [RefData::APP_VEHICLE_TYPE_PSV, true];
        yield [RefData::APP_VEHICLE_TYPE_HGV, true];
        yield [RefData::APP_VEHICLE_TYPE_MIXED, true];
        yield [RefData::APP_VEHICLE_TYPE_LGV, true];
        yield [RefData::APP_VEHICLE_TYPE_PSV, false];
        yield [RefData::APP_VEHICLE_TYPE_HGV, false];
        yield [RefData::APP_VEHICLE_TYPE_MIXED, false];
    }
}
