<?php

declare(strict_types=1);

/**
 * Update Prohibition Test
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Cases\Prohibition;

use Dvsa\Olcs\Api\Domain\CommandHandler\Cases\Prohibition\Update as UpdateCommandHandler;
use Dvsa\Olcs\Api\Domain\Repository\Prohibition;
use Dvsa\Olcs\Api\Entity;
use Dvsa\Olcs\Api\Entity\Prohibition\Prohibition as ProhibitionEntity;
use Dvsa\Olcs\Transfer\Command\Cases\Prohibition\Update as UpdateCommand;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;

/**
 * Update Prohibition Test
 */
final class UpdateTest extends AbstractCommandHandlerTestCase
{
    /**
     * @var UpdateCommandHandler
     */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = new UpdateCommandHandler();
        $this->mockRepo('Prohibition', Prohibition::class);

        parent::setUp();
    }

    #[\Override]
    protected function initReferences(): void
    {
        $this->refData = [
            'pro_t_si',
        ];

        $this->references = [
            Entity\Cases\Cases::class => [
                50 => m::mock(Entity\Cases\Cases::class)
            ],
        ];

        parent::initReferences();
    }

    public function testHandleCommand(): void
    {
        $id = 150;
        $version = 2;

        $data = [
            "id" => $id,
            "version" => $version,
            "prohibitionType" => "pro_t_si",
            "prohibitionDate" => "2015-01-01",
            "isTrailer" => "N",
            "clearedDate" => "2015-01-02",
            "ImposedAt" => 'test imposed at',
        ];

        $command = UpdateCommand::create($data);

        $this->repoMap['Prohibition']
            ->expects('fetchById')
            ->with($id, \Doctrine\Orm\Query::HYDRATE_OBJECT, $version)
            ->andReturn(
                m::mock(ProhibitionEntity::class)

                    ->expects('setProhibitionType')
                    ->andReturn(
                        m::mock(Entity\System\RefData::class)
                            ->shouldReceive('getId')
                            ->andReturn('pro_t_si')
                            ->getMock()
                    )

                    // Get ID
                    ->shouldReceive('getId')->once()
                    ->andReturn($id)

                    ->shouldReceive('setProhibitionDate')
                    ->with("Yes")

                    ->shouldReceive('setProhibitionDate')
                    ->with(m::type(\DateTime::class))->once()

                    ->shouldReceive('setClearedDate')
                    ->with(m::type(\DateTime::class))->once()

                    ->shouldReceive('setIsTrailer')
                    ->with("N")->once()

                    ->shouldReceive('setImposedAt')
                    ->with("test imposed at")

                    ->getMock()
            )
            ->shouldReceive('save')
            ->once();

        $result = $this->sut->handleCommand($command);

        $expectedResult = [
            'id' => [
                'prohibition' => $id,
            ],
            'messages' => [
                'Prohibition Updated'
            ]
        ];

        $this->assertEquals($expectedResult, $result->toArray());
    }
}
