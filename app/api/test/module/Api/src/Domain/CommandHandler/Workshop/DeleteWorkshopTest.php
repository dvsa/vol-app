<?php

declare(strict_types=1);

/**
 * Delete Workshop Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Workshop;

use Dvsa\Olcs\Api\Domain\Repository\Address;
use Dvsa\Olcs\Api\Domain\Repository\ContactDetails;
use Dvsa\Olcs\Api\Domain\Repository\Workshop;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\CommandHandler\Workshop\DeleteWorkshop;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Transfer\Command\Workshop\DeleteWorkshop as Cmd;
use Dvsa\Olcs\Api\Entity\Licence\Workshop as WorkshopEntity;
use Dvsa\Olcs\Api\Entity\ContactDetails\Address as AddressEntity;
use Dvsa\Olcs\Api\Entity\ContactDetails\ContactDetails as ContactDetailsEntity;
use Dvsa\Olcs\Api\Service\EventHistory\Creator as EventHistoryCreator;
use Dvsa\Olcs\Api\Entity\EventHistory\EventHistoryType as EventHistoryTypeEntity;
use Dvsa\Olcs\Api\Entity\Licence\Licence as LicenceEntity;

/**
 * Delete Workshop Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class DeleteWorkshopTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new DeleteWorkshop();
        $this->mockRepo('Workshop', Workshop::class);
        $this->mockRepo('ContactDetails', ContactDetails::class);
        $this->mockRepo('Address', Address::class);
        $this->mockedSmServices ['EventHistoryCreator'] = m::mock(EventHistoryCreator::class);

        parent::setUp();
    }

    #[\Override]
    protected function initReferences(): void
    {
        $this->refData = [];

        $this->references = [];

        parent::initReferences();
    }

    public function testHandleCommand(): void
    {
        $data = [
            'ids' => [111,222]
        ];

        $command = Cmd::create($data);
        $workshopEntity1 = m::mock(WorkshopEntity::class);
        $contactDetails1 = m::mock(ContactDetailsEntity::class);
        $address1 = m::mock(AddressEntity::class);
        $licence1 = m::mock(LicenceEntity::class);
        $contactDetails1->shouldReceive('getAddress')->withNoArgs()->times(3)->andReturn($address1);
        $workshopEntity1->expects('getContactDetails')->withNoArgs()->andReturn($contactDetails1);
        $workshopEntity1->shouldReceive('getLicence')->withNoArgs()->twice()->andReturn($licence1);
        $workshopEntity2 = m::mock(WorkshopEntity::class);
        $workshopEntity2->expects('getContactDetails')->withNoArgs()->andReturn(null);

        $this->repoMap['Address']->shouldReceive('delete')
                                 ->once()
                                 ->with($address1)
                                 ->andReturnNull();
        $this->repoMap['Address']->shouldReceive('refresh')
                                 ->once()
                                 ->with($address1)
                                 ->andReturnNull();
        $this->repoMap['ContactDetails']->expects('delete')->with($contactDetails1)->andReturnNull();

        $this->repoMap['Workshop']->shouldReceive('fetchById')
            ->with(111)
            ->once()
            ->andReturn($workshopEntity1)
            ->shouldReceive('fetchById')
            ->with(222)
            ->once()
            ->andReturn($workshopEntity2)
            ->shouldReceive('delete')
            ->with($workshopEntity1)
            ->once()
            ->andReturnNull()
            ->shouldReceive('delete')
            ->with($workshopEntity2)
            ->once()
            ->andReturnNull();

        $this->mockedSmServices['EventHistoryCreator']->shouldReceive('create')
            ->with($workshopEntity1, EventHistoryTypeEntity::EVENT_CODE_DELETE_SAFETY_INSPECTOR)
            ->once()
            ->andReturnNull()
            ->shouldReceive('create')
            ->with($workshopEntity2, EventHistoryTypeEntity::EVENT_CODE_DELETE_SAFETY_INSPECTOR)
            ->once()
            ->andReturnNull()
            ->shouldReceive('create')
            ->with($contactDetails1, EventHistoryTypeEntity::EVENT_CODE_DELETE_SAFETY_INSPECTOR, null, $licence1)
            ->once()
            ->andReturnNull()
            ->shouldReceive('create')
            ->with($address1, EventHistoryTypeEntity::EVENT_CODE_DELETE_SAFETY_INSPECTOR, null, $licence1)
            ->once()
            ->andReturnNull();

        $result = $this->sut->handleCommand($command);

        $expected = [
            'id' => [],
            'messages' => [
                '2 Workshop(s) removed'
            ]
        ];

        $this->assertEquals($expected, $result->toArray());
    }
}
