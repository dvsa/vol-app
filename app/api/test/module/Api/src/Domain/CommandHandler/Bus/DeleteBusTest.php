<?php

declare(strict_types=1);

/**
 * Delete Bus Test
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Bus;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Query;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\CommandHandler\Bus\DeleteBus;
use Dvsa\Olcs\Api\Domain\Repository\Bus as BusRepo;
use Dvsa\Olcs\Api\Domain\Repository\TxcInbox as TxcInboxRepo;
use Dvsa\Olcs\Api\Domain\Repository\EbsrSubmission as EbsrSubmissionRepo;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Transfer\Command\Bus\DeleteBus as Cmd;
use Dvsa\Olcs\Api\Entity\Bus\BusReg as BusEntity;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Entity\Licence\Licence;

/**
 * Delete Bus Test
 */
final class DeleteBusTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new DeleteBus();
        $this->mockRepo('Bus', BusRepo::class);
        $this->mockRepo('TxcInbox', TxcInboxRepo::class);
        $this->mockRepo('EbsrSubmission', EbsrSubmissionRepo::class);

        parent::setUp();
    }

    /**
     * testHandleCommand
     */
    public function testHandleCommand(): void
    {
        $id = 99;
        $previousId = 98;

        $routeNo = 11;
        $variationNo = 22;
        $licenceId = 33;

        $command = Cmd::Create(['id' => $id,]);

        $mockEbsrSubmissionList = new ArrayCollection(['ebsrSubmission1']);
        $mockTxcInboxList = new ArrayCollection(['txcInbox1']);

        /** @var BusEntity $busReg */
        $busReg = m::mock(BusEntity::class);
        $busReg->shouldReceive('getRouteNo')->withNoArgs()
            ->once()
            ->andReturn($routeNo)
            ->shouldReceive('getVariationNo')->withNoArgs()
            ->once()
            ->andReturn($variationNo)
            ->shouldReceive('canDelete')->withNoArgs()
            ->once()
            ->andReturn(true)
            ->shouldReceive('getEbsrSubmissions')->withNoArgs()
            ->once()
            ->andReturn($mockEbsrSubmissionList)
            ->shouldReceive('getTxcInboxs')->withNoArgs()
            ->once()
            ->andReturn($mockTxcInboxList);
        $licence = m::mock(Licence::class);
        $busReg->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn($licenceId);

        $mockPreviousBusReg = m::mock(BusEntity::class);
        $mockPreviousBusReg->expects('getId')->withNoArgs()-> andReturn($previousId);

        $mockFetchList = new \ArrayIterator([0 => $mockPreviousBusReg]);

        $this->repoMap['TxcInbox']->expects('delete')->with('txcInbox1')->andReturnNull();
        $this->repoMap['EbsrSubmission']->expects('delete')->with('ebsrSubmission1')->andReturnNull();
        $this->repoMap['Bus']->expects('fetchUsingId')
            ->with($command, Query::HYDRATE_OBJECT)
            ->andReturn($busReg)
            ->shouldReceive('fetchList')
            ->once()
            ->andReturn($mockFetchList)
            ->shouldReceive('delete')
            ->with(m::type(BusEntity::class))
            ->once()
            ->andReturnNull();

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(Result::class, $result);
        $this->assertSame($previousId, $result->getId('previousBusRegId'));
    }
}
