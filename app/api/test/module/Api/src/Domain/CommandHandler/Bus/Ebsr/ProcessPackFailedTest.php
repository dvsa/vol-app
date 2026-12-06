<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Bus\Ebsr;

use Dvsa\Olcs\Api\Domain\Command\Bus\Ebsr\ProcessPackFailed as ProcessPackFailedCmd;
use Dvsa\Olcs\Api\Domain\Command\Bus\Ebsr\ProcessPackTransaction as ProcessPackTransactionCmd;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\CommandHandler\Bus\Ebsr\ProcessPackFailed;
use Dvsa\Olcs\Api\Entity\Doc\Document;
use Dvsa\Olcs\Api\Entity\Ebsr\EbsrSubmission;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\Command\Queue\Create as CreateQueue;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
final class ProcessPackFailedTest extends ProcessPackTestCase
{
    public function setUp(): void
    {
        $this->sut = new ProcessPackFailed();
        parent::setUp();
    }

    public function testHandleCommand(): void
    {
        $cmdData = [
            'organisation' => 11,
            'id' => 12
        ];

        $command = ProcessPackFailedCmd::create($cmdData);

        $this->commandHandler
            ->shouldReceive('handleCommand')
            ->with(ProcessPackTransactionCmd::class, false)
            ->andReturn(new Result());

        $this->commandHandler
            ->expects('handleCommand')
            ->with(CreateQueue::class, false)
            ->andReturn(new Result());

        $ebsrMock = m::mock(EbsrSubmission::class);
        $documentMock = m::mock(Document::class);
        $documentMock->expects('getDescription')->andReturn('description');
        $ebsrMock->expects('getDocument')->andReturn($documentMock);
        $ebsrMock->expects('finishValidating')
            ->with($this->refData[EbsrSubmission::FAILED_STATUS], ['an_array'])
            ->andReturnSelf();
        $ebsrMock->expects('getId')->andReturn(12);

        $this->repoMap['EbsrSubmission']
            ->expects('fetchUsingId')
            ->with($command)
            ->andReturn($ebsrMock)
            ->shouldReceive('save')
            ->with($ebsrMock)->once()
            ->andReturnSelf();

        $this->sut->handleCommand($command);
    }
}
