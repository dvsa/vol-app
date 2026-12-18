<?php

declare(strict_types=1);

/**
 * Undo disqualification test
 *
 * @author Alex Peshkov <alex.pehkov@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Tm;

use Dvsa\Olcs\Api\Domain\CommandHandler\Tm\UndoDisqualification;
use Dvsa\Olcs\Api\Domain\Repository\TransportManager as TransportManagerRepo;
use Dvsa\Olcs\Api\Entity\Tm\TransportManager as TransportManagerEntity;
use Dvsa\Olcs\Transfer\Command\Tm\UndoDisqualification as Cmd;
use Dvsa\Olcs\Transfer\Service\CacheEncryption;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\System\RefData;

/**
 * Undo disqualification test
 *
 * @author Alex Peshkov <alex.pehkov@valtech.co.uk>
 */
final class UndoDisqualificationTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new UndoDisqualification();
        $this->mockRepo('TransportManager', TransportManagerRepo::class);

        $this->mockedSmServices = [
            CacheEncryption::class => m::mock(CacheEncryption::class),
        ];

        parent::setUp();
    }

    #[\Override]
    protected function initReferences(): void
    {
        $this->refData = [
            TransportManagerEntity::TRANSPORT_MANAGER_STATUS_DISQUALIFIED,
            TransportManagerEntity::TRANSPORT_MANAGER_STATUS_CURRENT,
        ];
        parent::initReferences();
    }

    public function testHandleCommand(): void
    {
        $data = [
            'id' => 1
        ];

        $command = Cmd::create($data);

        $tm = m::mock(TransportManagerEntity::class);
        $tmStatus = m::mock(RefData::class);
        $tm->expects('getTmStatus')->withNoArgs()->andReturn($tmStatus);
        $tmStatus->expects('getId')
            ->withNoArgs()
            ->andReturn(TransportManagerEntity::TRANSPORT_MANAGER_STATUS_DISQUALIFIED);
        $tm->expects('setDisqualificationTmCaseId')->with(null)->andReturnNull();
        $tm->expects('setTmStatus')
            ->with($this->refData[TransportManagerEntity::TRANSPORT_MANAGER_STATUS_CURRENT])
            ->andReturnNull();
        $tm = $this->expectedCacheClearFromUserCollection($tm);

        $this->repoMap['TransportManager']
            ->shouldReceive('fetchUsingId')
            ->with($command)
            ->once()
            ->andReturn($tm)
            ->shouldReceive('save')
            ->once()
            ->andReturnNull();

        $result = $this->sut->handleCommand($command);

        $expected = [
            'id' => [],
            'messages' => ['Disqualification removed']
        ];

        $this->assertSame($expected, $result->toArray());
    }

    public function testHandleCommandWithCurrentStatus(): void
    {
        $data = [
            'id' => 1
        ];

        $command = Cmd::create($data);

        $this->repoMap['TransportManager']
            ->shouldReceive('fetchUsingId')
            ->with($command)
            ->once()
            ->andReturn(
                m::mock(TransportManagerEntity::class)
                    ->shouldReceive('getTmStatus')->withNoArgs()
                    ->once()
                    ->andReturn(
                        m::mock()
                            ->shouldReceive('getId')->withNoArgs()
                            ->andReturn(TransportManagerEntity::TRANSPORT_MANAGER_STATUS_CURRENT)
                            ->once()
                            ->getMock()
                    )
                    ->getMock()
            );

        $result = $this->sut->handleCommand($command);

        $expected = [
            'id' => [],
            'messages' => ['TM status is not disqualified']
        ];

        $this->assertSame($expected, $result->toArray());
    }
}
