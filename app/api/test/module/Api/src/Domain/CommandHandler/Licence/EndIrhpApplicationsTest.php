<?php

declare(strict_types=1);

/**
 * EndIrhpApplicationsTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Licence;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Api\Domain\CommandHandler\Licence\EndIrhpApplications as CommandHandler;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\Repository\Licence as LicenceRepository;
use Dvsa\Olcs\Api\Entity\IrhpInterface;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Entity\WithdrawableInterface;
use Dvsa\Olcs\Transfer\Command\IrhpApplication\CancelApplication;
use Dvsa\Olcs\Transfer\Command\IrhpApplication\Withdraw;
use Dvsa\Olcs\Api\Domain\Command\Licence\EndIrhpApplications as Command;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\System\RefData;

/**
 * EndIrhpApplicationsTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class EndIrhpApplicationsTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->mockRepo('Licence', LicenceRepository::class);

        $this->sut = new CommandHandler();

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpHandleCommand')]
    public function testHandleCommand(mixed $withdrawReason): void
    {
        $licenceId = 52;

        $irhpApplicationNotYetSubmittedId = 22;
        $irhpApplicationNotYetSubmitted = m::mock(IrhpApplication::class);
        $irhpApplicationNotYetSubmitted->expects('getId')
            ->withNoArgs()
            ->andReturn($irhpApplicationNotYetSubmittedId);
        $status = m::mock(RefData::class);
        $irhpApplicationNotYetSubmitted->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')
            ->withNoArgs()
            ->andReturn(IrhpInterface::STATUS_NOT_YET_SUBMITTED);

        $irhpApplicationUnderConsiderationId = 45;
        $irhpApplicationUnderConsideration = m::mock(IrhpApplication::class);
        $irhpApplicationUnderConsideration->expects('getId')
            ->withNoArgs()
            ->andReturn($irhpApplicationUnderConsiderationId);
        $statusMock = m::mock(RefData::class);
        $irhpApplicationUnderConsideration->expects('getStatus')->withNoArgs()->andReturn($statusMock);
        $statusMock->expects('getId')
            ->withNoArgs()
            ->andReturn(IrhpInterface::STATUS_UNDER_CONSIDERATION);

        $irhpApplicationAwaitingFeeId = 83;
        $irhpApplicationAwaitingFee = m::mock(IrhpApplication::class);
        $irhpApplicationAwaitingFee->expects('getId')
            ->withNoArgs()
            ->andReturn($irhpApplicationAwaitingFeeId);
        $statusMock2 = m::mock(RefData::class);
        $irhpApplicationAwaitingFee->expects('getStatus')->withNoArgs()->andReturn($statusMock2);
        $statusMock2->expects('getId')
            ->withNoArgs()
            ->andReturn(IrhpInterface::STATUS_AWAITING_FEE);

        $ongoingIrhpApplications = new ArrayCollection(
            [$irhpApplicationNotYetSubmitted, $irhpApplicationUnderConsideration, $irhpApplicationAwaitingFee]
        );

        $licence = m::mock(Licence::class)->makePartial();
        $licence->expects('getOngoingIrhpApplications')
            ->withNoArgs()
            ->andReturn($ongoingIrhpApplications);

        $this->repoMap['Licence']->expects('fetchById')
            ->with($licenceId)
            ->andReturn($licence);

        $this->expectedSideEffect(
            CancelApplication::class,
            ['id' => $irhpApplicationNotYetSubmittedId],
            new Result()
        );

        $this->expectedSideEffect(
            Withdraw::class,
            [
                'id' => $irhpApplicationUnderConsiderationId,
                'reason' => $withdrawReason
            ],
            new Result()
        );

        $this->expectedSideEffect(
            Withdraw::class,
            [
                'id' => $irhpApplicationAwaitingFeeId,
                'reason' => $withdrawReason
            ],
            new Result()
        );

        $command = Command::create(
            [
                'id' => $licenceId,
                'reason' => $withdrawReason
            ]
        );
        $result = $this->sut->handleCommand($command);

        $this->assertSame(
            ['Cleared IRHP applications for licence 52'],
            $result->getMessages()
        );
    }

    public static function dpHandleCommand(): \Iterator
    {
        yield [WithdrawableInterface::WITHDRAWN_REASON_BY_USER];
        yield [WithdrawableInterface::WITHDRAWN_REASON_PERMITS_REVOKED];
    }
}
