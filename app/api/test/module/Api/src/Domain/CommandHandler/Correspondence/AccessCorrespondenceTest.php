<?php

declare(strict_types=1);

/**
 * AccessCorrespondence.php
 *
 * @author Josh Curtis <josh.curtis@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Correspondence;

use Dvsa\Olcs\Api\Domain\CommandHandler\Correspondence\AccessCorrespondence;
use Dvsa\Olcs\Api\Domain\Repository\GracePeriod as CorrespondenceRepo;
use Dvsa\Olcs\Api\Entity\Organisation\CorrespondenceInbox;
use Dvsa\Olcs\Transfer\Command\Correspondence\AccessCorrespondence as Cmd;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;

/**
 * Class AccessCorrespondenceTest
 *
 * @package Dvsa\OlcsTest\Api\Domain\CommandHandler\Correspondence
 *
 * @author Josh Curtis <josh.curtis@valtech.co.uk>
 */
final class AccessCorrespondenceTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new AccessCorrespondence();
        $this->mockRepo('Correspondence', CorrespondenceRepo::class);

        parent::setUp();
    }

    public function testHandleCommand(): void
    {
        $data = [
            'id' => 1,
            'startDate' => '2015-01-01',
            'endDate' => '2015-01-02',
            'description' => 'description'
        ];

        $command = Cmd::create($data);

        $this->repoMap['Correspondence']
            ->shouldReceive('fetchById')->with(1, 1)
            ->once()
            ->andReturn(
                m::mock(CorrespondenceInbox::class)
                    ->shouldReceive('getId')->withNoArgs()
                    ->once()
                    ->andReturnNull()
                    ->shouldReceive('setAccessed')
                    ->with('Y')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('save')
            ->once()
            ->with(m::type(CorrespondenceInbox::class))
            ->andReturnNull();

        $result = $this->sut->handleCommand($command);

        $expected = [
            'id' => [
                'correspondence' => null
            ],
            'messages' => [
                'Correspondence updated successfully'
            ]
        ];

        $this->assertEquals($expected, $result->toArray());
    }
}
