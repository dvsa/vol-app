<?php

declare(strict_types=1);

/**
 * UpdateGracePeriod.php
 *
 * @author Josh Curtis <josh.curtis@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\GracePeriod;

use Mockery as m;
use Doctrine\ORM\Query;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository\GracePeriod as GracePeriodRepo;
use Dvsa\Olcs\Api\Domain\CommandHandler\GracePeriod\UpdateGracePeriod;
use Dvsa\Olcs\Api\Entity\Licence\GracePeriod;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Transfer\Command\GracePeriod\UpdateGracePeriod as Cmd;

/**
 * Class UpdateGracePeriod
 *
 * @package Dvsa\OlcsTest\Api\Domain\CommandHandler\GracePeriod
 *
 * @author Josh Curtis <josh.curtis@valtech.co.uk>
 */
final class UpdateGracePeriodTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new UpdateGracePeriod();
        $this->mockRepo('GracePeriod', GracePeriodRepo::class);

        parent::setUp();
    }

    public function testHandleCommand(): void
    {
        $data = [
            'id' => 1,
            'startDate' => '2015-01-01',
            'endDate' => '2015-01-02',
            'description' => 'description',
            'gracePeriodType' => GracePeriod::TYPE_FINANCE,
        ];

        $command = Cmd::create($data);

        $type = new RefData(GracePeriod::TYPE_FINANCE);
        $this->repoMap['GracePeriod']
            ->shouldReceive('fetchType')
            ->once()
            ->with(GracePeriod::TYPE_FINANCE)
            ->andReturn($type);

        $this->repoMap['GracePeriod']
            ->shouldReceive('fetchById')->with(1, 1, null)
            ->once()
            ->andReturn(
                m::mock(GracePeriod::class)
                    ->shouldReceive('setStartDate')
                    ->once()
                    ->andReturnNull()
                    ->shouldReceive('setEndDate')
                    ->once()
                    ->andReturnNull()
                    ->shouldReceive('setDescription')->with('description')
                    ->once()
                    ->andReturnNull()
                    ->shouldReceive('setGracePeriodType')
                    ->once()
                    ->with($type)
                    ->andReturnNull()
                    ->shouldReceive('getId')->withNoArgs()
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('save')
            ->once()
            ->with(m::type(GracePeriod::class))
            ->andReturnNull();

        $result = $this->sut->handleCommand($command);

        $expected = [
            'id' => [
                'graceperiod' => null
            ],
            'messages' => [
                'Grace period updated successfully'
            ]
        ];

        $this->assertEquals($expected, $result->toArray());
    }
}
