<?php

declare(strict_types=1);

/**
 * Approve Irfo Gv Permit Test
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Irfo;

use Doctrine\ORM\Query;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\CommandHandler\Irfo\ApproveIrfoGvPermit as Sut;
use Dvsa\Olcs\Api\Domain\Repository\IrfoGvPermit as IrfoGvPermitRepo;
use Dvsa\Olcs\Api\Domain\Repository\Fee as FeeRepo;
use Dvsa\Olcs\Api\Entity\Irfo\IrfoGvPermit as IrfoGvPermitEntity;
use Dvsa\Olcs\Transfer\Command\Irfo\ApproveIrfoGvPermit as Cmd;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Fee\Fee;

/**
 * Approve Irfo Gv Permit Test
 */
final class ApproveIrfoGvPermitTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new Sut();
        $this->mockRepo('IrfoGvPermit', IrfoGvPermitRepo::class);
        $this->mockRepo('Fee', FeeRepo::class);

        parent::setUp();
    }

    #[\Override]
    protected function initReferences(): void
    {
        $this->refData = [
            IrfoGvPermitEntity::STATUS_APPROVED,
        ];

        parent::initReferences();
    }

    /**
     * testHandleCommand
     */
    public function testHandleCommand(): void
    {
        $id = 99;

        $fees = [m::mock(Fee::class)];

        $command = Cmd::Create(
            [
                'id' => $id,
            ]
        );

        /** @var IrfoGvPermitEntity $irfoGvPermit */
        $irfoGvPermit = m::mock(IrfoGvPermitEntity::class);
        $irfoGvPermit->shouldReceive('approve')
            ->once()
            ->with($this->refData[IrfoGvPermitEntity::STATUS_APPROVED], $fees)
            ->andReturnNull()
            ->shouldReceive('getId')->withNoArgs()->once()
            ->andReturn($id);

        $this->repoMap['IrfoGvPermit']->expects('fetchUsingId')
            ->with($command, Query::HYDRATE_OBJECT)
            ->andReturn($irfoGvPermit)
            ->shouldReceive('save')
            ->with(m::type(IrfoGvPermitEntity::class))
            ->once()
            ->andReturnNull();

        $this->repoMap['Fee']->expects('fetchFeesByIrfoGvPermitId')
            ->with($id)
            ->andReturn($fees);

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(Result::class, $result);
    }
}
