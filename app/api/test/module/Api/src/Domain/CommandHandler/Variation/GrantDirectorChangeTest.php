<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Variation;

use Dvsa\Olcs\Api\Domain\Command\Application\Grant\GrantPeople;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\CommandHandler\Variation\GrantDirectorChange;
use Dvsa\Olcs\Api\Domain\Exception\BadVariationTypeException;
use Dvsa\Olcs\Api\Domain\Repository\Application as ApplicationRepository;
use Dvsa\Olcs\Api\Domain\Util\DateTime\DateTime;
use Dvsa\Olcs\Api\Entity\Application\Application as ApplicationEntity;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Transfer\Command\Application\CreateSnapshot;
use Dvsa\Olcs\Transfer\Command\Variation\GrantDirectorChange as Command;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;

final class GrantDirectorChangeTest extends AbstractCommandHandlerTestCase
{
    public const string TEST_VARIATION_ID = 'TEST_VARIATION_ID';

    public function setUp(): void
    {
        $this->sut = new GrantDirectorChange();

        $this->mockRepo('Application', ApplicationRepository::class);

        parent::setUp();
    }

    #[\Override]
    protected function initReferences(): void
    {
        $this->refData = [
            ApplicationEntity::APPLICATION_STATUS_VALID,
            ApplicationEntity::VARIATION_TYPE_DIRECTOR_CHANGE
        ];

        parent::initReferences();
    }

    public function testCommandHandler(): void
    {
        $createSnapshotResult = new Result();

        $createSnapshotResult->addMessage('CREATE_SNAPSHOT_CALLED');

        $this->expectedSideEffectAsSystemUser(
            CreateSnapshot::class,
            [
                'id' => self::TEST_VARIATION_ID,
                'event' => CreateSnapshot::ON_GRANT
            ],
            $createSnapshotResult
        );

        $grantPeopleResult = new Result();

        $grantPeopleResult->addMessage('GRANT_PEOPLE_CALLED');

        $this->expectedSideEffect(
            GrantPeople::class,
            [
                'id' => self::TEST_VARIATION_ID
            ],
            $grantPeopleResult
        );

        $command = Command::create(
            [
                'id' => self::TEST_VARIATION_ID
            ]
        );

        $application = m::mock(ApplicationEntity::class)->makePartial();

        $application->expects('getVariationType')->withNoArgs()->andReturn(
            $this->refData[ApplicationEntity::VARIATION_TYPE_DIRECTOR_CHANGE]
        );

        $application->expects('setStatus')->with($this->refData[ApplicationEntity::APPLICATION_STATUS_VALID])
            ->andReturnNull();
        $application->expects('setGrantedDate')->with(m::type(DateTime::class))->andReturnNull();

        $this->repoMap['Application']
            ->expects('fetchUsingId')
            ->with($command)
            ->andReturn($application);

        $this->repoMap['Application']
            ->expects('save')
            ->with($application)
            ->andReturnNull();

        $result = $this->sut->handleCommand($command);

        $this->assertContains('GRANT_PEOPLE_CALLED', $result->getMessages());
        $this->assertContains('CREATE_SNAPSHOT_CALLED', $result->getMessages());
    }

    public function testThatNullDirectorChangeVariationsAreRejected(): void
    {
        $command = Command::create(
            [
                'id' => self::TEST_VARIATION_ID
            ]
        );

        $application = m::mock(ApplicationEntity::class)->makePartial();

        $application->expects('getVariationType')->withNoArgs()->andReturn(null);

        $this->repoMap['Application']
            ->expects('fetchUsingId')
            ->with($command)
            ->andReturn($application);

        $this->expectException(BadVariationTypeException::class);

        $this->sut->handleCommand($command);
    }

    public function testThatNonDirectorChangeVariationsAreRejected(): void
    {
        $command = Command::create(
            [
                'id' => self::TEST_VARIATION_ID
            ]
        );

        $nonDirectorChangeVariationRefData = m::mock(RefData::class)->makePartial();
        $nonDirectorChangeVariationRefData->expects('getId')->withNoArgs()->andReturn('TEST_NON_DIRECTOR_CHANGE');

        $application = m::mock(ApplicationEntity::class)->makePartial();

        $application->expects('getVariationType')->withNoArgs()->andReturn($nonDirectorChangeVariationRefData);

        $this->repoMap['Application']
            ->expects('fetchUsingId')
            ->with($command)
            ->andReturn($application);

        $this->expectException(BadVariationTypeException::class);

        $this->sut->handleCommand($command);
    }
}
