<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Entity\Permits;

use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Domain\Exception\ForbiddenException;
use Dvsa\Olcs\Api\Domain\Exception\RuntimeException;
use Dvsa\Olcs\Api\Domain\Exception\ValidationException;
use Dvsa\Olcs\Api\Entity\ContactDetails\Country;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;
use Dvsa\Olcs\Api\Entity\WithdrawableInterface;
use Dvsa\OlcsTest\Api\Entity\Abstracts\EntityTester;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEcmtAutomaticallyWithdrawn;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEcmtApggAppSubmitted;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEcmtApggIssued;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEcmtApsgIssued;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEcmtApsgSuccessful;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEcmtApsgUnsuccessful;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEcmtApsgPartSuccessful;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEcmtApsgAppSubmitted;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEcmtShortTermApggIssued;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEcmtShortTermApsgIssued;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEcmtShortTermAutomaticallyWithdrawn;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEcmtShortTermSuccessful;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEcmtShortTermUnsuccessful;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEcmtShortTermApsgPartSuccessful;
use Dvsa\Olcs\Api\Domain\Command\Email\SendEcmtShortTermAppSubmitted;
use Dvsa\Olcs\Api\Entity\Doc\Document;
use Dvsa\Olcs\Api\Entity\Fee\Fee;
use Dvsa\Olcs\Api\Entity\Fee\FeeType;
use Dvsa\Olcs\Api\Entity\Generic\Answer;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationPath;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationStep;
use Dvsa\Olcs\Api\Entity\Generic\Question;
use Dvsa\Olcs\Api\Entity\Generic\QuestionText;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Task\Task;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication as Entity;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitType;
use Dvsa\Olcs\Api\Entity\Permits\Sectors;
use Dvsa\Olcs\Api\Entity\Permits\Traits\ApplicationAcceptConsts;
use Dvsa\Olcs\Api\Entity\SectionableInterface;
use Dvsa\Olcs\Api\Entity\IrhpInterface;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;
use Dvsa\Olcs\Api\Entity\System\Category;
use Dvsa\Olcs\Api\Entity\System\SubCategory;

/**
 * IrhpApplication Entity Unit Tests
 *
 * Initially auto-generated but won't be overridden
 */
final class IrhpApplicationEntityTest extends EntityTester
{
    /**
     * Define the entity to test
     *
     * @var string
     */
    protected $entityClass = Entity::class;

    /**
     * @var Entity|m\MockInterface
     */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $this->sut->initCollections();

        parent::setUp();
    }

    public function testGetCalculatedBundleValues(): void
    {
        $businessProcess = m::mock(RefData::class);

        $this->sut->shouldReceive('getApplicationRef')
            ->once()
            ->withNoArgs()
            ->andReturn('appRef')
            ->shouldReceive('canBeCancelled')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('canBeTerminated')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('canBeWithdrawn')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('canBeDeclined')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('canBeSubmitted')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('canBeResetToNotYetSubmittedFromValid')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('canBeResetToNotYetSubmittedFromCancelled')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('canBeRevivedFromWithdrawn')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('canBeRevivedFromUnsuccessful')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('hasOutstandingFees')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('getOutstandingFeeAmount')
            ->once()
            ->withNoArgs()
            ->andReturn(0)
            ->shouldReceive('getSectionCompletion')
            ->once()
            ->withNoArgs()
            ->andReturn([])
            ->shouldReceive('hasCheckedAnswers')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('hasMadeDeclaration')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('isNotYetSubmitted')
            ->once()
            ->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('isOverviewAccessible')
            ->once()
            ->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('isSubmittedForConsideration')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('isValid')->withNoArgs()->once()
            ->andReturn(false)
            ->shouldReceive('isFeePaid')->withNoArgs()->once()
            ->andReturn(false)
            ->shouldReceive('isIssueInProgress')->withNoArgs()->once()
            ->andReturn(false)
            ->shouldReceive('isAwaitingFee')->withNoArgs()->once()
            ->andReturn(false)
            ->shouldReceive('isUnderConsideration')->withNoArgs()->twice()
            ->andReturn(false)
            ->shouldReceive('isCancelled')->withNoArgs()->once()
            ->andReturn(false)
            ->shouldReceive('isWithdrawn')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('isDeclined')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('isReadyForNoOfPermits')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('isBilateral')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('isMultilateral')
            ->once()
            ->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('canCheckAnswers')
            ->once()
            ->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('canMakeDeclaration')
            ->once()
            ->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('getPermitsRequired')
            ->once()
            ->withNoArgs()
            ->andReturn(0)
            ->shouldReceive('canUpdateCountries')
            ->once()
            ->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('getQuestionAnswerData')
            ->once()
            ->withNoArgs()
            ->andReturn([])
            ->shouldReceive('getBusinessProcess')
            ->once()
            ->withNoArgs()
            ->andReturn($businessProcess)
            ->shouldReceive('requiresPreAllocationCheck')
            ->once()
            ->withNoArgs()
            ->andReturn(true);

        $this->assertSame(
            [
                'applicationRef' => 'appRef',
                'canBeCancelled' => false,
                'canBeTerminated' => false,
                'canBeWithdrawn' => false,
                'canBeGranted' => false,
                'canBeDeclined' => false,
                'canBeSubmitted' => false,
                'canBeResetToNotYetSubmittedFromValid' => false,
                'canBeResetToNotYetSubmittedFromCancelled' => false,
                'canBeRevivedFromWithdrawn' => false,
                'canBeRevivedFromUnsuccessful' => false,
                'hasOutstandingFees' => false,
                'outstandingFeeAmount' => 0,
                'sectionCompletion' => [],
                'hasCheckedAnswers' => false,
                'hasMadeDeclaration' => false,
                'isNotYetSubmitted' => true,
                'isOverviewAccessible' => true,
                'isSubmittedForConsideration' => false,
                'isValid' => false,
                'isFeePaid' => false,
                'isIssueInProgress' => false,
                'isAwaitingFee' => false,
                'isUnderConsideration' => false,
                'isReadyForNoOfPermits' => false,
                'isCancelled' => false,
                'isWithdrawn' => false,
                'isDeclined' => false,
                'isBilateral' => false,
                'isMultilateral' => false,
                'canCheckAnswers' => true,
                'canMakeDeclaration' => true,
                'permitsRequired' => 0,
                'canUpdateCountries' => true,
                'questionAnswerData' => [],
                'businessProcess' => $businessProcess,
                'requiresPreAllocationCheck' => true,
            ],
            $this->sut->getCalculatedBundleValues()
        );
    }

    public function testGetApplicationRef(): void
    {
        $this->sut->setId(987);

        $licence = m::mock(Licence::class);
        $licence->expects('getLicNo')->withNoArgs()
            ->andReturn('ABC123');

        $this->sut->setLicence($licence);

        $this->assertSame('ABC123 / 987', $this->sut->getApplicationRef());
    }

    public function testGetRelatedOrganisation(): void
    {
        $organisation = m::mock(Organisation::class);

        $licence = m::mock(Licence::class);
        $licence->expects('getOrganisation')->withNoArgs()
            ->andReturn($organisation);

        $this->sut->setLicence($licence);

        $this->assertSame(
            $organisation,
            $this->sut->getRelatedOrganisation()
        );
    }

    public function testGetRelatedLicence(): void
    {
        $licence = m::mock(Licence::class);
        $entity = $this->createNewEntity(null, null, null, $licence);
        $this->assertSame($licence, $entity->getRelatedLicence());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsValid')]
    public function testIsValid(mixed $status, mixed $expected): void
    {
        $this->sut->setStatus(new RefData($status));
        $this->assertSame($expected, $this->sut->isValid());
    }

    public static function dpTestIsValid(): \Iterator
    {
        yield [IrhpInterface::STATUS_CANCELLED, false];
        yield [IrhpInterface::STATUS_NOT_YET_SUBMITTED, false];
        yield [IrhpInterface::STATUS_UNDER_CONSIDERATION, false];
        yield [IrhpInterface::STATUS_WITHDRAWN, false];
        yield [IrhpInterface::STATUS_AWAITING_FEE, false];
        yield [IrhpInterface::STATUS_FEE_PAID, false];
        yield [IrhpInterface::STATUS_UNSUCCESSFUL, false];
        yield [IrhpInterface::STATUS_ISSUING, false];
        yield [IrhpInterface::STATUS_VALID, true];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsUnderConsideration')]
    public function testIsUnderConsideration(mixed $status, mixed $expected): void
    {
        $this->sut->setStatus(new RefData($status));
        $this->assertSame($expected, $this->sut->isUnderConsideration());
    }

    public static function dpTestIsUnderConsideration(): \Iterator
    {
        yield [IrhpInterface::STATUS_CANCELLED, false];
        yield [IrhpInterface::STATUS_NOT_YET_SUBMITTED, false];
        yield [IrhpInterface::STATUS_UNDER_CONSIDERATION, true];
        yield [IrhpInterface::STATUS_WITHDRAWN, false];
        yield [IrhpInterface::STATUS_AWAITING_FEE, false];
        yield [IrhpInterface::STATUS_FEE_PAID, false];
        yield [IrhpInterface::STATUS_UNSUCCESSFUL, false];
        yield [IrhpInterface::STATUS_ISSUING, false];
        yield [IrhpInterface::STATUS_VALID, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsAwaitingFee')]
    public function testIsAwaitingFee(mixed $status, mixed $expected): void
    {
        $this->sut->setStatus(new RefData($status));
        $this->assertSame($expected, $this->sut->isAwaitingFee());
    }

    public static function dpTestIsAwaitingFee(): \Iterator
    {
        yield [IrhpInterface::STATUS_CANCELLED, false];
        yield [IrhpInterface::STATUS_NOT_YET_SUBMITTED, false];
        yield [IrhpInterface::STATUS_UNDER_CONSIDERATION, false];
        yield [IrhpInterface::STATUS_WITHDRAWN, false];
        yield [IrhpInterface::STATUS_AWAITING_FEE, true];
        yield [IrhpInterface::STATUS_FEE_PAID, false];
        yield [IrhpInterface::STATUS_UNSUCCESSFUL, false];
        yield [IrhpInterface::STATUS_ISSUING, false];
        yield [IrhpInterface::STATUS_VALID, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsFeePaid')]
    public function testIsFeePaid(mixed $status, mixed $expected): void
    {
        $this->sut->setStatus(new RefData($status));
        $this->assertSame($expected, $this->sut->isFeePaid());
    }

    public static function dpTestIsFeePaid(): \Iterator
    {
        yield [IrhpInterface::STATUS_CANCELLED, false];
        yield [IrhpInterface::STATUS_NOT_YET_SUBMITTED, false];
        yield [IrhpInterface::STATUS_UNDER_CONSIDERATION, false];
        yield [IrhpInterface::STATUS_WITHDRAWN, false];
        yield [IrhpInterface::STATUS_AWAITING_FEE, false];
        yield [IrhpInterface::STATUS_FEE_PAID, true];
        yield [IrhpInterface::STATUS_UNSUCCESSFUL, false];
        yield [IrhpInterface::STATUS_ISSUING, false];
        yield [IrhpInterface::STATUS_VALID, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsIssueInProgress')]
    public function testIsIssueInProgress(mixed $status, mixed $expected): void
    {
        $this->sut->setStatus(new RefData($status));
        $this->assertSame($expected, $this->sut->isIssueInProgress());
    }

    public static function dpTestIsIssueInProgress(): \Iterator
    {
        yield [IrhpInterface::STATUS_CANCELLED, false];
        yield [IrhpInterface::STATUS_NOT_YET_SUBMITTED, false];
        yield [IrhpInterface::STATUS_UNDER_CONSIDERATION, false];
        yield [IrhpInterface::STATUS_WITHDRAWN, false];
        yield [IrhpInterface::STATUS_AWAITING_FEE, false];
        yield [IrhpInterface::STATUS_FEE_PAID, false];
        yield [IrhpInterface::STATUS_UNSUCCESSFUL, false];
        yield [IrhpInterface::STATUS_ISSUING, true];
        yield [IrhpInterface::STATUS_VALID, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsActive')]
    public function testIsActive(mixed $status, mixed $expected): void
    {
        $this->sut->setStatus(new RefData($status));
        $this->assertSame($expected, $this->sut->isActive());
    }

    public static function dpTestIsActive(): \Iterator
    {
        yield [IrhpInterface::STATUS_CANCELLED, false];
        yield [IrhpInterface::STATUS_NOT_YET_SUBMITTED, true];
        yield [IrhpInterface::STATUS_UNDER_CONSIDERATION, true];
        yield [IrhpInterface::STATUS_WITHDRAWN, false];
        yield [IrhpInterface::STATUS_AWAITING_FEE, true];
        yield [IrhpInterface::STATUS_FEE_PAID, true];
        yield [IrhpInterface::STATUS_UNSUCCESSFUL, false];
        yield [IrhpInterface::STATUS_ISSUING, true];
        yield [IrhpInterface::STATUS_VALID, false];
        yield [IrhpInterface::STATUS_EXPIRED, false];
    }

    /**
     * Tests cancelling an application
     */
    public function testCancel(): void
    {
        $entity = m::mock(Entity::class)->makePartial();
        $entity->setStatus(new RefData(IrhpInterface::STATUS_NOT_YET_SUBMITTED));
        $entity->cancel(new RefData(IrhpInterface::STATUS_CANCELLED));
        $this->assertSame(IrhpInterface::STATUS_CANCELLED, $entity->getStatus()->getId());
        $this->assertSame(date('Y-m-d'), $entity->getCancellationDate()->format('Y-m-d'));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCancelException')]
    public function testCancelException(mixed $status): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(Entity::ERR_CANT_CANCEL);
        $entity = m::mock(Entity::class)->makePartial();
        $entity->setStatus(new RefData($status));
        $entity->cancel(new RefData(IrhpInterface::STATUS_CANCELLED));
    }

    /**
     * Pass array of app status to make sure an exception is thrown
     *
     * @return \Iterator<(int | string), mixed>
     */
    public static function dpCancelException(): \Iterator
    {
        yield [IrhpInterface::STATUS_CANCELLED];
        yield [IrhpInterface::STATUS_UNDER_CONSIDERATION];
        yield [IrhpInterface::STATUS_WITHDRAWN];
        yield [IrhpInterface::STATUS_AWAITING_FEE];
        yield [IrhpInterface::STATUS_FEE_PAID];
        yield [IrhpInterface::STATUS_UNSUCCESSFUL];
        yield [IrhpInterface::STATUS_ISSUING];
        yield [IrhpInterface::STATUS_VALID];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestCanBeCancelled')]
    public function testCanBeCancelled(mixed $status, mixed $expected): void
    {
        $this->sut->setStatus(new RefData($status));
        $this->assertSame($expected, $this->sut->canBeCancelled());
    }

    public static function dpTestCanBeCancelled(): \Iterator
    {
        yield [IrhpInterface::STATUS_CANCELLED, false];
        yield [IrhpInterface::STATUS_NOT_YET_SUBMITTED, true];
        yield [IrhpInterface::STATUS_UNDER_CONSIDERATION, false];
        yield [IrhpInterface::STATUS_WITHDRAWN, false];
        yield [IrhpInterface::STATUS_AWAITING_FEE, false];
        yield [IrhpInterface::STATUS_FEE_PAID, false];
        yield [IrhpInterface::STATUS_UNSUCCESSFUL, false];
        yield [IrhpInterface::STATUS_ISSUING, false];
        yield [IrhpInterface::STATUS_VALID, false];
    }

    public function testTerminate(): void
    {
        $this->sut->expects('canBeTerminated')
            ->withNoArgs()
            ->andReturnTrue();

        $terminateStatus = m::mock(RefData::class);

        $this->sut->terminate($terminateStatus);
        $this->assertSame($terminateStatus, $this->sut->getStatus());
        $this->assertInstanceOf(DateTime::class, $this->sut->getExpiryDate());
    }

    public function testTerminateException(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(Entity::ERR_CANT_TERMINATE);

        $this->sut->expects('canBeTerminated')
            ->withNoArgs()
            ->andReturnFalse();

        $this->sut->terminate(m::mock(RefData::class));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanBeTerminated')]
    public function testCanBeTerminated(mixed $isValidCertificateOfRoadworthiness, mixed $expected): void
    {
        $this->sut->expects('isValidCertificateOfRoadworthiness')
            ->withNoArgs()
            ->andReturn($isValidCertificateOfRoadworthiness);

        $this->assertSame(
            $expected,
            $this->sut->canBeTerminated()
        );
    }

    public static function dpCanBeTerminated(): \Iterator
    {
        yield [false, false];
        yield [true, true];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsValidCertificateOfRoadworthiness')]
    public function testIsValidCertificateOfRoadworthiness(mixed $isValid, mixed $isCertificateOfRoadworthiness, mixed $expected): void
    {
        $this->sut->expects('isValid')
            ->withNoArgs()
            ->andReturn($isValid);
        $this->sut->shouldReceive('isCertificateOfRoadworthiness')
            ->withNoArgs()
            ->andReturn($isCertificateOfRoadworthiness);

        $this->assertSame(
            $expected,
            $this->sut->canBeTerminated()
        );
    }

    public static function dpIsValidCertificateOfRoadworthiness(): \Iterator
    {
        yield [false, false, false];
        yield [false, true, false];
        yield [true, false, false];
        yield [true, true, true];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsCancelled')]
    public function testIsCancelled(mixed $status, mixed $expected): void
    {
        $this->sut->setStatus(new RefData($status));
        $this->assertSame($expected, $this->sut->isCancelled());
    }

    public static function dpTestIsCancelled(): \Iterator
    {
        yield [IrhpInterface::STATUS_CANCELLED, true];
        yield [IrhpInterface::STATUS_NOT_YET_SUBMITTED, false];
        yield [IrhpInterface::STATUS_UNDER_CONSIDERATION, false];
        yield [IrhpInterface::STATUS_WITHDRAWN, false];
        yield [IrhpInterface::STATUS_AWAITING_FEE, false];
        yield [IrhpInterface::STATUS_FEE_PAID, false];
        yield [IrhpInterface::STATUS_UNSUCCESSFUL, false];
        yield [IrhpInterface::STATUS_ISSUING, false];
        yield [IrhpInterface::STATUS_VALID, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanBeWithdrawn')]
    public function testCanBeWithdrawn(mixed $reasonRefData, mixed $isUnderConsideration, mixed $isAwaitingFee, mixed $expected): void
    {
        $this->sut->expects('isUnderConsideration')
            ->withNoArgs()
            ->andReturn($isUnderConsideration);

        $this->sut->shouldReceive('isAwaitingFee')
            ->withNoArgs()
            ->andReturn($isAwaitingFee);

        $this->assertSame(
            $expected,
            $this->sut->canBeWithdrawn($reasonRefData)
        );
    }

    public static function dpCanBeWithdrawn(): \Iterator
    {
        yield [null, false, false, false];
        yield [new RefData(WithdrawableInterface::WITHDRAWN_REASON_NOTSUCCESS), false, false, false];
        yield [new RefData(WithdrawableInterface::WITHDRAWN_REASON_UNPAID), false, false, false];
        yield [new RefData(WithdrawableInterface::WITHDRAWN_REASON_BY_USER), false, false, false];
        yield [new RefData(WithdrawableInterface::WITHDRAWN_REASON_PERMITS_REVOKED), false, false, false];
        yield [null, true, false, true];
        yield [new RefData(WithdrawableInterface::WITHDRAWN_REASON_NOTSUCCESS), true, false, true];
        yield [new RefData(WithdrawableInterface::WITHDRAWN_REASON_UNPAID), true, false, true];
        yield [new RefData(WithdrawableInterface::WITHDRAWN_REASON_BY_USER), true, false, true];
        yield [new RefData(WithdrawableInterface::WITHDRAWN_REASON_PERMITS_REVOKED), true, false, true];
        yield [null, false, true, true];
        yield [new RefData(WithdrawableInterface::WITHDRAWN_REASON_NOTSUCCESS), false, true, true];
        yield [new RefData(WithdrawableInterface::WITHDRAWN_REASON_UNPAID), false, true, true];
        yield [new RefData(WithdrawableInterface::WITHDRAWN_REASON_BY_USER), false, true, true];
        yield [new RefData(WithdrawableInterface::WITHDRAWN_REASON_PERMITS_REVOKED), false, true, true];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanBeWithdrawnReasonDeclined')]
    public function testCanBeWithdrawnReasonDeclined(mixed $canBeDeclined): void
    {
        $declinedReasonRefData = new RefData(WithdrawableInterface::WITHDRAWN_REASON_DECLINED);

        $this->sut->expects('canBeDeclined')
            ->withNoArgs()
            ->andReturn($canBeDeclined);

        $this->assertSame(
            $canBeDeclined,
            $this->sut->canBeWithdrawn($declinedReasonRefData)
        );
    }

    public static function dpCanBeWithdrawnReasonDeclined(): \Iterator
    {
        yield [true];
        yield [false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsWithdrawn')]
    public function testIsWithdrawn(mixed $status, mixed $expected): void
    {
        $entity = $this->createNewEntity(null, new RefData($status));
        $this->assertSame($expected, $entity->isWithdrawn());
    }

    public static function dpTestIsWithdrawn(): \Iterator
    {
        yield [IrhpInterface::STATUS_CANCELLED, false];
        yield [IrhpInterface::STATUS_NOT_YET_SUBMITTED, false];
        yield [IrhpInterface::STATUS_UNDER_CONSIDERATION, false];
        yield [IrhpInterface::STATUS_WITHDRAWN, true];
        yield [IrhpInterface::STATUS_AWAITING_FEE, false];
        yield [IrhpInterface::STATUS_FEE_PAID, false];
        yield [IrhpInterface::STATUS_UNSUCCESSFUL, false];
        yield [IrhpInterface::STATUS_ISSUING, false];
        yield [IrhpInterface::STATUS_VALID, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsDeclined')]
    public function testIsDeclined(mixed $reason, mixed $expected): void
    {
        $entity = $this->createNewEntity(null, new RefData(IrhpInterface::STATUS_WITHDRAWN));
        $entity->setWithdrawReason(new RefData($reason));
        $this->assertSame($expected, $entity->isDeclined());
    }

    public static function dpTestIsDeclined(): \Iterator
    {
        yield [WithdrawableInterface::WITHDRAWN_REASON_DECLINED, true];
        yield [WithdrawableInterface::WITHDRAWN_REASON_BY_USER, false];
        yield [WithdrawableInterface::WITHDRAWN_REASON_UNPAID, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpWithdraw')]
    public function testWithdraw(mixed $checkReasonAgainstStatus, bool $expectValidationWithReason): void
    {
        $withdrawReason = m::mock(RefData::class);
        $expectedValidationWithdrawReason = $expectValidationWithReason ? $withdrawReason : null;

        $withdrawStatus = m::mock(RefData::class);

        $this->sut->expects('canBeWithdrawn')
            ->with($expectedValidationWithdrawReason)
            ->andReturnTrue();

        $this->sut->withdraw(
            $withdrawStatus,
            $withdrawReason,
            $checkReasonAgainstStatus
        );

        $this->assertSame(
            $withdrawStatus,
            $this->sut->getStatus()
        );

        $this->assertSame(
            $withdrawReason,
            $this->sut->getWithdrawReason()
        );

        $this->assertSame(
            date('Y-m-d'),
            $this->sut->getWithdrawnDate()->format('Y-m-d')
        );
    }

    public static function dpWithdraw(): \Iterator
    {
        yield [true, true];
        yield [false, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpWithdrawException')]
    public function testWithdrawException(
        mixed $withdrawReasonRefData,
        mixed $checkReasonAgainstStatus,
        mixed $expectedValidationWithdrawReasonRefData,
        mixed $expectedError
    ): void {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($expectedError);

        $withdrawStatusRefData = m::mock(RefData::class);

        $this->sut->expects('canBeWithdrawn')
            ->with($expectedValidationWithdrawReasonRefData)
            ->andReturnFalse();

        $this->sut->withdraw(
            $withdrawStatusRefData,
            $withdrawReasonRefData,
            $checkReasonAgainstStatus
        );
    }

    public static function dpWithdrawException(): \Iterator
    {
        $notSuccessRefData = new RefData(WithdrawableInterface::WITHDRAWN_REASON_NOTSUCCESS);
        $unpaidRefData = new RefData(WithdrawableInterface::WITHDRAWN_REASON_UNPAID);
        $byUserRefData = new RefData(WithdrawableInterface::WITHDRAWN_REASON_BY_USER);
        $declinedRefData = new RefData(WithdrawableInterface::WITHDRAWN_REASON_DECLINED);
        $permitsRevokedRefData = new RefData(WithdrawableInterface::WITHDRAWN_REASON_PERMITS_REVOKED);
        yield [
            $notSuccessRefData,
            true,
            $notSuccessRefData,
            WithdrawableInterface::ERR_CANT_WITHDRAW,
        ];
        yield [
            $unpaidRefData,
            true,
            $unpaidRefData,
            WithdrawableInterface::ERR_CANT_WITHDRAW,
        ];
        yield [
            $byUserRefData,
            true,
            $byUserRefData,
            WithdrawableInterface::ERR_CANT_WITHDRAW,
        ];
        yield [
            $declinedRefData,
            true,
            $declinedRefData,
            WithdrawableInterface::ERR_CANT_DECLINE,
        ];
        yield [
            $permitsRevokedRefData,
            true,
            $permitsRevokedRefData,
            WithdrawableInterface::ERR_CANT_WITHDRAW,
        ];
        yield [
            $notSuccessRefData,
            false,
            null,
            WithdrawableInterface::ERR_CANT_WITHDRAW,
        ];
        yield [
            $unpaidRefData,
            false,
            null,
            WithdrawableInterface::ERR_CANT_WITHDRAW,
        ];
        yield [
            $byUserRefData,
            false,
            null,
            WithdrawableInterface::ERR_CANT_WITHDRAW,
        ];
        yield [
            $declinedRefData,
            false,
            null,
            WithdrawableInterface::ERR_CANT_DECLINE,
        ];
        yield [
            $permitsRevokedRefData,
            false,
            null,
            WithdrawableInterface::ERR_CANT_WITHDRAW,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('trueOrFalseProvider')]
    public function testIsBilateral(mixed $isBilateral): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->shouldReceive('isBilateral')->once()->withNoArgs()->andReturn($isBilateral);
        $entity = $this->createNewEntity(null, null, $irhpPermitType);
        $this->assertSame($isBilateral, $entity->isBilateral());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('trueOrFalseProvider')]
    public function testIsCertificateOfRoadworthiness(mixed $isCertificateOfRoadworthiness): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->shouldReceive('isCertificateOfRoadworthiness')->once()->withNoArgs()->andReturn($isCertificateOfRoadworthiness);
        $entity = $this->createNewEntity(null, null, $irhpPermitType);
        $this->assertSame($isCertificateOfRoadworthiness, $entity->isCertificateOfRoadworthiness());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('trueOrFalseProvider')]
    public function testIsCertificateOfRoadworthinessVehicle(mixed $isCertificateOfRoadworthinessVehicle): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isCertificateOfRoadworthinessVehicle')
            ->withNoArgs()
            ->andReturn($isCertificateOfRoadworthinessVehicle);

        $entity = $this->createNewEntity(null, null, $irhpPermitType);

        $this->assertSame(
            $isCertificateOfRoadworthinessVehicle,
            $entity->isCertificateOfRoadworthinessVehicle()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('trueOrFalseProvider')]
    public function testIsCertificateOfRoadworthinessTrailer(mixed $isCertificateOfRoadworthinessTrailer): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isCertificateOfRoadworthinessTrailer')
            ->withNoArgs()
            ->andReturn($isCertificateOfRoadworthinessTrailer);

        $entity = $this->createNewEntity(null, null, $irhpPermitType);

        $this->assertSame(
            $isCertificateOfRoadworthinessTrailer,
            $entity->isCertificateOfRoadworthinessTrailer()
        );
    }


    #[\PHPUnit\Framework\Attributes\DataProvider('trueOrFalseProvider')]
    public function testIsMultiStock(mixed $isMultiStock): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->shouldReceive('isMultiStock')->once()->withNoArgs()->andReturn($isMultiStock);
        $entity = $this->createNewEntity(null, null, $irhpPermitType);
        $this->assertSame($isMultiStock, $entity->isMultiStock());
    }

    public static function trueOrFalseProvider(): \Iterator
    {
        yield [true];
        yield [false];
    }

    public function testGetAssociatedStock(): void
    {
        $irhpPermitStock = m::mock(IrhpPermitStock::class);

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->shouldReceive('isMultiStock')->once()->withNoArgs()->andReturn(false);

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitWindow->shouldReceive('getIrhpPermitStock')
            ->once()
            ->withNoArgs()
            ->andReturn($irhpPermitStock);

        $entity = $this->createNewEntity(null, null, $irhpPermitType);
        $entity->setIrhpPermitApplications(new ArrayCollection([$irhpPermitApplication]));

        $this->assertSame($irhpPermitStock, $entity->getAssociatedStock());
    }

    public function testGetAssociatedStockMultiStockException(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Multi stock permit types can\'t use this method');

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->shouldReceive('isMultiStock')->once()->withNoArgs()->andReturn(true);

        $entity = $this->createNewEntity(null, null, $irhpPermitType);

        $entity->getAssociatedStock();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsNotYetSubmitted')]
    public function testIsNotYetSubmitted(mixed $status, mixed $expectedNotYetSubmitted): void
    {
        $statusRefData = m::mock(RefData::class);
        $statusRefData->expects('getId')->withNoArgs()
            ->andReturn($status);

        $irhpApplication = new Entity();
        $irhpApplication->setStatus($statusRefData);

        $this->assertSame(
            $expectedNotYetSubmitted,
            $irhpApplication->isNotYetSubmitted()
        );
    }

    public static function dpIsNotYetSubmitted(): \Iterator
    {
        yield [IrhpInterface::STATUS_CANCELLED, false];
        yield [IrhpInterface::STATUS_NOT_YET_SUBMITTED, true];
        yield [IrhpInterface::STATUS_UNDER_CONSIDERATION, false];
        yield [IrhpInterface::STATUS_WITHDRAWN, false];
        yield [IrhpInterface::STATUS_AWAITING_FEE, false];
        yield [IrhpInterface::STATUS_FEE_PAID, false];
        yield [IrhpInterface::STATUS_UNSUCCESSFUL, false];
        yield [IrhpInterface::STATUS_ISSUING, false];
        yield [IrhpInterface::STATUS_VALID, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsOverviewAccessible')]
    public function testIsOverviewAccessible(mixed $isNotYetSubmitted, mixed $expected): void
    {
        $this->sut->shouldReceive('isBilateral')
            ->withNoArgs()
            ->andReturnFalse();

        $this->sut->expects('isNotYetSubmitted')
            ->withNoArgs()
            ->andReturn($isNotYetSubmitted);

        $this->assertSame(
            $expected,
            $this->sut->isOverviewAccessible()
        );
    }

    public static function dpIsOverviewAccessible(): \Iterator
    {
        yield [true, true];
        yield [false, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsOverviewAccessibleBilateral')]
    public function testIsOverviewAccessibleBilateral(mixed $isNotYetSubmitted, \Closure $createCountries, mixed $expected): void
    {
        $this->sut->shouldReceive('isBilateral')
            ->withNoArgs()
            ->andReturnTrue();

        $this->sut->setCountrys($createCountries());

        $this->sut->expects('isNotYetSubmitted')
            ->withNoArgs()
            ->andReturn($isNotYetSubmitted);

        $this->assertSame(
            $expected,
            $this->sut->isOverviewAccessible()
        );
    }

    public static function dpIsOverviewAccessibleBilateral(): \Iterator
    {
        $emptyCountries = static fn () => new ArrayCollection();

        $populatedCountries = static fn () => new ArrayCollection(
            [
                m::mock(Country::class),
                m::mock(Country::class)
            ]
        );
        yield [false, $emptyCountries, false];
        yield [false, $populatedCountries, false];
        yield [true, $emptyCountries, false];
        yield [true, $populatedCountries, true];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsSubmittedForConsideration')]
    public function testIsSubmittedForConsideration(mixed $irhpPermitTypeId, mixed $status, mixed $expected): void
    {
        $irhpPermitType = new IrhpPermitType();
        $irhpPermitType->setId($irhpPermitTypeId);

        $statusRefData = m::mock(RefData::class);
        $statusRefData->shouldReceive('getId')->withNoArgs()
            ->andReturn($status);

        $irhpApplication = new Entity();
        $irhpApplication->setStatus($statusRefData);
        $irhpApplication->setIrhpPermitType($irhpPermitType);

        $this->assertSame(
            $expected,
            $irhpApplication->isSubmittedForConsideration()
        );
    }

    public static function dpIsSubmittedForConsideration(): \Iterator
    {
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT, IrhpInterface::STATUS_CANCELLED, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT, IrhpInterface::STATUS_NOT_YET_SUBMITTED, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT, IrhpInterface::STATUS_UNDER_CONSIDERATION, true];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT, IrhpInterface::STATUS_WITHDRAWN, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT, IrhpInterface::STATUS_AWAITING_FEE, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT, IrhpInterface::STATUS_FEE_PAID, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT, IrhpInterface::STATUS_UNSUCCESSFUL, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT, IrhpInterface::STATUS_ISSUING, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT, IrhpInterface::STATUS_VALID, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM, IrhpInterface::STATUS_CANCELLED, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM, IrhpInterface::STATUS_NOT_YET_SUBMITTED, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM, IrhpInterface::STATUS_UNDER_CONSIDERATION, true];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM, IrhpInterface::STATUS_WITHDRAWN, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM, IrhpInterface::STATUS_AWAITING_FEE, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM, IrhpInterface::STATUS_FEE_PAID, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM, IrhpInterface::STATUS_UNSUCCESSFUL, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM, IrhpInterface::STATUS_ISSUING, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM, IrhpInterface::STATUS_VALID, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL, IrhpInterface::STATUS_CANCELLED, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL, IrhpInterface::STATUS_NOT_YET_SUBMITTED, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL, IrhpInterface::STATUS_UNDER_CONSIDERATION, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL, IrhpInterface::STATUS_WITHDRAWN, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL, IrhpInterface::STATUS_AWAITING_FEE, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL, IrhpInterface::STATUS_FEE_PAID, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL, IrhpInterface::STATUS_UNSUCCESSFUL, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL, IrhpInterface::STATUS_ISSUING, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL, IrhpInterface::STATUS_VALID, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL, IrhpInterface::STATUS_CANCELLED, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL, IrhpInterface::STATUS_NOT_YET_SUBMITTED, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL, IrhpInterface::STATUS_UNDER_CONSIDERATION, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL, IrhpInterface::STATUS_WITHDRAWN, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL, IrhpInterface::STATUS_AWAITING_FEE, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL, IrhpInterface::STATUS_FEE_PAID, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL, IrhpInterface::STATUS_UNSUCCESSFUL, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL, IrhpInterface::STATUS_ISSUING, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL, IrhpInterface::STATUS_VALID, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL, IrhpInterface::STATUS_CANCELLED, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL, IrhpInterface::STATUS_NOT_YET_SUBMITTED, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL, IrhpInterface::STATUS_UNDER_CONSIDERATION, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL, IrhpInterface::STATUS_WITHDRAWN, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL, IrhpInterface::STATUS_AWAITING_FEE, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL, IrhpInterface::STATUS_FEE_PAID, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL, IrhpInterface::STATUS_UNSUCCESSFUL, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL, IrhpInterface::STATUS_ISSUING, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL, IrhpInterface::STATUS_VALID, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanBeUpdated')]
    public function testCanBeUpdated(
        mixed $isNotYetSubmitted,
        mixed $isUnderConsideration,
        mixed $isValid,
        mixed $isCertificateOfRoadworthiness,
        mixed $expectedCanBeUpdated
    ): void {
        $this->sut->expects('isNotYetSubmitted')
            ->withNoArgs()
            ->andReturn($isNotYetSubmitted);
        $this->sut->shouldReceive('isUnderConsideration')
            ->withNoArgs()
            ->andReturn($isUnderConsideration);
        $this->sut->shouldReceive('isValid')
            ->withNoArgs()
            ->andReturn($isValid);
        $this->sut->shouldReceive('isCertificateOfRoadworthiness')
            ->withNoArgs()
            ->andReturn($isCertificateOfRoadworthiness);

        $this->assertSame(
            $expectedCanBeUpdated,
            $this->sut->canBeUpdated()
        );
    }

    public static function dpCanBeUpdated(): \Iterator
    {
        yield [false, false, false, false, false];
        yield [true, false, false, false, true];
        yield [false, true, false, false, true];
        yield [false, false, true, false, false];
        yield [true, false, false, true, true];
        yield [false, true, false, true, true];
        yield [false, false, true, true, true];
    }

    public function testHasCheckedAnswers(): void
    {
        $this->sut->shouldReceive('isBilateral')
            ->withNoArgs()->twice()
            ->andReturn(false);

        $this->assertFalse($this->sut->hasCheckedAnswers());

        $this->sut->setCheckedAnswers(true);
        $this->assertTrue($this->sut->hasCheckedAnswers());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpHasCheckedAnswersBilateral')]
    public function testHasCheckedAnswersBilateral(mixed $checkedAnswers): void
    {
        $this->sut->expects('isBilateral')
            ->withNoArgs()
            ->andReturnTrue();

        $this->sut->setCheckedAnswers($checkedAnswers);

        $this->assertFalse($this->sut->hasCheckedAnswers());
    }

    public static function dpHasCheckedAnswersBilateral(): \Iterator
    {
        yield [true];
        yield [false];
    }

    public function testHasMadeDeclaration(): void
    {
        $this->assertFalse($this->sut->hasMadeDeclaration());

        $this->sut->setDeclaration(true);
        $this->assertTrue($this->sut->hasMadeDeclaration());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanBeSubmitted')]
    public function testCanBeSubmittedFalseIfAlreadySubmittedOrNotEligible(
        mixed $isNotYetSubmitted,
        mixed $isEligibleForPermits,
        mixed $allSectionsCompleted,
        mixed $expectedCanBeSubmitted
    ): void {
        $sections = ['allCompleted' => $allSectionsCompleted];

        $this->sut->expects('isNotYetSubmitted')
            ->withNoArgs()
            ->andReturn($isNotYetSubmitted);
        $this->sut->shouldReceive('getSectionCompletion')
            ->withNoArgs()
            ->andReturn($sections);

        $licence = m::mock(Licence::class);
        $licence->shouldReceive('isEligibleForPermits')
            ->withNoArgs()
            ->andReturn($isEligibleForPermits);

        $this->sut->setLicence($licence);

        $this->assertSame(
            $expectedCanBeSubmitted,
            $this->sut->canBeSubmitted()
        );
    }

    public static function dpCanBeSubmitted(): \Iterator
    {
        yield 'not yet submitted, not eligible, incomplete' => [true, false, false, false];
        yield 'not yet submitted, not eligible, complete' => [true, false, true, false];
        yield 'not yet submitted, eligible, incomplete' => [true, true, false, false];
        yield 'not yet submitted, eligible, complete' => [true, true, true, true];
        yield 'already submitted, not eligible, complete' => [false, false, true, false];
        yield 'already submitted, eligible, complete' => [false, true, true, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestCanUpdateCountries')]
    public function testCanUpdateCountries(mixed $canBeUpdated, mixed $irhpPermitTypeId, mixed $isFieldReadyToComplete, mixed $expected): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->shouldReceive('getId')->withNoArgs()
            ->andReturn($irhpPermitTypeId);

        $this->sut->expects('canBeUpdated')->withNoArgs()
            ->andReturn($canBeUpdated)
            ->shouldReceive('getIrhpPermitType')->withNoArgs()
            ->andReturn($irhpPermitType)
            ->shouldReceive('isFieldReadyToComplete')
            ->with('countries')
            ->andReturn($isFieldReadyToComplete);

        $this->assertSame($expected, $this->sut->canUpdateCountries());
    }

    public static function dpTestCanUpdateCountries(): \Iterator
    {
        yield 'cannot be updated' => [
            'canBeUpdated' => false,
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL,
            'isFieldReadyToComplete' => true,
            'expected' => false,
        ];
        yield 'incorrect type' => [
            'canBeUpdated' => true,
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL,
            'isFieldReadyToComplete' => true,
            'expected' => false,
        ];
        yield 'the field not ready to complete' => [
            'canBeUpdated' => true,
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL,
            'isFieldReadyToComplete' => false,
            'expected' => false,
        ];
        yield 'can be updated' => [
            'canBeUpdated' => true,
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL,
            'isFieldReadyToComplete' => true,
            'expected' => true,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsReadyForNoOfPermits')]
    public function testIsReadyForNoOfPermits(
        mixed $canBeUpdated,
        \Closure $createIrhpPermitApplications,
        mixed $expectedIsReadyForNoOfPermits
    ): void {
        $irhpApplication = m::mock(Entity::class)->makePartial();

        $irhpApplication->expects('canBeUpdated')->withNoArgs()
            ->andReturn($canBeUpdated);

        $irhpApplication->setIrhpPermitApplications(
            new ArrayCollection($createIrhpPermitApplications())
        );

        $this->assertSame(
            $expectedIsReadyForNoOfPermits,
            $irhpApplication->isReadyForNoOfPermits()
        );
    }

    public static function dpIsReadyForNoOfPermits(): \Iterator
    {
        $twoIrhpPermitApplications = static fn () => [
            m::mock(IrhpPermitApplication::class),
            m::mock(IrhpPermitApplication::class),
        ];
        $noIrhpPermitApplications = static fn () => [];

        yield [
            true,
            $twoIrhpPermitApplications,
            true
        ];
        yield [
            true,
            $noIrhpPermitApplications,
            false
        ];
        yield [
            false,
            $twoIrhpPermitApplications,
            false
        ];
        yield [
            false,
            $noIrhpPermitApplications,
            false
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpHasOutstandingFees')]
    public function testHasOutstandingFees(mixed $feesData, mixed $expectedResult): void
    {
        $this->sut->setFees(
            $this->createFeesArrayCollectionFromArrayData($feesData)
        );

        $this->assertSame($expectedResult, $this->sut->hasOutstandingFees());
    }

    public static function dpHasOutstandingFees(): \Iterator
    {
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_APP
                ],
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_ISSUE
                ],
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_IRFOGVPERMIT
                ]
            ],
            'expectedResult' => false
        ];
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_DUP
                ],
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_BUSAPP
                ]
            ],
            'expectedResult' => false
        ];
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_APP
                ],
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_ISSUE
                ],
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_IRFOGVPERMIT
                ]
            ],
            'expectedResult' => true
        ];
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_APP
                ],
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_ISSUE
                ],
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_IRFOGVPERMIT
                ]
            ],
            'expectedResult' => true
        ];
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_APP
                ],
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_ISSUE
                ],
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_IRFOGVPERMIT
                ]
            ],
            'expectedResult' => true
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIssueFeeOverdue')]
    public function testIssueFeeOverdue(mixed $thresholdDays, mixed $dateAfterThreshold, mixed $dateOfThreshold, mixed $dateBeforeThreshold): void
    {
        $fee1 = m::mock(Fee::class)->makePartial();
        $fee1->shouldReceive('isOutstanding')->never();
        $fee1->shouldNotReceive('getFeeType');
        $fee1->setInvoicedDate($dateAfterThreshold);

        $fee2 = m::mock(Fee::class)->makePartial();
        $fee2->shouldReceive('isOutstanding')->never();
        $fee2->shouldNotReceive('getFeeType');
        $fee2->setInvoicedDate($dateBeforeThreshold);

        $fee3 = m::mock(Fee::class)->makePartial();
        $fee3->shouldReceive('isOutstanding')->once()->withNoArgs()->andReturn(true);
        $feeType = m::mock(FeeType::class);
        $fee3->expects('getFeeType')->withNoArgs()->andReturn($feeType);
        $feeType->shouldReceive('isIrhpApplicationIssue')->once()->withNoArgs()->andReturn(false);
        $fee3->setInvoicedDate($dateOfThreshold);

        $fee4 = m::mock(Fee::class)->makePartial();
        $fee4->shouldReceive('isOutstanding')->once()->withNoArgs()->andReturn(false);
        $fee4->shouldNotReceive('getFeeType');
        $fee4->setInvoicedDate($dateOfThreshold);

        $fee5 = m::mock(Fee::class)->makePartial();
        $fee5->shouldReceive('isOutstanding')->once()->withNoArgs()->andReturn(true);
        $feeTypeMock = m::mock(FeeType::class);
        $fee5->expects('getFeeType')->withNoArgs()->andReturn($feeTypeMock);
        $feeTypeMock->shouldReceive('isIrhpApplicationIssue')->once()->withNoArgs()->andReturn(true);
        $fee5->setInvoicedDate($dateOfThreshold);

        $feesCollection = new ArrayCollection([$fee1, $fee2, $fee3, $fee4, $fee5]);

        $this->sut->setFees($feesCollection);

        $this->assertCount(4, $this->sut->getFeesByAge($thresholdDays));

        $this->assertTrue($this->sut->issueFeeOverdue($thresholdDays));
    }

    public static function dpIssueFeeOverdue(): \Iterator
    {
        yield [
            10,
            new \DateTime('-9 weekdays'),
            new \DateTime('-10 weekdays'),
            new \DateTime('-11 weekdays')
        ];
        yield [
            5,
            new \DateTime('-4 weekdays'),
            new \DateTime('-5 weekdays'),
            new \DateTime('-6 weekdays')
        ];
    }

    #[\PHPUnit\Framework\Attributes\Group('pins-current-behaviour')]
    public function testGetFeesByAgeKeepsLoadedDateStringsOnBothSidesOfTheCutoff(): void
    {
        $older = m::mock(Fee::class)->makePartial();
        $older->setInvoicedDate('2000-01-02T03:04:05+0000');
        $newer = m::mock(Fee::class)->makePartial();
        $newer->setInvoicedDate('2999-01-02T03:04:05+0000');

        $this->sut->setFees(new ArrayCollection([$older, $newer]));

        $result = $this->sut->getFeesByAge(10);

        $this->assertSame([$newer, $older], $result->getValues());
    }

    public function testGetLatestIssueFeeSortsAFeeWithNoInvoicedDateLast(): void
    {
        $dated = m::mock(Fee::class)->makePartial();
        $dated->setInvoicedDate('2019-01-04T00:00:00+0000');
        $feeType = m::mock(FeeType::class);
        $dated->expects('getFeeType')->withNoArgs()->andReturn($feeType);
        $feeTypeMock = m::mock();
        $feeType->expects('getFeeType')->withNoArgs()->andReturn($feeTypeMock);
        $feeTypeMock->expects('getId')->withNoArgs()->andReturn(FeeType::FEE_TYPE_IRHP_ISSUE);
        $newer = m::mock(Fee::class)->makePartial();
        $newer->setInvoicedDate('2019-01-08T00:00:00+0000');
        $feeTypeMock2 = m::mock(FeeType::class);
        $newer->expects('getFeeType')->withNoArgs()->andReturn($feeTypeMock2);
        $feeTypeMock3 = m::mock();
        $feeTypeMock2->expects('getFeeType')->withNoArgs()->andReturn($feeTypeMock3);
        $feeTypeMock3->expects('getId')->withNoArgs()->andReturn(FeeType::FEE_TYPE_IRHP_ISSUE);
        $undated = m::mock(Fee::class)->makePartial();
        $undated->setInvoicedDate(null);
        $feeTypeMock4 = m::mock(FeeType::class);
        $undated->expects('getFeeType')->withNoArgs()->andReturn($feeTypeMock4);
        $feeTypeMock5 = m::mock();
        $feeTypeMock4->expects('getFeeType')->withNoArgs()->andReturn($feeTypeMock5);
        $feeTypeMock5->expects('getId')->withNoArgs()->andReturn(FeeType::FEE_TYPE_IRHP_ISSUE);

        $this->sut->setFees(new ArrayCollection([$undated, $dated, $newer]));
        $this->assertSame($newer, $this->sut->getLatestIssueFee());

        $this->sut->setFees(new ArrayCollection([$undated, $dated]));
        $this->assertSame($dated, $this->sut->getLatestIssueFee());

        $this->sut->setFees(new ArrayCollection([$undated]));
        $this->assertSame($undated, $this->sut->getLatestIssueFee());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIssueFeeOverdueBoundary')]
    public function testIssueFeeOverdueBoundary(mixed $days, mixed $expected): void
    {
        $invoiceDate = new \DateTime('-' . $days . ' weekdays');

        $fee = m::mock(Fee::class)->makePartial();
        $fee->shouldReceive('isOutstanding')->withNoArgs()->times($expected)->andReturn(true);
        $feeType = m::mock(FeeType::class);
        $fee->shouldReceive('getFeeType')->withNoArgs()->zeroOrMoreTimes()->andReturn($feeType);
        $feeType->shouldReceive('isIrhpApplicationIssue')->withNoArgs()->times($expected)->andReturn(true);
        $fee->setInvoicedDate($invoiceDate);

        $feesCollection = new ArrayCollection([$fee]);

        $this->sut->setFees($feesCollection);

        $this->assertEquals(
            $expected,
            $this->sut->issueFeeOverdue(10)
        );
    }

    public static function dpIssueFeeOverdueBoundary(): \Iterator
    {
        yield [9, 0];
        yield [10, 1];
        yield [11, 1];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetLatestOutstandingApplicationFee')]
    public function testGetLatestOutstandingApplicationFee(mixed $feesData, mixed $expectedIndex): void
    {
        $fees = $this->createFeesArrayCollectionFromArrayData($feesData);
        $this->sut->setFees($fees);

        $latestOutstandingIssueFee = $this->sut->getLatestOutstandingApplicationFee();

        if (is_null($expectedIndex)) {
            $this->assertNotInstanceOf(\Dvsa\Olcs\Api\Entity\Fee\Fee::class, $latestOutstandingIssueFee);
        }

        $this->assertSame($expectedIndex === null ? null : $fees[$expectedIndex], $latestOutstandingIssueFee);
    }

    public static function dpGetLatestOutstandingApplicationFee(): \Iterator
    {
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_BUSAPP
                ],
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_BUSVAR
                ]
            ],
            'expectedIndex' => null
        ];
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_APP
                ],
                [
                    'invoicedDate' => '2019-01-08',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_APP
                ]
            ],
            'expectedIndex' => 1
        ];
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-08',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_APP
                ],
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_APP
                ]
            ],
            'expectedIndex' => 0
        ];
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_APP
                ],
                [
                    'invoicedDate' => '2019-01-08',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_APP
                ]
            ],
            'expectedIndex' => 0
        ];
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_APP
                ],
                [
                    'invoicedDate' => '2019-01-08',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_ISSUE
                ]
            ],
            'expectedIndex' => 0
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetLatestOutstandingIssueFee')]
    public function testGetLatestOutstandingIssueFee(mixed $feesData, mixed $expectedIndex): void
    {
        $fees = $this->createFeesArrayCollectionFromArrayData($feesData);
        $this->sut->setFees($fees);

        $latestOutstandingIssueFee = $this->sut->getLatestOutstandingIssueFee();

        if (is_null($expectedIndex)) {
            $this->assertNotInstanceOf(\Dvsa\Olcs\Api\Entity\Fee\Fee::class, $latestOutstandingIssueFee);
        }

        $this->assertSame($expectedIndex === null ? null : $fees[$expectedIndex], $latestOutstandingIssueFee);
    }

    public static function dpGetLatestOutstandingIssueFee(): \Iterator
    {
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_BUSAPP
                ],
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_BUSVAR
                ]
            ],
            'expectedIndex' => null
        ];
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_ISSUE
                ],
                [
                    'invoicedDate' => '2019-01-08',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_ISSUE
                ]
            ],
            'expectedIndex' => 1
        ];
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-08',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_ISSUE
                ],
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_ISSUE
                ]
            ],
            'expectedIndex' => 0
        ];
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_ISSUE
                ],
                [
                    'invoicedDate' => '2019-01-08',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_ISSUE
                ]
            ],
            'expectedIndex' => 0
        ];
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_ISSUE
                ],
                [
                    'invoicedDate' => '2019-01-08',
                    'isOutstanding' => true,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_APP
                ]
            ],
            'expectedIndex' => 0
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetLatestIssueFee')]
    public function testGetLatestIssueFee(mixed $feesData, mixed $expectedIndex): void
    {
        $fees = $this->createFeesArrayCollectionFromArrayData($feesData);
        $this->sut->setFees($fees);

        $latestOutstandingIssueFee = $this->sut->getLatestIssueFee();

        if (is_null($expectedIndex)) {
            $this->assertNotInstanceOf(\Dvsa\Olcs\Api\Entity\Fee\Fee::class, $latestOutstandingIssueFee);
        }

        $this->assertSame($expectedIndex === null ? null : $fees[$expectedIndex], $latestOutstandingIssueFee);
    }

    public static function dpGetLatestIssueFee(): \Iterator
    {
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_BUSAPP
                ],
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_BUSVAR
                ]
            ],
            'expectedIndex' => null
        ];
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_ISSUE
                ],
                [
                    'invoicedDate' => '2019-01-08',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_ISSUE
                ]
            ],
            'expectedIndex' => 1
        ];
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-08',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_ISSUE
                ],
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_ISSUE
                ]
            ],
            'expectedIndex' => 0
        ];
        yield [
            'feesData' => [
                [
                    'invoicedDate' => '2019-01-04',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_ISSUE
                ],
                [
                    'invoicedDate' => '2019-01-08',
                    'isOutstanding' => false,
                    'feeTypeId' => FeeType::FEE_TYPE_IRHP_APP
                ]
            ],
            'expectedIndex' => 0
        ];
    }

    private function createFeesArrayCollectionFromArrayData(mixed $feesData): ArrayCollection
    {
        $fees = [];
        foreach ($feesData as $feeData) {
            $fee = m::mock(Fee::class)->makePartial();
            $fee->shouldReceive('isOutstanding')->withNoArgs()
                ->andReturn($feeData['isOutstanding']);
            $feeType = m::mock(FeeType::class);
            $fee->shouldReceive('getFeeType')->withNoArgs()->zeroOrMoreTimes()->andReturn($feeType);
            $feeTypeMock = m::mock();
            $feeType->shouldReceive('getFeeType')->withNoArgs()->zeroOrMoreTimes()->andReturn($feeTypeMock);
            $feeTypeMock->shouldReceive('getId')->withNoArgs()
                ->andReturn($feeData['feeTypeId']);
            $fee->setInvoicedDate(
                $feeData['invoicedDate'] === null ? null : $feeData['invoicedDate'] . 'T00:00:00+0000'
            );

            $fees[] = $fee;
        }

        return new ArrayCollection($fees);
    }

    public function testGetOutstandingFees(): void
    {
        $outstandingIrhpAppFee = m::mock(Fee::class);
        $outstandingIrhpAppFee->shouldReceive('isOutstanding')->withNoArgs()->once()->andReturn(true);
        $feeType = m::mock(FeeType::class);
        $outstandingIrhpAppFee->expects('getFeeType')->withNoArgs()->andReturn($feeType);
        $feeTypeMock = m::mock();
        $feeType->expects('getFeeType')->withNoArgs()->andReturn($feeTypeMock);
        $feeTypeMock->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn(FeeType::FEE_TYPE_IRHP_APP);

        $outstandingIrhpIssueFee = m::mock(Fee::class);
        $outstandingIrhpIssueFee->shouldReceive('isOutstanding')->withNoArgs()->once()->andReturn(true);
        $feeTypeMock2 = m::mock(FeeType::class);
        $outstandingIrhpIssueFee->expects('getFeeType')->withNoArgs()->andReturn($feeTypeMock2);
        $feeTypeMock3 = m::mock();
        $feeTypeMock2->expects('getFeeType')->withNoArgs()->andReturn($feeTypeMock3);
        $feeTypeMock3->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn(FeeType::FEE_TYPE_IRHP_ISSUE);

        $outstandingIrfoGvPermitFee = m::mock(Fee::class);
        $outstandingIrfoGvPermitFee->shouldReceive('isOutstanding')->withNoArgs()->once()->andReturn(true);
        $feeTypeMock4 = m::mock(FeeType::class);
        $outstandingIrfoGvPermitFee->expects('getFeeType')->withNoArgs()->andReturn($feeTypeMock4);
        $feeTypeMock5 = m::mock();
        $feeTypeMock4->expects('getFeeType')->withNoArgs()->andReturn($feeTypeMock5);
        $feeTypeMock5->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn(FeeType::FEE_TYPE_IRFOGVPERMIT);

        $notOutstandingIrhpAppFee = m::mock(Fee::class);
        $notOutstandingIrhpAppFee->shouldReceive('isOutstanding')->withNoArgs()->once()->andReturn(false);
        $notOutstandingIrhpAppFee->shouldNotReceive('getFeeType');

        $notOutstandingIrhpIssueFee = m::mock(Fee::class);
        $notOutstandingIrhpIssueFee->shouldReceive('isOutstanding')->withNoArgs()->once()->andReturn(false);
        $notOutstandingIrhpIssueFee->shouldNotReceive('getFeeType');

        $notOutstandingIrfoGvPermitFee = m::mock(Fee::class);
        $notOutstandingIrfoGvPermitFee->shouldReceive('isOutstanding')->withNoArgs()->once()->andReturn(false);
        $notOutstandingIrfoGvPermitFee->shouldNotReceive('getFeeType');

        $allFees = [
            $outstandingIrhpAppFee,
            $outstandingIrhpIssueFee,
            $outstandingIrfoGvPermitFee,
            $notOutstandingIrhpAppFee,
            $notOutstandingIrhpIssueFee,
            $notOutstandingIrfoGvPermitFee,
        ];

        $outstandingFees = [
            $outstandingIrhpAppFee,
            $outstandingIrhpIssueFee,
            $outstandingIrfoGvPermitFee,
        ];

        $fees = new ArrayCollection($allFees);

        $this->sut->setFees($fees);

        $this->assertSame($outstandingFees, $this->sut->getOutstandingFees());
    }

    public function testGetOutstandingFeeAmount(): void
    {
        $outstandingIrhpAppFee = m::mock(Fee::class);
        $outstandingIrhpAppFee->shouldReceive('isOutstanding')->withNoArgs()->once()->andReturn(true);
        $outstandingIrhpAppFee->shouldReceive('getGrossAmount')->withNoArgs()->once()->andReturn(25.56);
        $feeType = m::mock(FeeType::class);
        $outstandingIrhpAppFee->expects('getFeeType')->withNoArgs()->andReturn($feeType);
        $feeTypeMock = m::mock();
        $feeType->expects('getFeeType')->withNoArgs()->andReturn($feeTypeMock);
        $feeTypeMock->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn(FeeType::FEE_TYPE_IRHP_APP);

        $outstandingIrhpIssueFee = m::mock(Fee::class);
        $outstandingIrhpIssueFee->shouldReceive('isOutstanding')->withNoArgs()->once()->andReturn(true);
        $outstandingIrhpIssueFee->shouldReceive('getGrossAmount')->withNoArgs()->once()->andReturn(50);
        $feeTypeMock2 = m::mock(FeeType::class);
        $outstandingIrhpIssueFee->expects('getFeeType')->withNoArgs()->andReturn($feeTypeMock2);
        $feeTypeMock3 = m::mock();
        $feeTypeMock2->expects('getFeeType')->withNoArgs()->andReturn($feeTypeMock3);
        $feeTypeMock3->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn(FeeType::FEE_TYPE_IRHP_ISSUE);

        $outstandingFees = [
            $outstandingIrhpAppFee,
            $outstandingIrhpIssueFee
        ];

        $fees = new ArrayCollection($outstandingFees);

        $this->sut->setFees($fees);

        $this->assertEqualsWithDelta(75.56, $this->sut->getOutstandingFeeAmount(), PHP_FLOAT_EPSILON);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGetSectionCompletionMultilateral')]
    public function testGetSectionCompletionMultilateral(\Closure $createData, mixed $expected): void
    {
        $data = $createData();

        $irhpPermitType = m::mock(IrhpPermitType::class)->makePartial();
        $irhpPermitType->setId(IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL);

        $this->sut->setIrhpPermitType($irhpPermitType);
        $this->sut->setIrhpPermitApplications($data['irhpPermitApplications']);
        $this->sut->setCheckedAnswers($data['checkedAnswers']);
        $this->sut->setDeclaration($data['declaration']);

        $this->assertSame($expected, $this->sut->getSectionCompletion());
    }

    public static function dpTestGetSectionCompletionMultilateral(): array
    {
        $irhpPermitAppWithoutPermits = static fn () => m::mock(IrhpPermitApplication::class)->makePartial();

        $irhpPermitAppWithPermits = static function () {
            $irhpPermitApplication = m::mock(IrhpPermitApplication::class)->makePartial();
            $irhpPermitApplication->setPermitsRequired(10);

            return $irhpPermitApplication;
        };

        return [
            'No data set' => [
                'createData' => static fn () => [
                    'irhpPermitApplications' => new ArrayCollection(),
                    'checkedAnswers' => false,
                    'declaration' => false,
                ],
                'expected' => [
                    'permitsRequired' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                    'checkedAnswers' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                    'declaration' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                    'totalSections' => 3,
                    'totalCompleted' => 0,
                    'allCompleted' => false,
                ],
            ],
            'IRHP permit apps with all apps without permits required set' => [
                'createData' => static fn () => [
                    'irhpPermitApplications' => new ArrayCollection(
                        [
                            $irhpPermitAppWithoutPermits(),
                            $irhpPermitAppWithoutPermits()
                        ]
                    ),
                    'checkedAnswers' => false,
                    'declaration' => false,
                ],
                'expected' => [
                    'permitsRequired' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                    'checkedAnswers' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                    'declaration' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                    'totalSections' => 3,
                    'totalCompleted' => 0,
                    'allCompleted' => false,
                ],
            ],
            'IRHP permit apps with one app without permits required set' => [
                'createData' => static fn () => [
                    'irhpPermitApplications' => new ArrayCollection(
                        [
                            $irhpPermitAppWithPermits(),
                            $irhpPermitAppWithoutPermits()
                        ]
                    ),
                    'checkedAnswers' => false,
                    'declaration' => false,
                ],
                'expected' => [
                    'permitsRequired' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                    'checkedAnswers' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                    'declaration' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                    'totalSections' => 3,
                    'totalCompleted' => 0,
                    'allCompleted' => false,
                ],
            ],
            'IRHP permit apps with all apps with permits required set' => [
                'createData' => static fn () => [
                    'irhpPermitApplications' => new ArrayCollection(
                        [
                            $irhpPermitAppWithPermits(),
                            $irhpPermitAppWithPermits()
                        ]
                    ),
                    'checkedAnswers' => false,
                    'declaration' => false,
                ],
                'expected' => [
                    'permitsRequired' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                    'checkedAnswers' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                    'declaration' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                    'totalSections' => 3,
                    'totalCompleted' => 1,
                    'allCompleted' => false,
                ],
            ],
            'Checked answers set' => [
                'createData' => static fn () => [
                    'irhpPermitApplications' => new ArrayCollection(
                        [
                            $irhpPermitAppWithPermits(),
                            $irhpPermitAppWithPermits()
                        ]
                    ),
                    'checkedAnswers' => true,
                    'declaration' => false,
                ],
                'expected' => [
                    'permitsRequired' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                    'checkedAnswers' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                    'declaration' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                    'totalSections' => 3,
                    'totalCompleted' => 2,
                    'allCompleted' => false,
                ],
            ],
            'Declaration set' => [
                'createData' => static fn () => [
                    'irhpPermitApplications' => new ArrayCollection(
                        [
                            $irhpPermitAppWithPermits(),
                            $irhpPermitAppWithPermits()
                        ]
                    ),
                    'checkedAnswers' => true,
                    'declaration' => true,
                ],
                'expected' => [
                    'permitsRequired' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                    'checkedAnswers' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                    'declaration' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                    'totalSections' => 3,
                    'totalCompleted' => 3,
                    'allCompleted' => true,
                ],
            ],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGetSectionCompletionBilateral')]
    public function testGetSectionCompletionBilateral(mixed $data, mixed $expected): void
    {
        $this->sut->expects('getBilateralCountriesAndStatuses')
            ->withNoArgs()
            ->andReturn($data['countries']);

        $irhpPermitType = m::mock(IrhpPermitType::class)->makePartial();
        $irhpPermitType->setId(IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL);

        $this->sut->setIrhpPermitType($irhpPermitType);
        $this->sut->setDeclaration($data['declaration']);

        $this->assertSame($expected, $this->sut->getSectionCompletion());
    }

    public static function dpTestGetSectionCompletionBilateral(): \Iterator
    {
        $incompleteCountries = [
            [
                Entity::COUNTRY_PROPERTY_STATUS => SectionableInterface::SECTION_COMPLETION_COMPLETED
            ],
            [
                Entity::COUNTRY_PROPERTY_STATUS => SectionableInterface::SECTION_COMPLETION_INCOMPLETE
            ],
        ];

        $completedCountries = [
            [
                Entity::COUNTRY_PROPERTY_STATUS => SectionableInterface::SECTION_COMPLETION_COMPLETED
            ],
            [
                Entity::COUNTRY_PROPERTY_STATUS => SectionableInterface::SECTION_COMPLETION_COMPLETED
            ],
        ];
        yield 'Countries not completed' => [
            'data' => [
                'countries' => $incompleteCountries,
                'declaration' => false,
                'canBeSubmitted' => false,
            ],
            'expected' => [
                'countries' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                'declaration' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                'submitAndPay' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                'totalSections' => 3,
                'totalCompleted' => 0,
                'allCompleted' => false,
            ],
        ];
        yield 'Countries completed, declaration not set' => [
            'data' => [
                'countries' => $completedCountries,
                'declaration' => false,
                'canBeSubmitted' => false,
            ],
            'expected' => [
                'countries' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                'declaration' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                'submitAndPay' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                'totalSections' => 3,
                'totalCompleted' => 1,
                'allCompleted' => false,
            ],
        ];
        yield 'Countries completed, declaration set' => [
            'data' => [
                'countries' => $completedCountries,
                'declaration' => true,
                'canBeSubmitted' => true,
            ],
            'expected' => [
                'countries' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                'declaration' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                'submitAndPay' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                'totalSections' => 3,
                'totalCompleted' => 3,
                'allCompleted' => true,
            ],
        ];
    }

    public function testGetSectionCompletionForUndefinedIrhpPermitType(): void
    {
        // undefined IRHP Permit Type id
        $irhpPermitTypeId = 99999;

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'Missing required definition of sections for irhpPermitTypeId: ' . $irhpPermitTypeId
        );

        $irhpPermitType = m::mock(IrhpPermitType::class)->makePartial();
        $irhpPermitType->setId($irhpPermitTypeId);

        $this->sut->setIrhpPermitType($irhpPermitType);

        $this->sut->getSectionCompletion();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanCheckAnswersForApplicationPathEnabled')]
    public function testCanCheckAnswersForApplicationPathEnabled(
        mixed $irhpPermitTypeId,
        mixed $status,
        mixed $questionAnswerData,
        mixed $expected
    ): void {
        $irhpPermitType = new IrhpPermitType();
        $irhpPermitType->setId($irhpPermitTypeId);
        $this->sut->setIrhpPermitType($irhpPermitType);

        $this->sut->setStatus(new RefData($status));

        $this->sut->shouldReceive('getQuestionAnswerData')->withNoArgs()
            ->andReturn($questionAnswerData);

        $this->assertSame($expected, $this->sut->canCheckAnswers());
    }

    public static function dpCanCheckAnswersForApplicationPathEnabled(): \Iterator
    {
        yield 'ECMT Removal - not yet submitted - check answers cannot start' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL,
            'status' => IrhpInterface::STATUS_NOT_YET_SUBMITTED,
            'questionAnswerData' => [
                [
                    'section' => 'checkedAnswers',
                    'slug' => 'custom-check-answers',
                    'questionShort' => 'section.name.application-check-answers',
                    'question' => 'section.name.application-check-answers',
                    'answer' => null,
                    'status' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                ],
            ],
            'expected' => false,
        ];
        yield 'ECMT Removal - not yet submitted - check answers not started' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL,
            'status' => IrhpInterface::STATUS_NOT_YET_SUBMITTED,
            'questionAnswerData' => [
                [
                    'section' => 'checkedAnswers',
                    'slug' => 'custom-check-answers',
                    'questionShort' => 'section.name.application-check-answers',
                    'question' => 'section.name.application-check-answers',
                    'answer' => null,
                    'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                ],
            ],
            'expected' => true,
        ];
        yield 'ECMT Removal - not yet submitted - check answers completed' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL,
            'status' => IrhpInterface::STATUS_NOT_YET_SUBMITTED,
            'questionAnswerData' => [
                [
                    'section' => 'checkedAnswers',
                    'slug' => 'custom-check-answers',
                    'questionShort' => 'section.name.application-check-answers',
                    'question' => 'section.name.application-check-answers',
                    'answer' => 1,
                    'status' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                ],
            ],
            'expected' => true,
        ];
        yield 'ECMT Removal - under consideration - check answers not started' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL,
            'status' => IrhpInterface::STATUS_UNDER_CONSIDERATION,
            'questionAnswerData' => [
                [
                    'section' => 'checkedAnswers',
                    'slug' => 'custom-check-answers',
                    'questionShort' => 'section.name.application-check-answers',
                    'question' => 'section.name.application-check-answers',
                    'answer' => null,
                    'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                ],
            ],
            'expected' => true,
        ];
        yield 'ECMT Removal - withdrawn - check answers not started' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL,
            'status' => IrhpInterface::STATUS_WITHDRAWN,
            'questionAnswerData' => [
                [
                    'section' => 'checkedAnswers',
                    'slug' => 'custom-check-answers',
                    'questionShort' => 'section.name.application-check-answers',
                    'question' => 'section.name.application-check-answers',
                    'answer' => null,
                    'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                ],
            ],
            'expected' => false,
        ];
        yield 'ECMT Removal - cancelled - check answers not started' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL,
            'status' => IrhpInterface::STATUS_CANCELLED,
            'questionAnswerData' => [
                [
                    'section' => 'checkedAnswers',
                    'slug' => 'custom-check-answers',
                    'questionShort' => 'section.name.application-check-answers',
                    'question' => 'section.name.application-check-answers',
                    'answer' => null,
                    'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                ],
            ],
            'expected' => false,
        ];
        yield 'ECMT Short Term - not yet submitted - check answers cannot start' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM,
            'status' => IrhpInterface::STATUS_NOT_YET_SUBMITTED,
            'questionAnswerData' => [
                [
                    'section' => 'checkedAnswers',
                    'slug' => 'custom-check-answers',
                    'questionShort' => 'section.name.application-check-answers',
                    'question' => 'section.name.application-check-answers',
                    'answer' => null,
                    'status' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                ],
            ],
            'expected' => false,
        ];
        yield 'ECMT Short Term - not yet submitted - check answers not started' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM,
            'status' => IrhpInterface::STATUS_NOT_YET_SUBMITTED,
            'questionAnswerData' => [
                [
                    'section' => 'checkedAnswers',
                    'slug' => 'custom-check-answers',
                    'questionShort' => 'section.name.application-check-answers',
                    'question' => 'section.name.application-check-answers',
                    'answer' => null,
                    'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                ],
            ],
            'expected' => true,
        ];
        yield 'ECMT Short Term - not yet submitted - check answers completed' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM,
            'status' => IrhpInterface::STATUS_NOT_YET_SUBMITTED,
            'questionAnswerData' => [
                [
                    'section' => 'checkedAnswers',
                    'slug' => 'custom-check-answers',
                    'questionShort' => 'section.name.application-check-answers',
                    'question' => 'section.name.application-check-answers',
                    'answer' => 1,
                    'status' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                ],
            ],
            'expected' => true,
        ];
        yield 'ECMT Short Term - under consideration - check answers not started' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM,
            'status' => IrhpInterface::STATUS_UNDER_CONSIDERATION,
            'questionAnswerData' => [
                [
                    'section' => 'checkedAnswers',
                    'slug' => 'custom-check-answers',
                    'questionShort' => 'section.name.application-check-answers',
                    'question' => 'section.name.application-check-answers',
                    'answer' => null,
                    'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                ],
            ],
            'expected' => true,
        ];
        yield 'ECMT Short Term - withdrawn - check answers not started' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM,
            'status' => IrhpInterface::STATUS_WITHDRAWN,
            'questionAnswerData' => [
                [
                    'section' => 'checkedAnswers',
                    'slug' => 'custom-check-answers',
                    'questionShort' => 'section.name.application-check-answers',
                    'question' => 'section.name.application-check-answers',
                    'answer' => null,
                    'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                ],
            ],
            'expected' => false,
        ];
        yield 'ECMT Short Term - cancelled - check answers not started' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM,
            'status' => IrhpInterface::STATUS_CANCELLED,
            'questionAnswerData' => [
                [
                    'section' => 'checkedAnswers',
                    'slug' => 'custom-check-answers',
                    'questionShort' => 'section.name.application-check-answers',
                    'question' => 'section.name.application-check-answers',
                    'answer' => null,
                    'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                ],
            ],
            'expected' => false,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanCheckAnswersForMultilateral')]
    public function testCanCheckAnswersForMultilateral(
        mixed $status,
        mixed $permitsRequired,
        mixed $expected
    ): void {
        $this->sut->setStatus(new RefData($status));

        $irhpPermitType = new IrhpPermitType();
        $irhpPermitType->setId(IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL);
        $this->sut->setIrhpPermitType($irhpPermitType);

        $licence = m::mock(Licence::class);
        $this->sut->setLicence($licence);

        $irhpPermitApp = m::mock(IrhpPermitApplication::class)->makePartial();
        $irhpPermitApp->setPermitsRequired($permitsRequired);

        $this->sut->setIrhpPermitApplications(
            new ArrayCollection([$irhpPermitApp])
        );

        $this->assertSame($expected, $this->sut->canCheckAnswers());
    }

    public static function dpCanCheckAnswersForMultilateral(): \Iterator
    {
        yield 'Not yet submitted - permits required set' => [
            'status' => IrhpInterface::STATUS_NOT_YET_SUBMITTED,
            'permitsRequired' => 10,
            'expected' => true,
        ];
        yield 'Not yet submitted - permits required not set' => [
            'status' => IrhpInterface::STATUS_NOT_YET_SUBMITTED,
            'permitsRequired' => null,
            'expected' => false,
        ];
        yield 'Under consideration - permits required set' => [
            'status' => IrhpInterface::STATUS_UNDER_CONSIDERATION,
            'permitsRequired' => 10,
            'expected' => true,
        ];
        yield 'Withdrawn - permits required set' => [
            'status' => IrhpInterface::STATUS_WITHDRAWN,
            'permitsRequired' => 10,
            'expected' => false,
        ];
        yield 'Cancelled - permits required set' => [
            'status' => IrhpInterface::STATUS_CANCELLED,
            'permitsRequired' => 10,
            'expected' => false,
        ];
    }

    public function testCanCheckAnswersForBilateral(): void
    {
        $this->sut->expects('isBilateral')
            ->withNoArgs()
            ->andReturnTrue();

        $this->assertFalse(
            $this->sut->canCheckAnswers()
        );
    }

    public function testUpdateCheckAnswersNotBilateral(): void
    {
        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpApplication->expects('isBilateral')
            ->withNoArgs()
            ->andReturnFalse();
        $irhpApplication->shouldReceive('canCheckAnswers')->withNoArgs()
            ->once()
            ->andReturn(true);

        $irhpApplication->setCheckedAnswers(false);
        $irhpApplication->updateCheckAnswers();
        $this->assertTrue($irhpApplication->getCheckedAnswers());
    }

    public function testUpdateCheckAnswersNotBilateralException(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(Entity::ERR_CANT_CHECK_ANSWERS);

        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpApplication->expects('isBilateral')
            ->withNoArgs()
            ->andReturnFalse();
        $irhpApplication->shouldReceive('canCheckAnswers')->withNoArgs()
            ->once()
            ->andReturn(false);

        $irhpApplication->updateCheckAnswers();
    }

    public function testUpdateCheckAnswers(): void
    {
        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpApplication->expects('isBilateral')
            ->withNoArgs()
            ->andReturnTrue();

        $irhpApplication->updateCheckAnswers();

        // For bilateral applications, updateCheckAnswers returns early without setting the flag
        // Just assert that the method runs without throwing an exception
        $this->assertInstanceOf(\Dvsa\Olcs\Api\Entity\Permits\IrhpApplication::class, $irhpApplication);
    }

    public function testResetCheckAnswersAndDeclarationSuccess(): void
    {
        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpApplication->expects('canBeUpdated')->withNoArgs()
            ->andReturn(true);

        $irhpApplication->setDeclaration(true);
        $irhpApplication->setCheckedAnswers(true);

        $irhpApplication->resetCheckAnswersAndDeclaration();
        $this->assertFalse($irhpApplication->getDeclaration());
        $this->assertFalse($irhpApplication->getCheckedAnswers());
    }

    public function testResetCheckAnswersAndDeclarationFail(): void
    {
        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpApplication->expects('canBeUpdated')->withNoArgs()
            ->andReturn(false);

        $irhpApplication->setDeclaration(true);
        $irhpApplication->setCheckedAnswers(true);

        $irhpApplication->resetCheckAnswersAndDeclaration();
        $this->assertTrue($irhpApplication->getDeclaration());
        $this->assertTrue($irhpApplication->getCheckedAnswers());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanMakeDeclarationForApplicationPathEnabled')]
    public function testCanMakeDeclarationForApplicationPathEnabled(
        mixed $irhpPermitTypeId,
        mixed $status,
        mixed $questionAnswerData,
        mixed $expected
    ): void {
        $irhpPermitType = new IrhpPermitType();
        $irhpPermitType->setId($irhpPermitTypeId);
        $this->sut->setIrhpPermitType($irhpPermitType);

        $this->sut->setStatus(new RefData($status));

        $this->sut->shouldReceive('getQuestionAnswerData')->withNoArgs()
            ->andReturn($questionAnswerData);

        $this->assertSame($expected, $this->sut->canMakeDeclaration());
    }

    public static function dpCanMakeDeclarationForApplicationPathEnabled(): \Iterator
    {
        yield 'ECMT Removal - not yet submitted - declaration cannot start' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL,
            'status' => IrhpInterface::STATUS_NOT_YET_SUBMITTED,
            'questionAnswerData' => [
                [
                    'section' => 'declaration',
                    'slug' => 'custom-declaration',
                    'questionShort' => 'section.name.application-declaration',
                    'question' => 'section.name.application-declaration',
                    'answer' => null,
                    'status' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                ],
            ],
            'expected' => false,
        ];
        yield 'ECMT Removal - not yet submitted - declaration not started' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL,
            'status' => IrhpInterface::STATUS_NOT_YET_SUBMITTED,
            'questionAnswerData' => [
                [
                    'section' => 'declaration',
                    'slug' => 'custom-declaration',
                    'questionShort' => 'section.name.application-declaration',
                    'question' => 'section.name.application-declaration',
                    'answer' => null,
                    'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                ],
            ],
            'expected' => true,
        ];
        yield 'ECMT Removal - not yet submitted - declaration completed' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL,
            'status' => IrhpInterface::STATUS_NOT_YET_SUBMITTED,
            'questionAnswerData' => [
                [
                    'section' => 'declaration',
                    'slug' => 'custom-declaration',
                    'questionShort' => 'section.name.application-declaration',
                    'question' => 'section.name.application-declaration',
                    'answer' => 1,
                    'status' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                ],
            ],
            'expected' => true,
        ];
        yield 'ECMT Removal - under consideration - declaration not started' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL,
            'status' => IrhpInterface::STATUS_UNDER_CONSIDERATION,
            'questionAnswerData' => [
                [
                    'section' => 'declaration',
                    'slug' => 'custom-declaration',
                    'questionShort' => 'section.name.application-declaration',
                    'question' => 'section.name.application-declaration',
                    'answer' => null,
                    'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                ],
            ],
            'expected' => true,
        ];
        yield 'ECMT Removal - withdrawn - declaration not started' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL,
            'status' => IrhpInterface::STATUS_WITHDRAWN,
            'questionAnswerData' => [
                [
                    'section' => 'declaration',
                    'slug' => 'custom-declaration',
                    'questionShort' => 'section.name.application-declaration',
                    'question' => 'section.name.application-declaration',
                    'answer' => null,
                    'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                ],
            ],
            'expected' => false,
        ];
        yield 'ECMT Removal - cancelled - declaration not started' => [
            'irhpPermitTypeId' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL,
            'status' => IrhpInterface::STATUS_CANCELLED,
            'questionAnswerData' => [
                [
                    'section' => 'declaration',
                    'slug' => 'custom-declaration',
                    'questionShort' => 'section.name.application-declaration',
                    'question' => 'section.name.application-declaration',
                    'answer' => null,
                    'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                ],
            ],
            'expected' => false,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanMakeDeclarationForMultilateral')]
    public function testCanMakeDeclarationForMultilateral(
        mixed $status,
        mixed $permitsRequired,
        mixed $checkedAnswers,
        mixed $expected
    ): void {
        $this->sut->setStatus(new RefData($status));

        $irhpPermitType = new IrhpPermitType();
        $irhpPermitType->setId(IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL);
        $this->sut->setIrhpPermitType($irhpPermitType);

        $licence = m::mock(Licence::class);
        $this->sut->setLicence($licence);

        $irhpPermitApp = m::mock(IrhpPermitApplication::class)->makePartial();
        $irhpPermitApp->setPermitsRequired($permitsRequired);

        $this->sut->setIrhpPermitApplications(
            new ArrayCollection([$irhpPermitApp])
        );
        $this->sut->setCheckedAnswers($checkedAnswers);

        $this->assertSame($expected, $this->sut->canMakeDeclaration());
    }

    public static function dpCanMakeDeclarationForMultilateral(): \Iterator
    {
        yield 'Not yet submitted - permits required set - answers checked' => [
            'status' => IrhpInterface::STATUS_NOT_YET_SUBMITTED,
            'permitsRequired' => 10,
            'checkedAnswers' => true,
            'expected' => true,
        ];
        yield 'Not yet submitted - permits required set - answers not checked' => [
            'status' => IrhpInterface::STATUS_NOT_YET_SUBMITTED,
            'permitsRequired' => 10,
            'checkedAnswers' => null,
            'expected' => false,
        ];
        yield 'Not yet submitted - permits required not set - answers not checked' => [
            'status' => IrhpInterface::STATUS_NOT_YET_SUBMITTED,
            'permitsRequired' => null,
            'checkedAnswers' => null,
            'expected' => false,
        ];
        yield 'Under consideration - permits required set - answers checked' => [
            'status' => IrhpInterface::STATUS_UNDER_CONSIDERATION,
            'permitsRequired' => 10,
            'checkedAnswers' => true,
            'expected' => true,
        ];
        yield 'Withdrawn - permits required set - answers checked' => [
            'status' => IrhpInterface::STATUS_WITHDRAWN,
            'permitsRequired' => 10,
            'checkedAnswers' => true,
            'expected' => false,
        ];
        yield 'Cancelled - permits required set - answers checked' => [
            'status' => IrhpInterface::STATUS_CANCELLED,
            'permitsRequired' => 10,
            'checkedAnswers' => true,
            'expected' => false,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanMakeDeclarationForBilateral')]
    public function testCanMakeDeclarationForBilateral(mixed $countriesAndStatuses, mixed $canBeUpdated, mixed $expected): void
    {
        $irhpPermitType = new IrhpPermitType();
        $irhpPermitType->setId(IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL);
        $this->sut->setIrhpPermitType($irhpPermitType);

        $this->sut->expects('canBeUpdated')
            ->withNoArgs()
            ->andReturn($canBeUpdated);

        $this->sut->shouldReceive('getBilateralCountriesAndStatuses')
            ->withNoArgs()
            ->andReturn($countriesAndStatuses);

        $this->assertSame(
            $expected,
            $this->sut->canMakeDeclaration()
        );
    }

    public static function dpCanMakeDeclarationForBilateral(): \Iterator
    {
        $incompleteCountries = [
            [
                Entity::COUNTRY_PROPERTY_STATUS => SectionableInterface::SECTION_COMPLETION_COMPLETED
            ],
            [
                Entity::COUNTRY_PROPERTY_STATUS => SectionableInterface::SECTION_COMPLETION_INCOMPLETE
            ],
        ];

        $completedCountries = [
            [
                Entity::COUNTRY_PROPERTY_STATUS => SectionableInterface::SECTION_COMPLETION_COMPLETED
            ],
            [
                Entity::COUNTRY_PROPERTY_STATUS => SectionableInterface::SECTION_COMPLETION_COMPLETED
            ],
        ];
        yield [$incompleteCountries, false, false];
        yield [$incompleteCountries, true, false];
        yield [$completedCountries, false, false];
        yield [$completedCountries, true, true];
    }

    public function testMakeDeclaration(): void
    {
        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpApplication->expects('canMakeDeclaration')->withNoArgs()
            ->andReturn(true);

        $irhpApplication->makeDeclaration();

        $this->assertTrue($irhpApplication->getDeclaration());
    }

    public function testMakeDeclarationFail(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(Entity::ERR_CANT_MAKE_DECLARATION);

        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpApplication->expects('canMakeDeclaration')->withNoArgs()
            ->andReturn(false);

        $irhpApplication->makeDeclaration();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dptestGetPermitsRequired')]
    /**
     * @param int[] $permitsRequiredPerApplication permits required by each IRHP permit application
     */
    public function testGetPermitsRequired(array $permitsRequiredPerApplication, mixed $expected): void
    {
        $irhpPermitApplications = array_map(
            static function (int $permitsRequired) {
                $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
                $irhpPermitApplication->expects('countPermitsRequired')
                    ->withNoArgs()
                    ->andReturn($permitsRequired);

                return $irhpPermitApplication;
            },
            $permitsRequiredPerApplication
        );

        $irhpApplication = m::mock(Entity::class)->makePartial();

        $irhpApplication->setIrhpPermitApplications(
            new ArrayCollection($irhpPermitApplications)
        );

        $this->assertSame($expected, $irhpApplication->getPermitsRequired());
    }

    public static function dpTestGetPermitsRequired(): array
    {
        return [
            'One Irhp Permit Application, 0 permits required' => [
                [0],
                0
            ],
            'One Irhp Permit Application, 10 permits required' => [
                [10],
                10
            ],
            'Two Irhp Permit Applications, 10 permits required on one and 0 on the other' => [
                [10, 0],
                10
            ],
            'Two Irhp Permit Applications, 10 permits required on both' => [
                [10, 10],
                20
            ]
        ];
    }

    public function testCanCreateOrReplaceIssueFeeTrue(): void
    {
        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpApplication->expects('isNotYetSubmitted')->withNoArgs()
            ->andReturn(true);

        $this->assertTrue($irhpApplication->canCreateOrReplaceIssueFee());
    }

    public function testCanCreateOrReplaceIssueFeeFalse(): void
    {
        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpApplication->expects('isNotYetSubmitted')->withNoArgs()
            ->andReturn(false);

        $this->assertFalse($irhpApplication->canCreateOrReplaceIssueFee());
    }

    public function testCanCreateOrReplaceApplicationFeeTrue(): void
    {
        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpApplication->expects('isNotYetSubmitted')->withNoArgs()
            ->andReturn(true);

        $this->assertTrue($irhpApplication->canCreateOrReplaceApplicationFee());
    }

    public function testCanCreateOrReplaceApplicationFeeFalse(): void
    {
        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpApplication->expects('isNotYetSubmitted')->withNoArgs()
            ->andReturn(false);

        $this->assertFalse($irhpApplication->canCreateOrReplaceApplicationFee());
    }

    public function testHaveFeesRequiredChangedExceptionWhenNothingStored(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('storeFeesRequired must be called before haveFeesRequiredChanged');

        $irhpApplication = new Entity();
        $irhpApplication->haveFeesRequiredChanged();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpHaveFeesRequiredChanged')]
    public function testHaveFeesRequiredChanged(
        mixed $irhpPermitType,
        mixed $stock1QuantityBefore,
        mixed $stock2QuantityBefore,
        mixed $stock1QuantityAfter,
        mixed $stock2QuantityAfter,
        mixed $expected
    ): void {
        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpPermitTypeMock = m::mock(IrhpPermitType::class);
        $irhpApplication->shouldReceive('getIrhpPermitType')->withNoArgs()->twice()->andReturn($irhpPermitTypeMock);
        $irhpPermitTypeMock->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn($irhpPermitType);

        $irhpPermitApplication1 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication1->expects('getIssueFeeProductReference')->withNoArgs()
            ->andReturn('BILATERAL_ISSUE_FEE_PRODUCT_REFERENCE');
        $irhpPermitApplication1->shouldReceive('countPermitsRequired')->withNoArgs()->twice()
            ->andReturn($stock1QuantityBefore);

        $irhpPermitApplication2 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication2->expects('getIssueFeeProductReference')->withNoArgs()
            ->andReturn('BILATERAL_ISSUE_FEE_PRODUCT_REFERENCE');
        $irhpPermitApplication2->shouldReceive('countPermitsRequired')->withNoArgs()->twice()
            ->andReturn($stock2QuantityBefore);

        $irhpApplication->setIrhpPermitApplications(
            new ArrayCollection([$irhpPermitApplication1, $irhpPermitApplication2])
        );

        $irhpApplication->storeFeesRequired();

        $updatedIrhpPermitApplication1 = m::mock(IrhpPermitApplication::class);
        $updatedIrhpPermitApplication1->expects('getIssueFeeProductReference')->withNoArgs()
            ->andReturn('BILATERAL_ISSUE_FEE_PRODUCT_REFERENCE');
        $updatedIrhpPermitApplication1->shouldReceive('countPermitsRequired')->withNoArgs()->twice()
            ->andReturn($stock1QuantityAfter);

        $updatedIrhpPermitApplication2 = m::mock(IrhpPermitApplication::class);
        $updatedIrhpPermitApplication2->expects('getIssueFeeProductReference')->withNoArgs()
            ->andReturn('BILATERAL_ISSUE_FEE_PRODUCT_REFERENCE');
        $updatedIrhpPermitApplication2->shouldReceive('countPermitsRequired')->withNoArgs()->twice()
            ->andReturn($stock2QuantityAfter);

        $irhpApplication->setIrhpPermitApplications(
            new ArrayCollection([$updatedIrhpPermitApplication1, $updatedIrhpPermitApplication2])
        );

        $this->assertSame($expected, $irhpApplication->haveFeesRequiredChanged());
    }

    public static function dpHaveFeesRequiredChanged(): \Iterator
    {
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL, 7, 11, 7, 11, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL, 7, 11, 9, 9, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL, 7, 11, 9, 13, true];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL, null, null, 9, 13, true];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL, 7, 11, 7, 11, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL, 7, 11, 9, 9, false];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL, 7, 11, 9, 13, true];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL, null, null, 9, 13, true];
    }

    public function testGetApplicationFeeProductRefsAndQuantities(): void
    {
        $productReference = 'PRODUCT_REFERENCE';
        $permitsRequired = 7;

        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpApplication->expects('getApplicationFeeProductReference')->withNoArgs()
            ->andReturn($productReference);
        $irhpApplication->expects('getPermitsRequired')->withNoArgs()
            ->andReturn($permitsRequired);

        $this->assertSame(
            [$productReference => $permitsRequired],
            $irhpApplication->getApplicationFeeProductRefsAndQuantities()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetApplicationFeeProductReference')]
    public function testGetApplicationFeeProductReference(mixed $irhpPermitTypeId, mixed $productReference): void
    {
        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')->withNoArgs()
            ->andReturn($irhpPermitTypeId);

        $this->assertSame(
            $productReference,
            $irhpApplication->getApplicationFeeProductReference()
        );
    }

    public static function dpGetApplicationFeeProductReference(): \Iterator
    {
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL,
            FeeType::FEE_TYPE_IRHP_APP_BILATERAL_PRODUCT_REF
        ];
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL,
            FeeType::FEE_TYPE_IRHP_APP_MULTILATERAL_PRODUCT_REF
        ];
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM,
            FeeType::FEE_TYPE_ECMT_APP_PRODUCT_REF
        ];
    }

    public function testGetApplicationFeeProductReferenceUnsupportedType(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(
            'No application fee product reference available for permit type 7'
        );

        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')
            ->withNoArgs()
            ->andReturn(7);

        $irhpApplication->getApplicationFeeProductReference();
    }

    public function testGetIssueFeeProductReferenceEcmtShortTerm(): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isEcmtShortTerm')->withNoArgs()
            ->andReturn(true);

        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpApplication->setIrhpPermitType($irhpPermitType);

        $this->assertSame(
            FeeType::FEE_TYPE_ECMT_SHORT_TERM_ISSUE_PRODUCT_REF,
            $irhpApplication->getIssueFeeProductReference()
        );
    }

    public function testGetIssueFeeProductReferenceEcmtAnnual(): void
    {
        $productReference = 'PRODUCT_REFERENCE_FOR_TIER';

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isEcmtShortTerm')
            ->withNoArgs()
            ->andReturn(false);
        $irhpPermitType->expects('isEcmtAnnual')
            ->withNoArgs()
            ->andReturn(true);

        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpApplication->setIrhpPermitType($irhpPermitType);

        $irhpApplication->expects('getProductReferenceForTier')
            ->withNoArgs()
            ->andReturn($productReference);

        $this->assertSame(
            $productReference,
            $irhpApplication->getIssueFeeProductReference()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetIssueFeeProductReferenceUnsupportedType')]
    public function testGetIssueFeeProductReferenceUnsupportedType(mixed $irhpPermitTypeId): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(
            'No issue fee product reference available for permit type ' . $irhpPermitTypeId
        );

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isEcmtShortTerm')
            ->withNoArgs()
            ->andReturn(false);
        $irhpPermitType->expects('isEcmtAnnual')
            ->withNoArgs()
            ->andReturn(false);
        $irhpPermitType->expects('getId')->withNoArgs()
            ->andReturn($irhpPermitTypeId);

        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpApplication->setIrhpPermitType($irhpPermitType);

        $irhpApplication->getIssueFeeProductReference();
    }

    public static function dpGetIssueFeeProductReferenceUnsupportedType(): \Iterator
    {
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_CERT_ROADWORTHINESS_VEHICLE];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_CERT_ROADWORTHINESS_TRAILER];
    }

    public function testGetIssueFeeProductRefsAndQuantities(): void
    {
        $irhpPermitApplication1 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication1->expects('getIssueFeeProductReference')->withNoArgs()
            ->andReturn('PRODUCT_REFERENCE_1');
        $irhpPermitApplication1->expects('countPermitsRequired')->withNoArgs()
            ->andReturn(7);

        $irhpPermitApplication2 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication2->expects('getIssueFeeProductReference')->withNoArgs()
            ->andReturn('PRODUCT_REFERENCE_2');
        $irhpPermitApplication2->expects('countPermitsRequired')->withNoArgs()
            ->andReturn(3);

        $irhpPermitApplication3 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication3->expects('getIssueFeeProductReference')->withNoArgs()
            ->andReturn('PRODUCT_REFERENCE_2');
        $irhpPermitApplication3->expects('countPermitsRequired')->withNoArgs()
            ->andReturn(0);

        $irhpPermitApplication4 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication4->expects('getIssueFeeProductReference')->withNoArgs()
            ->andReturn('PRODUCT_REFERENCE_3');
        $irhpPermitApplication4->expects('countPermitsRequired')->withNoArgs()
            ->andReturn(0);

        $irhpPermitApplication5 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication5->expects('getIssueFeeProductReference')->withNoArgs()
            ->andReturn('PRODUCT_REFERENCE_4');
        $irhpPermitApplication5->expects('countPermitsRequired')->withNoArgs()
            ->andReturn(5);

        $irhpPermitApplication6 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication6->expects('getIssueFeeProductReference')->withNoArgs()
            ->andReturn('PRODUCT_REFERENCE_4');
        $irhpPermitApplication6->expects('countPermitsRequired')->withNoArgs()
            ->andReturn(6);

        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpApplication->setIrhpPermitApplications(
            new ArrayCollection(
                [
                    $irhpPermitApplication1,
                    $irhpPermitApplication2,
                    $irhpPermitApplication3,
                    $irhpPermitApplication4,
                    $irhpPermitApplication5,
                    $irhpPermitApplication6
                ]
            )
        );

        $expected = [
            'PRODUCT_REFERENCE_1' => 7,
            'PRODUCT_REFERENCE_2' => 3,
            'PRODUCT_REFERENCE_4' => 11
        ];

        $this->assertSame(
            $expected,
            $irhpApplication->getIssueFeeProductRefsAndQuantities()
        );
    }

    public function testUpdateDateReceived(): void
    {
        $irhpApplication = m::mock(Entity::class)->makePartial();
        $dateString = '2019-01-01';
        $irhpApplication->updateDateReceived('2019-01-01');
        $this->assertEquals(new DateTime($dateString), $irhpApplication->getDateReceived());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dptestIsReadyForIssuing')]
    public function testIsReadyForIssuing(mixed $hasOutstandingFees, mixed $expectedResult): void
    {
        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('hasOutstandingFees')->withNoArgs()
            ->andReturn($hasOutstandingFees);

        $this->assertSame($expectedResult, $entity->isReadyForIssuing());
    }

    public static function dpTestIsReadyForIssuing(): \Iterator
    {
        yield [false, true];
        yield [true, false];
    }

    public function testSubmit(): void
    {
        $status = m::mock(RefData::class);

        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('canBeSubmitted')->withNoArgs()
            ->andReturn(true);
        $entity->shouldReceive('proceedToIssuing')
            ->with($status)
            ->once()
            ->andReturnNull();

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $entity->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->shouldReceive('getId')
            ->withNoArgs()
            ->once()
            ->andReturn(IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL);

        $entity->submit($status);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpSubmitShortTermAndAnnual')]
    public function testSubmitShortTermAndAnnual(mixed $irhpPermitTypeId): void
    {
        $status = m::mock(RefData::class);

        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('canBeSubmitted')->withNoArgs()
            ->andReturn(true);
        $entity->shouldReceive('proceedToUnderConsideration')
            ->with($status)
            ->once()
            ->andReturnNull();

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $entity->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->shouldReceive('getId')
            ->withNoArgs()
            ->once()
            ->andReturn($irhpPermitTypeId);

        $entity->submit($status);
    }

    public static function dpSubmitShortTermAndAnnual(): \Iterator
    {
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpSubmitCertOfRoadworthiness')]
    public function testSubmitCertOfRoadworthiness(mixed $irhpPermitTypeId): void
    {
        $status = m::mock(RefData::class);

        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('canBeSubmitted')->withNoArgs()
            ->andReturn(true);
        $entity->shouldReceive('proceedToValid')
            ->with($status)
            ->once()
            ->andReturnNull();

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $entity->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->shouldReceive('getId')
            ->withNoArgs()
            ->once()
            ->andReturn($irhpPermitTypeId);

        $entity->submit($status);
    }

    public static function dpSubmitCertOfRoadworthiness(): \Iterator
    {
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_CERT_ROADWORTHINESS_VEHICLE];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_CERT_ROADWORTHINESS_TRAILER];
    }

    public function testSubmitException(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(Entity::ERR_CANT_SUBMIT);

        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('canBeSubmitted')->withNoArgs()
            ->andReturn(false);
        $entity->shouldReceive('proceedToIssuing')
            ->never();

        $entity->submit(m::mock(RefData::class));
    }

    public function testSubmitExceptionUnknownType(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(Entity::ERR_CANT_SUBMIT);

        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('canBeSubmitted')
            ->withNoArgs()
            ->andReturn(true);
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $entity->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')
            ->withNoArgs()
            ->andReturn('unknown_type');

        $entity->submit(m::mock(RefData::class));
    }

    public function testGrant(): void
    {
        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('canBeGranted')
            ->withNoArgs()
            ->andReturnTrue();

        $status = m::mock(RefData::class);

        $entity->grant($status);
        $this->assertSame($status, $entity->getStatus());
    }

    public function testGrantException(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(Entity::ERR_CANT_GRANT);

        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('canBeGranted')
            ->withNoArgs()
            ->andReturnFalse();

        $entity->grant(m::mock(RefData::class));
    }

    public function testProceedToIssuing(): void
    {
        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('isReadyForIssuing')->withNoArgs()
            ->andReturn(true);

        $status = m::mock(RefData::class);

        $entity->proceedToIssuing($status);
        $this->assertSame($status, $entity->getStatus());
    }

    public function testProceedToIssuingException(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(Entity::ERR_CANT_ISSUE);

        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('isReadyForIssuing')->withNoArgs()
            ->andReturn(false);

        $entity->proceedToIssuing(m::mock(RefData::class));
    }

    public function testProceedToUnderConsideration(): void
    {
        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('hasOutstandingFees')
            ->withNoArgs()
            ->andReturnFalse();

        $status = m::mock(RefData::class);

        $entity->proceedToUnderConsideration($status);
        $this->assertSame($status, $entity->getStatus());
    }

    public function testProceedToUnderConsiderationException(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(Entity::ERR_CANT_SUBMIT);

        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('hasOutstandingFees')
            ->withNoArgs()
            ->andReturnTrue();

        $entity->proceedToUnderConsideration(m::mock(RefData::class));
    }

    public function testProceedToValid(): void
    {
        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('isIssueInProgress')->withNoArgs()
            ->andReturn(true);

        $status = m::mock(RefData::class);

        $entity->proceedToValid($status);
        $this->assertSame($status, $entity->getStatus());
    }

    public function testProceedToValidException(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(
            sprintf(
                'This application is not in the correct state to proceed to valid (status: %s, irhpPermitType: %d)',
                IrhpInterface::STATUS_EXPIRED,
                IrhpPermitType::IRHP_PERMIT_TYPE_ID_CERT_ROADWORTHINESS_VEHICLE
            )
        );

        $oldStatus = m::mock(RefData::class);
        $oldStatus->expects('getId')->withNoArgs()
            ->andReturn(IrhpInterface::STATUS_EXPIRED);

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('getId')->withNoArgs()
            ->andReturn(IrhpPermitType::IRHP_PERMIT_TYPE_ID_CERT_ROADWORTHINESS_VEHICLE);

        $entity = m::mock(Entity::class)->makePartial();
        $entity->setStatus($oldStatus);
        $entity->setIrhpPermitType($irhpPermitType);
        $entity->expects('isIssueInProgress')->withNoArgs()
            ->andReturn(false)
            ->shouldReceive('isCertificateOfRoadworthiness')->withNoArgs()->once()
            ->andReturn(false);

        $entity->proceedToValid(m::mock(RefData::class));
    }

    public function testGetQuestionAnswerBilateral(): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isBilateral')->withNoArgs()->andReturn(true);

        $this->sut->setIrhpPermitType($irhpPermitType);

        $countryIT = m::mock(Country::class);
        $countryIT->expects('getId')
            ->withNoArgs()
            ->andReturn('IT');
        $countryIT->expects('getCountryDesc')
            ->withNoArgs()
            ->andReturn('Italy');

        $countryFR = m::mock(Country::class);
        $countryFR->expects('getId')
            ->withNoArgs()
            ->andReturn('FR');
        $countryFR->expects('getCountryDesc')
            ->withNoArgs()
            ->andReturn('France');

        $countryDE = m::mock(Country::class);
        $countryDE->expects('getId')
            ->withNoArgs()
            ->andReturn('DE');
        $countryDE->expects('getCountryDesc')
            ->withNoArgs()
            ->andReturn('Germany');

        $this->sut->setCountrys(
            new ArrayCollection([$countryIT, $countryFR, $countryDE])
        );

        $irhpPermitApplicationIT = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplicationIT->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $country = m::mock();
        $irhpPermitStock->expects('getCountry')->withNoArgs()->andReturn($country);
        $country->expects('getId')
            ->withNoArgs()
            ->andReturn('IT');
        $irhpPermitApplicationIT->expects('getCheckedAnswers')
            ->withNoArgs()
            ->andReturnTrue();
        $irhpPermitApplicationIT->expects('getId')
            ->withNoArgs()
            ->andReturnNull();

        $irhpPermitApplicationDE = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindowMock = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplicationDE->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock);
        $irhpPermitStockMock = m::mock();
        $irhpPermitWindowMock->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStockMock);
        $countryMock = m::mock();
        $irhpPermitStockMock->expects('getCountry')->withNoArgs()->andReturn($countryMock);
        $countryMock->expects('getId')
            ->withNoArgs()
            ->andReturn('DE');
        $irhpPermitApplicationDE->expects('getCheckedAnswers')
            ->withNoArgs()
            ->andReturnFalse();

        $irhpPermitApplicationDE->expects('getId')
            ->withNoArgs()
            ->andReturn(3322);

        $this->sut->setIrhpPermitApplications(
            new ArrayCollection([$irhpPermitApplicationIT, $irhpPermitApplicationDE])
        );

        $expectedCountriesAndStatuses = [
            [
                'countryCode' => 'FR',
                'countryName' => 'France',
                'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                'irhpPermitApplication' => null
            ],
            [
                'countryCode' => 'DE',
                'countryName' => 'Germany',
                'status' => SectionableInterface::SECTION_COMPLETION_INCOMPLETE,
                'irhpPermitApplication' => 3322
            ],
            [
                'countryCode' => 'IT',
                'countryName' => 'Italy',
                'status' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                'irhpPermitApplication' => null
            ],
        ];

        $expectedSectionCompletion = [
            'countries' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
            'declaration' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
            'submitAndPay' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
            'totalSections' => 3,
            'totalCompleted' => 2,
            'allCompleted' => false,
        ];

        $this->sut->expects('getSectionCompletion')
            ->withNoArgs()
            ->andReturn($expectedSectionCompletion);

        $expected = [
            'countries' => $expectedCountriesAndStatuses,
            'reviewAndSubmit' => $expectedSectionCompletion,
        ];

        $this->assertSame($expected, $this->sut->getQuestionAnswerData());
    }

    public function testGetQuestionAnswerMultilateral(): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isBilateral')->withNoArgs()->andReturn(false);
        $irhpPermitType->expects('isMultilateral')->withNoArgs()->andReturn(true);

        $licence = m::mock(Licence::class);
        $entity = $this->createNewEntity(null, null, $irhpPermitType, $licence);

        $this->assertSame([], $entity->getQuestionAnswerData());
    }

    public function testGetQuestionAnswerDataWithoutActiveApplicationPath(): void
    {
        $expected = [
            'custom-check-answers' => [
                'section' => 'checkedAnswers',
                'slug' => 'custom-check-answers',
                'questionShort' => 'section.name.application-check-answers',
                'question' => 'section.name.application-check-answers',
                'answer' => null,
                'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
            ],
            'custom-declaration' => [
                'section' => 'declaration',
                'slug' => 'custom-declaration',
                'questionShort' => 'section.name.application-declaration',
                'question' => 'section.name.application-declaration',
                'answer' => null,
                'status' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
            ],
        ];

        $createdOn = new DateTime();

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication->shouldReceive('getActiveApplicationPath')
            ->withNoArgs()
            ->once()
            ->andReturnNull();

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->shouldReceive('isBilateral')->once()->withNoArgs()->andReturn(false);
        $irhpPermitType->shouldReceive('isMultilateral')->once()->withNoArgs()->andReturn(false);

        $entity = $this->createNewEntity(null, null, $irhpPermitType);
        $entity->addIrhpPermitApplications($irhpPermitApplication);
        $entity->setCreatedOn($createdOn);

        $this->assertEquals($expected, $entity->getQuestionAnswerData());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetQuestionAnswerDataWithActiveApplicationPath')]
    /**
     * @param int[] $answeredQuestionTextIds ids (1 or 2) of the question texts that have an answer
     */
    public function testGetQuestionAnswerDataWithActiveApplicationPath(
        array $answeredQuestionTextIds,
        int $checkedAnswers,
        int $declaration,
        array $expected
    ): void {
        $createdOn = new DateTime();

        $applicationSteps = [];
        $answers = [];
        foreach ([1 => 'q1', 2 => 'q2'] as $questionTextId => $prefix) {
            [$step, $answer] = $this->createApplicationStepAndAnswer($questionTextId, $prefix, $createdOn);
            $applicationSteps[] = $step;
            if (in_array($questionTextId, $answeredQuestionTextIds, true)) {
                $answers[$questionTextId] = $answer;
            }
        }

        $applicationPath = m::mock(ApplicationPath::class);
        $applicationPath->shouldReceive('getApplicationSteps')->once()->withNoArgs()
            ->andReturn(new ArrayCollection($applicationSteps));

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication->shouldReceive('getActiveApplicationPath')
            ->withNoArgs()
            ->once()
            ->andReturn($applicationPath);

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->shouldReceive('isBilateral')->once()->withNoArgs()->andReturn(false);
        $irhpPermitType->shouldReceive('isMultilateral')->once()->withNoArgs()->andReturn(false);

        $entity = $this->createNewEntity(null, null, $irhpPermitType);
        $entity->addIrhpPermitApplications($irhpPermitApplication);
        $entity->setAnswers(new ArrayCollection($answers));
        $entity->setCreatedOn($createdOn);
        $entity->setCheckedAnswers($checkedAnswers);
        $entity->setDeclaration($declaration);

        $this->assertEquals($expected, $entity->getQuestionAnswerData());
    }

    /**
     * @return array{ApplicationStep, Answer} an application step for a question and an answer to it
     */
    private function createApplicationStepAndAnswer(int $questionTextId, string $prefix, DateTime $createdOn): array
    {
        $questionText = m::mock(QuestionText::class);
        $questionText->shouldReceive('getId')->withNoArgs()->andReturn($questionTextId);
        $questionText->expects('getQuestionShortKey')->withNoArgs()->andReturn($prefix . '-short-key');
        $questionText->expects('getTranslationKeyFromQuestionKey')->withNoArgs()->andReturn($prefix . '-key');
        $questionMock = m::mock(Question::class);
        $questionText->expects('getQuestion')->withNoArgs()->andReturn($questionMock);
        $questionType = m::mock();
        $questionMock->expects('getQuestionType')->withNoArgs()->andReturn($questionType);
        $questionType->expects('getId')->withNoArgs()->andReturn($prefix . '-type');

        $question = m::mock(Question::class)->makePartial();
        $question->shouldReceive('getActiveQuestionText')->with($createdOn)->andReturn($questionText);
        $question->expects('getSlug')->withNoArgs()->andReturn($prefix . '-slug');
        $question->shouldReceive('isCustom')->withNoArgs()->andReturn(false);

        $step = m::mock(ApplicationStep::class);
        $step->shouldReceive('getQuestion')->withNoArgs()->andReturn($question);

        $answer = m::mock(Answer::class);
        $answer->shouldReceive('getQuestionText')->withNoArgs()->andReturn($questionText);
        $answer->shouldReceive('getValue')->withNoArgs()->andReturn($prefix . '-answer');

        return [$step, $answer];
    }

    public static function dpGetQuestionAnswerDataWithActiveApplicationPath(): array
    {
        return [
           'q1 not answered' => [
                'answeredQuestionTextIds' => [],
                'checkedAnswers' => 0,
                'declaration' => 0,
                'expected' => [
                    'q1-slug' => [
                        'section' => 'q1-slug',
                        'slug' => 'q1-slug',
                        'questionShort' => 'q1-short-key',
                        'question' => 'q1-key',
                        'questionType' => 'q1-type',
                        'answer' => null,
                        'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                    ],
                    'q2-slug' => [
                        'section' => 'q2-slug',
                        'slug' => 'q2-slug',
                        'questionShort' => 'q2-short-key',
                        'question' => 'q2-key',
                        'questionType' => 'q2-type',
                        'answer' => null,
                        'status' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                    ],
                    'custom-check-answers' => [
                        'section' => 'checkedAnswers',
                        'slug' => 'custom-check-answers',
                        'questionShort' => 'section.name.application-check-answers',
                        'question' => 'section.name.application-check-answers',
                        'answer' => 0,
                        'status' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                    ],
                    'custom-declaration' => [
                        'section' => 'declaration',
                        'slug' => 'custom-declaration',
                        'questionShort' => 'section.name.application-declaration',
                        'question' => 'section.name.application-declaration',
                        'answer' => null,
                        'status' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                    ],
                ],
            ],
            'q1 answered' => [
                'answeredQuestionTextIds' => [1],
                'checkedAnswers' => 0,
                'declaration' => 0,
                'expected' => [
                    'q1-slug' => [
                        'section' => 'q1-slug',
                        'slug' => 'q1-slug',
                        'questionShort' => 'q1-short-key',
                        'question' => 'q1-key',
                        'questionType' => 'q1-type',
                        'answer' => 'q1-answer',
                        'status' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                    ],
                    'q2-slug' => [
                        'section' => 'q2-slug',
                        'slug' => 'q2-slug',
                        'questionShort' => 'q2-short-key',
                        'question' => 'q2-key',
                        'questionType' => 'q2-type',
                        'answer' => null,
                        'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                    ],
                    'custom-check-answers' => [
                        'section' => 'checkedAnswers',
                        'slug' => 'custom-check-answers',
                        'questionShort' => 'section.name.application-check-answers',
                        'question' => 'section.name.application-check-answers',
                        'answer' => 0,
                        'status' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                    ],
                    'custom-declaration' => [
                        'section' => 'declaration',
                        'slug' => 'custom-declaration',
                        'questionShort' => 'section.name.application-declaration',
                        'question' => 'section.name.application-declaration',
                        'answer' => null,
                        'status' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                    ],
                ],
            ],
            'q2 answered' => [
                'answeredQuestionTextIds' => [1, 2],
                'checkedAnswers' => 0,
                'declaration' => 0,
                'expected' => [
                    'q1-slug' => [
                        'section' => 'q1-slug',
                        'slug' => 'q1-slug',
                        'questionShort' => 'q1-short-key',
                        'question' => 'q1-key',
                        'questionType' => 'q1-type',
                        'answer' => 'q1-answer',
                        'status' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                    ],
                    'q2-slug' => [
                        'section' => 'q2-slug',
                        'slug' => 'q2-slug',
                        'questionShort' => 'q2-short-key',
                        'question' => 'q2-key',
                        'questionType' => 'q2-type',
                        'answer' => 'q2-answer',
                        'status' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                    ],
                    'custom-check-answers' => [
                        'section' => 'checkedAnswers',
                        'slug' => 'custom-check-answers',
                        'questionShort' => 'section.name.application-check-answers',
                        'question' => 'section.name.application-check-answers',
                        'answer' => 0,
                        'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                    ],
                    'custom-declaration' => [
                        'section' => 'declaration',
                        'slug' => 'custom-declaration',
                        'questionShort' => 'section.name.application-declaration',
                        'question' => 'section.name.application-declaration',
                        'answer' => null,
                        'status' => SectionableInterface::SECTION_COMPLETION_CANNOT_START,
                    ],
                ],
            ],
            'answers checked' => [
                'answeredQuestionTextIds' => [1, 2],
                'checkedAnswers' => 1,
                'declaration' => 0,
                'expected' => [
                    'q1-slug' => [
                        'section' => 'q1-slug',
                        'slug' => 'q1-slug',
                        'questionShort' => 'q1-short-key',
                        'question' => 'q1-key',
                        'questionType' => 'q1-type',
                        'answer' => 'q1-answer',
                        'status' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                    ],
                    'q2-slug' => [
                        'section' => 'q2-slug',
                        'slug' => 'q2-slug',
                        'questionShort' => 'q2-short-key',
                        'question' => 'q2-key',
                        'questionType' => 'q2-type',
                        'answer' => 'q2-answer',
                        'status' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                    ],
                    'custom-check-answers' => [
                        'section' => 'checkedAnswers',
                        'slug' => 'custom-check-answers',
                        'questionShort' => 'section.name.application-check-answers',
                        'question' => 'section.name.application-check-answers',
                        'answer' => 1,
                        'status' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                    ],
                    'custom-declaration' => [
                        'section' => 'declaration',
                        'slug' => 'custom-declaration',
                        'questionShort' => 'section.name.application-declaration',
                        'question' => 'section.name.application-declaration',
                        'answer' => null,
                        'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                    ],
                ],
            ],
            'declaration set' => [
                'answeredQuestionTextIds' => [1, 2],
                'checkedAnswers' => 1,
                'declaration' => 1,
                'expected' => [
                    'q1-slug' => [
                        'section' => 'q1-slug',
                        'slug' => 'q1-slug',
                        'questionShort' => 'q1-short-key',
                        'question' => 'q1-key',
                        'questionType' => 'q1-type',
                        'answer' => 'q1-answer',
                        'status' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                    ],
                    'q2-slug' => [
                        'section' => 'q2-slug',
                        'slug' => 'q2-slug',
                        'questionShort' => 'q2-short-key',
                        'question' => 'q2-key',
                        'questionType' => 'q2-type',
                        'answer' => 'q2-answer',
                        'status' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                    ],
                    'custom-check-answers' => [
                        'section' => 'checkedAnswers',
                        'slug' => 'custom-check-answers',
                        'questionShort' => 'section.name.application-check-answers',
                        'question' => 'section.name.application-check-answers',
                        'answer' => 1,
                        'status' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                    ],
                    'custom-declaration' => [
                        'section' => 'declaration',
                        'slug' => 'custom-declaration',
                        'questionShort' => 'section.name.application-declaration',
                        'question' => 'section.name.application-declaration',
                        'answer' => 1,
                        'status' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                    ],
                ],
            ],
        ];
    }

    public function testGetAnswerForCustomEcmtRemovalNoOfPermits(): void
    {
        $permitsRequired = 47;

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication->expects('countPermitsRequired')->withNoArgs()
            ->andReturn($permitsRequired);

        $question = m::mock(Question::class);
        $question->shouldReceive('isCustom')->withNoArgs()->once()->andReturn(true);
        $question->expects('getFormControlType')
            ->withNoArgs()->andReturn(Question::FORM_CONTROL_ECMT_REMOVAL_NO_OF_PERMITS);

        $step = m::mock(ApplicationStep::class);
        $step->shouldReceive('getQuestion')->withNoArgs()->once()->andReturn($question);

        $entity = $this->createNewEntity();
        $entity->addIrhpPermitApplications($irhpPermitApplication);

        $this->assertSame($permitsRequired, $entity->getAnswer($step));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetAnswerForCustomEcmtNoOfPermits')]
    public function testGetAnswerForCustomEcmtNoOfPermits(
        mixed $formControlType,
        mixed $requiredEuro5,
        mixed $requiredEuro6,
        mixed $expectedAnswer
    ): void {
        $question = m::mock(Question::class);
        $question->shouldReceive('isCustom')->withNoArgs()->once()->andReturn(true);
        $question->expects('getFormControlType')->withNoArgs()->andReturn($formControlType);

        $step = m::mock(ApplicationStep::class);
        $step->shouldReceive('getQuestion')->withNoArgs()->once()->andReturn($question);

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication->expects('getRequiredEuro5')->withNoArgs()
            ->andReturn($requiredEuro5);
        $irhpPermitApplication->expects('getRequiredEuro6')->withNoArgs()
            ->andReturn($requiredEuro6);

        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('getFirstIrhpPermitApplication')->withNoArgs()
            ->andReturn($irhpPermitApplication);

        $this->assertSame(
            $expectedAnswer,
            $entity->getAnswer($step)
        );
    }

    public static function dpGetAnswerForCustomEcmtNoOfPermits(): \Iterator
    {
        yield [
            'formControlType' => Question::FORM_CONTROL_ECMT_NO_OF_PERMITS_EITHER,
            'requiredEuro5' => 5,
            'requiredEuro6' => 7,
            'expectedAnswer' => Entity::NON_SCALAR_ANSWER_PRESENT,
        ];
        yield [
            'formControlType' => Question::FORM_CONTROL_ECMT_NO_OF_PERMITS_EITHER,
            'requiredEuro5' => 5,
            'requiredEuro6' => 0,
            'expectedAnswer' => Entity::NON_SCALAR_ANSWER_PRESENT,
        ];
        yield [
            'formControlType' => Question::FORM_CONTROL_ECMT_NO_OF_PERMITS_EITHER,
            'requiredEuro5' => null,
            'requiredEuro6' => 5,
            'expectedAnswer' => null,
        ];
        yield [
            'formControlType' => Question::FORM_CONTROL_ECMT_NO_OF_PERMITS_BOTH,
            'requiredEuro5' => 5,
            'requiredEuro6' => 7,
            'expectedAnswer' => Entity::NON_SCALAR_ANSWER_PRESENT,
        ];
        yield [
            'formControlType' => Question::FORM_CONTROL_ECMT_NO_OF_PERMITS_BOTH,
            'requiredEuro5' => 5,
            'requiredEuro6' => 0,
            'expectedAnswer' => Entity::NON_SCALAR_ANSWER_PRESENT,
        ];
        yield [
            'formControlType' => Question::FORM_CONTROL_ECMT_NO_OF_PERMITS_BOTH,
            'requiredEuro5' => null,
            'requiredEuro6' => 5,
            'expectedAnswer' => null,
        ];
    }

    public function testGetAnswerForCustomEcmtInternationalJourneys(): void
    {
        $question = m::mock(Question::class);
        $question->shouldReceive('isCustom')->withNoArgs()->once()->andReturn(true);
        $question->expects('getFormControlType')->withNoArgs()->andReturn(
            Question::FORM_CONTROL_ECMT_INTERNATIONAL_JOURNEYS
        );

        $step = m::mock(ApplicationStep::class);
        $step->shouldReceive('getQuestion')->withNoArgs()->once()->andReturn($question);

        $internationalJourneysKey = 'int_journeys_ref_data_key';

        $refData = m::mock(RefData::class);
        $refData->expects('getId')
            ->withNoArgs()
            ->andReturn($internationalJourneysKey);

        $entity = $this->createNewEntity();
        $entity->setInternationalJourneys($refData);

        $this->assertSame(
            $internationalJourneysKey,
            $entity->getAnswer($step)
        );
    }

    public function testGetAnswerForCustomEcmtInternationalJourneysNull(): void
    {
        $question = m::mock(Question::class);
        $question->shouldReceive('isCustom')->withNoArgs()->once()->andReturn(true);
        $question->expects('getFormControlType')->withNoArgs()->andReturn(
            Question::FORM_CONTROL_ECMT_INTERNATIONAL_JOURNEYS
        );

        $step = m::mock(ApplicationStep::class);
        $step->shouldReceive('getQuestion')->withNoArgs()->once()->andReturn($question);

        $entity = $this->createNewEntity();
        $entity->setInternationalJourneys(null);

        $this->assertNull(
            $entity->getAnswer($step)
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGetAnswerForCustomEcmtSectors')]
    public function testGetAnswerForCustomEcmtSectors(\Closure $createSectorsEntity, mixed $expectedAnswer): void
    {
        $question = m::mock(Question::class);
        $question->shouldReceive('isCustom')->withNoArgs()->once()->andReturn(true);
        $question->expects('getFormControlType')->withNoArgs()->andReturn(
            Question::FORM_CONTROL_ECMT_SECTORS
        );

        $step = m::mock(ApplicationStep::class);
        $step->shouldReceive('getQuestion')->withNoArgs()->once()->andReturn($question);

        $entity = $this->createNewEntity();
        $entity->setSectors($createSectorsEntity());

        $this->assertSame(
            $expectedAnswer,
            $entity->getAnswer($step)
        );
    }

    public static function dpTestGetAnswerForCustomEcmtSectors(): array
    {
        $sectorId = 7;

        $createSectors = static function () use ($sectorId) {
            $sectors = m::mock(Sectors::class);
            $sectors->expects('getId')->withNoArgs()
                ->andReturn($sectorId);

            return $sectors;
        };

        return [
            [$createSectors, $sectorId],
            [static fn () => null, null],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGetAnswerForCustomEcmtAnnual2018NoOfPermits')]
    public function testGetAnswerForCustomEcmtAnnual2018NoOfPermits(
        mixed $isSnapshot,
        mixed $requiredEuro5,
        mixed $requiredEuro6,
        mixed $expectedAnswer
    ): void {
        $question = m::mock(Question::class);
        $question->shouldReceive('isCustom')->withNoArgs()->once()->andReturn(true);
        $question->expects('getFormControlType')->withNoArgs()->andReturn(
            Question::FORM_CONTROL_ECMT_ANNUAL_2018_NO_OF_PERMITS
        );

        $step = m::mock(ApplicationStep::class);
        $step->shouldReceive('getQuestion')->withNoArgs()->once()->andReturn($question);

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication->expects('getRequiredEuro5')->withNoArgs()
            ->andReturn($requiredEuro5);
        $irhpPermitApplication->shouldReceive('getRequiredEuro6')->withNoArgs()
            ->andReturn($requiredEuro6);

        $entity = $this->createNewEntity();
        $entity->setIrhpPermitApplications(
            new ArrayCollection([$irhpPermitApplication])
        );

        $this->assertSame(
            $expectedAnswer,
            $entity->getAnswer($step)
        );
    }

    public static function dpTestGetAnswerForCustomEcmtAnnual2018NoOfPermits(): \Iterator
    {
        yield [true, null, null, null];
        yield [true, 4, null, 4];
        yield [true, null, 6, 6];
        yield [false, null, null, null];
        yield [false, 4, null, 4];
        yield [false, null, 6, 6];
    }

    public function testGetAnswerForQuestionWithoutActiveQuestionText(): void
    {
        $createdOn = new DateTime();

        $question = m::mock(Question::class)->makePartial();
        $question->shouldReceive('isCustom')->withNoArgs()->once()->andReturn(false);
        $question->shouldReceive('getActiveQuestionText')->with($createdOn)->once()->andReturn(null);

        $step = m::mock(ApplicationStep::class);
        $step->shouldReceive('getQuestion')->withNoArgs()->once()->andReturn($question);

        $entity = $this->createNewEntity();
        $entity->setCreatedOn($createdOn);

        $this->assertNull($entity->getAnswer($step));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetAnswerForQuestion')]
    public function testGetAnswerForQuestionWithoutAnswer(mixed $isCustom, mixed $formControlType): void
    {
        $createdOn = new DateTime();

        $questionTextId = 1;
        $questionText = m::mock(QuestionText::class);
        $questionText->shouldReceive('getId')->withNoArgs()->once()->andReturn($questionTextId);

        $question = m::mock(Question::class)->makePartial();
        $question->shouldReceive('isCustom')->withNoArgs()->once()->andReturn($isCustom);
        $question->shouldReceive('getFormControlType')->withNoArgs()->andReturn($formControlType);
        $question->shouldReceive('getActiveQuestionText')->with($createdOn)->once()->andReturn($questionText);

        $step = m::mock(ApplicationStep::class);
        $step->shouldReceive('getQuestion')->withNoArgs()->once()->andReturn($question);

        $entity = $this->createNewEntity();
        $entity->setCreatedOn($createdOn);

        $this->assertNull($entity->getAnswer($step));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetAnswerForQuestion')]
    public function testGetAnswerForQuestionWithAnswer(mixed $isCustom, mixed $formControlType): void
    {
        $createdOn = new DateTime();
        $answer = 'answer';

        $questionTextId = 1;
        $questionText = m::mock(QuestionText::class);
        $questionText->shouldReceive('getId')->withNoArgs()->twice()->andReturn($questionTextId);

        $question = m::mock(Question::class)->makePartial();
        $question->shouldReceive('isCustom')->withNoArgs()->once()->andReturn($isCustom);
        $question->shouldReceive('getFormControlType')->withNoArgs()->andReturn($formControlType);
        $question->shouldReceive('getActiveQuestionText')->with($createdOn)->once()->andReturn($questionText);

        $step = m::mock(ApplicationStep::class);
        $step->shouldReceive('getQuestion')->withNoArgs()->once()->andReturn($question);

        $answer = m::mock(Answer::class);
        $answer->shouldReceive('getValue')->withNoArgs()->once()->andReturn($answer);
        $answer->expects('getQuestionText')->withNoArgs()->andReturn($questionText);

        $entity = $this->createNewEntity();
        $entity->setCreatedOn($createdOn);
        $entity->setAnswers(new ArrayCollection([$questionTextId => $answer]));

        $this->assertSame($answer, $entity->getAnswer($step));
    }

    public static function dpGetAnswerForQuestion(): \Iterator
    {
        yield [false, null];
        yield [true, Question::FORM_CONTROL_ECMT_REMOVAL_PERMIT_START_DATE];
        yield [true, Question::FORM_CONTROL_ECMT_ANNUAL_TRIPS_ABROAD];
        yield [true, Question::FORM_CONTROL_ECMT_SHORT_TERM_EARLIEST_PERMIT_DATE];
        yield [true, Question::FORM_CONTROL_ECMT_RESTRICTED_COUNTRIES];
        yield [true, Question::FORM_CONTROL_CERT_ROADWORTHINESS_MOT_EXPIRY_DATE];
        yield [true, Question::FORM_CONTROL_COMMON_CERTIFICATES];
    }

    public function testGetAnswerUnknownCustomType(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(
            'Unable to retrieve answer status for form control type unknown_form_control_type'
        );

        $applicationPathLockedOn = m::mock(DateTime::class);
        $this->sut->expects('getApplicationPathLockedOn')
            ->withNoArgs()
            ->andReturn($applicationPathLockedOn);

        $question = m::mock(Question::class);
        $question->expects('isCustom')
            ->withNoArgs()
            ->andReturnTrue();
        $question->expects('getFormControlType')
            ->withNoArgs()
            ->andReturn('unknown_form_control_type');

        $applicationStep = m::mock(ApplicationStep::class);
        $applicationStep->expects('getQuestion')
            ->withNoArgs()
            ->andReturn($question);

        $this->sut->getAnswer($applicationStep);
    }

    public function testGetOutstandingApplicationFees(): void
    {
        $fee1 = $this->createMockFee(FeeType::FEE_TYPE_IRHP_APP, true);
        $fee2 = $this->createMockFee(FeeType::FEE_TYPE_IRHP_APP, false);
        $fee3 = $this->createMockFee(FeeType::FEE_TYPE_IRHP_ISSUE, false);
        $fee4 = $this->createMockFee(FeeType::FEE_TYPE_IRHP_APP, true);
        $fee5 = $this->createMockFee(FeeType::FEE_TYPE_IRHP_ISSUE, true);

        $this->sut->setFees(
            new ArrayCollection([$fee1, $fee2, $fee3, $fee4, $fee5])
        );

        $outstandingApplicationFees = $this->sut->getOutstandingApplicationFees();
        $this->assertCount(2, $outstandingApplicationFees);
        $this->assertSame($fee1, $outstandingApplicationFees[0]);
        $this->assertSame($fee4, $outstandingApplicationFees[1]);
    }

    public function testGetOutstandingIssueFees(): void
    {
        $fee1 = $this->createMockFee(FeeType::FEE_TYPE_IRHP_ISSUE, true);
        $fee2 = $this->createMockFee(FeeType::FEE_TYPE_IRHP_ISSUE, false);
        $fee3 = $this->createMockFee(FeeType::FEE_TYPE_IRHP_APP, false);
        $fee4 = $this->createMockFee(FeeType::FEE_TYPE_IRHP_ISSUE, true);
        $fee5 = $this->createMockFee(FeeType::FEE_TYPE_IRHP_APP, true);

        $this->sut->setFees(
            new ArrayCollection([$fee1, $fee2, $fee3, $fee4, $fee5])
        );

        $outstandingIssueFees = $this->sut->getOutstandingIssueFees();
        $this->assertCount(2, $outstandingIssueFees);
        $this->assertSame($fee1, $outstandingIssueFees[0]);
        $this->assertSame($fee4, $outstandingIssueFees[1]);
    }

    public function testGetOutstandingIrfoPermitFees(): void
    {
        $fee1 = $this->createMockFee(FeeType::FEE_TYPE_IRHP_ISSUE, true);
        $fee2 = $this->createMockFee(FeeType::FEE_TYPE_IRFOGVPERMIT, false);
        $fee3 = $this->createMockFee(FeeType::FEE_TYPE_IRHP_APP, false);
        $fee4 = $this->createMockFee(FeeType::FEE_TYPE_IRFOGVPERMIT, true);
        $fee5 = $this->createMockFee(FeeType::FEE_TYPE_IRHP_APP, true);
        $fee6 = $this->createMockFee(FeeType::FEE_TYPE_IRFOGVPERMIT, true);

        $this->sut->setFees(
            new ArrayCollection([$fee1, $fee2, $fee3, $fee4, $fee5, $fee6])
        );

        $outstandingIrfoPermitFees = $this->sut->getOutstandingIrfoPermitFees();
        $this->assertCount(2, $outstandingIrfoPermitFees);
        $this->assertSame($fee4, $outstandingIrfoPermitFees[0]);
        $this->assertSame($fee6, $outstandingIrfoPermitFees[1]);
    }

    public function testGetContextValue(): void
    {
        $irhpApplicationId = 87;

        $irhpApplication = m::mock(Entity::class)->makePartial();
        $irhpApplication->setId($irhpApplicationId);

        $this->assertSame($irhpApplicationId, $irhpApplication->getContextValue());
    }

    private function createMockFee(mixed $feeTypeId, mixed $isOutstanding): mixed
    {
        $fee = m::mock(Fee::class);
        $feeType = m::mock(FeeType::class);
        $fee->shouldReceive('getFeeType')->withNoArgs()->zeroOrMoreTimes()->andReturn($feeType);
        $feeTypeMock = m::mock();
        $feeType->shouldReceive('getFeeType')->withNoArgs()->zeroOrMoreTimes()->andReturn($feeTypeMock);
        $feeTypeMock->shouldReceive('getId')->withNoArgs()
            ->andReturn($feeTypeId);
        $fee->expects('isOutstanding')->withNoArgs()
            ->andReturn($isOutstanding);

        return $fee;
    }

    private function createNewEntity(
        mixed $source = null,
        mixed $status = null,
        mixed $irhpPermitType = null,
        mixed $licence = null,
        mixed $dateReceived = null
    ): Entity {
        if (!isset($source)) {
            $source = m::mock(RefData::class);
        }

        if (!isset($status)) {
            $status = m::mock(RefData::class);
        }

        if (!isset($irhpPermitType)) {
            $irhpPermitType = m::mock(IrhpPermitType::class);
        }

        if (!isset($licence)) {
            $licence = m::mock(Licence::class);
        }

        return Entity::createNew($source, $status, $irhpPermitType, $licence, $dateReceived);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGetFeePerPermitBilateralMultilateral')]
    public function testGetFeePerPermitBilateralMultilateral(mixed $irhpPermitTypeId): void
    {
        $applicationFeeType = m::mock(FeeType::class);
        $applicationFeeType->expects('getFixedValue')->withNoArgs()
            ->andReturn(43.20);

        $issueFeeType = m::mock(FeeType::class);
        $issueFeeType->expects('getFixedValue')->withNoArgs()
            ->andReturn(12.15);

        $entity = m::mock(Entity::class)->makePartial();
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $entity->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')->withNoArgs()
            ->andReturn($irhpPermitTypeId);

        $this->assertEqualsWithDelta(55.35, $entity->getFeePerPermit($applicationFeeType, $issueFeeType), PHP_FLOAT_EPSILON);
    }

    public static function dpTestGetFeePerPermitBilateralMultilateral(): \Iterator
    {
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL];
    }

    public function testGetFeePerPermitEcmtRemoval(): void
    {
        $issueFee = 14.20;

        $issueFeeType = m::mock(FeeType::class);
        $issueFeeType->expects('getFixedValue')->withNoArgs()
            ->andReturn($issueFee);

        $entity = m::mock(Entity::class)->makePartial();
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $entity->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')->withNoArgs()
            ->andReturn(IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL);

        $this->assertSame(
            $issueFee,
            $entity->getFeePerPermit(null, $issueFeeType)
        );
    }

    public function testGetFeePerPermitUnsupported(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(
            'Cannot get fee per permit for irhp permit type ' . IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT
        );

        $applicationFeeType = m::mock(FeeType::class);
        $issueFeeType = m::mock(FeeType::class);

        $entity = m::mock(Entity::class)->makePartial();
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $entity->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')->withNoArgs()
            ->andReturn(IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT);

        $entity->getFeePerPermit($applicationFeeType, $issueFeeType);
    }

    public function testGetFirstIrhpPermitApplication(): void
    {
        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);

        $entity = $this->createNewEntity();
        $entity->addIrhpPermitApplications($irhpPermitApplication);

        $this->assertSame(
            $irhpPermitApplication,
            $entity->getFirstIrhpPermitApplication()
        );
    }

    public function testGetFirstIrhpPermitApplicationExceptionOnNone(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(
            'IrhpApplication has zero linked IrhpPermitApplication instances'
        );

        $entity = $this->createNewEntity();
        $entity->getFirstIrhpPermitApplication();
    }

    public function testGetFirstIrhpPermitApplicationExceptionOnMoreThanOne(): void
    {
        $irhpPermitApplication1 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication2 = m::mock(IrhpPermitApplication::class);

        $entity = $this->createNewEntity();
        $entity->addIrhpPermitApplications($irhpPermitApplication1);
        $entity->addIrhpPermitApplications($irhpPermitApplication2);

        $this->assertSame(
            $irhpPermitApplication1,
            $entity->getFirstIrhpPermitApplication()
        );
    }

    public function testExpire(): void
    {
        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('canBeExpired')->withNoArgs()
            ->andReturn(true);

        $this->assertNull($entity->getExpiryDate());
        $status = m::mock(RefData::class);

        $entity->expire($status);
        $this->assertSame($status, $entity->getStatus());
        $this->assertInstanceOf(DateTime::class, $entity->getExpiryDate());
    }

    public function testExpireException(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('This application cannot be expired.');

        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('canBeExpired')->withNoArgs()
            ->andReturn(false);

        $entity->expire(m::mock(RefData::class));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanBeExpired')]
    public function testCanBeExpired(mixed $status, mixed $hasValidPermits, mixed $expected): void
    {
        $entity = $this->createNewEntity();
        $entity->setStatus(new RefData($status));

        $irhpPermitApp1 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApp1->shouldReceive('hasValidPermits')->withNoArgs()->andReturn(false);
        $entity->addIrhpPermitApplications($irhpPermitApp1);

        $irhpPermitApp2 = m::mock(IrhpPermitApplication::class);
        $irhpPermitApp2->shouldReceive('hasValidPermits')->withNoArgs()->andReturn($hasValidPermits);
        $entity->addIrhpPermitApplications($irhpPermitApp2);

        $this->assertSame($expected, $entity->canBeExpired());
    }

    public static function dpCanBeExpired(): \Iterator
    {
        yield [IrhpInterface::STATUS_VALID, true, false];
        yield [IrhpInterface::STATUS_VALID, false, true];
        yield [IrhpInterface::STATUS_CANCELLED, true, false];
        yield [IrhpInterface::STATUS_CANCELLED, false, false];
        yield [IrhpInterface::STATUS_NOT_YET_SUBMITTED, true, false];
        yield [IrhpInterface::STATUS_NOT_YET_SUBMITTED, false, false];
        yield [IrhpInterface::STATUS_UNDER_CONSIDERATION, true, false];
        yield [IrhpInterface::STATUS_UNDER_CONSIDERATION, false, false];
        yield [IrhpInterface::STATUS_WITHDRAWN, true, false];
        yield [IrhpInterface::STATUS_WITHDRAWN, false, false];
        yield [IrhpInterface::STATUS_AWAITING_FEE, true, false];
        yield [IrhpInterface::STATUS_AWAITING_FEE, false, false];
        yield [IrhpInterface::STATUS_FEE_PAID, true, false];
        yield [IrhpInterface::STATUS_FEE_PAID, false, false];
        yield [IrhpInterface::STATUS_UNSUCCESSFUL, true, false];
        yield [IrhpInterface::STATUS_UNSUCCESSFUL, false, false];
        yield [IrhpInterface::STATUS_ISSUING, true, false];
        yield [IrhpInterface::STATUS_ISSUING, false, false];
        yield [IrhpInterface::STATUS_EXPIRED, true, false];
        yield [IrhpInterface::STATUS_EXPIRED, false, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestCanViewCandidatePermits')]
    public function testCanViewCandidatePermits(mixed $isAwaitingFee, mixed $isCandidatePermitsAllocationMode, mixed $isApgg, mixed $expected): void
    {
        $this->sut->expects('isAwaitingFee')
            ->withNoArgs()
            ->andReturn($isAwaitingFee);

        $this->sut->shouldReceive('isCandidatePermitsAllocationMode')
            ->withNoArgs()
            ->andReturn($isCandidatePermitsAllocationMode);

        $this->sut->shouldReceive('isApgg')
            ->withNoArgs()
            ->andReturn($isApgg);

        $this->assertSame($expected, $this->sut->canViewCandidatePermits());
    }

    public static function dpTestCanViewCandidatePermits(): \Iterator
    {
        yield [false, false, false, false];
        yield [false, false, true, false];
        yield [false, true, false, false];
        yield [false, true, true, false];
        yield [true, false, false, false];
        yield [true, false, true, false];
        yield [true, true, false, false];
        yield [true, true, true, true];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestCanSelectCandidatePermits')]
    public function testCanSelectCandidatePermits(mixed $isAwaitingFee, mixed $isCandidatePermitsAllocationMode, mixed $isApsg, mixed $expected): void
    {
        $this->sut->expects('isAwaitingFee')
            ->withNoArgs()
            ->andReturn($isAwaitingFee);

        $this->sut->shouldReceive('isCandidatePermitsAllocationMode')
            ->withNoArgs()
            ->andReturn($isCandidatePermitsAllocationMode);

        $this->sut->shouldReceive('isApsg')
            ->withNoArgs()
            ->andReturn($isApsg);

        $this->assertSame($expected, $this->sut->canSelectCandidatePermits());
    }

    public static function dpTestCanSelectCandidatePermits(): \Iterator
    {
        yield [false, false, false, false];
        yield [false, false, true, false];
        yield [false, true, false, false];
        yield [false, true, true, false];
        yield [true, false, false, false];
        yield [true, false, true, false];
        yield [true, true, false, false];
        yield [true, true, true, true];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsCandidatePermitsAllocationMode')]
    public function testIsCandidatePermitsAllocationMode(mixed $allocationMode, mixed $expected): void
    {
        $this->sut->expects('getAllocationMode')
            ->withNoArgs()
            ->andReturn($allocationMode);

        $this->assertSame(
            $expected,
            $this->sut->isCandidatePermitsAllocationMode()
        );
    }

    public static function dpTestIsCandidatePermitsAllocationMode(): \Iterator
    {
        yield [IrhpPermitStock::ALLOCATION_MODE_STANDARD, false];
        yield [IrhpPermitStock::ALLOCATION_MODE_EMISSIONS_CATEGORIES, false];
        yield [IrhpPermitStock::ALLOCATION_MODE_STANDARD_WITH_EXPIRY, false];
        yield [IrhpPermitStock::ALLOCATION_MODE_CANDIDATE_PERMITS, true];
        yield [IrhpPermitStock::ALLOCATION_MODE_BILATERAL, false];
        yield [IrhpPermitStock::ALLOCATION_MODE_NONE, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanBeGranted')]
    public function testCanBeGranted(mixed $isUnderConsideration, mixed $licenceValid, mixed $businessProcess, mixed $expected): void
    {
        $this->sut->expects('isUnderConsideration')
            ->withNoArgs()
            ->andReturn($isUnderConsideration);

        $licence = m::mock(Licence::class);
        $this->sut->setLicence($licence);

        $licence->allows('isValid')
            ->andReturn($licenceValid);

        $this->sut->shouldReceive('getBusinessProcess')
            ->withNoArgs()
            ->andReturn(new RefData($businessProcess));

        $this->assertSame($expected, $this->sut->canBeGranted());
    }

    public static function dpCanBeGranted(): \Iterator
    {
        yield [true, true, RefData::BUSINESS_PROCESS_APGG, true];
        yield [false, true, RefData::BUSINESS_PROCESS_APGG, false];
        yield [true, false, RefData::BUSINESS_PROCESS_APGG, false];
        yield [true, true, RefData::BUSINESS_PROCESS_APSG, false];
        yield [true, true, RefData::BUSINESS_PROCESS_APG, false];
    }

    public function testUpdateInternationalJourneys(): void
    {
        $refData = m::mock(RefData::class);

        $entity = $this->createNewEntity();
        $entity->updateInternationalJourneys($refData);

        $this->assertSame(
            $refData,
            $entity->getInternationalJourneys()
        );
    }

    public function testClearInternationalJourneys(): void
    {
        $refData = m::mock(RefData::class);

        $entity = $this->createNewEntity();
        $entity->setInternationalJourneys($refData);
        $entity->clearInternationalJourneys();

        $this->assertNull($entity->getInternationalJourneys());
    }

    public function testUpdateSectors(): void
    {
        $sectors = m::mock(Sectors::class);

        $entity = $this->createNewEntity();
        $entity->updateSectors($sectors);

        $this->assertSame(
            $sectors,
            $entity->getSectors()
        );
    }

    public function testClearSectors(): void
    {
        $sectors = m::mock(Sectors::class);

        $entity = $this->createNewEntity();
        $entity->setSectors($sectors);
        $entity->clearSectors();

        $this->assertNull($entity->getSectors());
    }

    public function testGetBusinessProcess(): void
    {
        $businessProcess = m::mock(RefData::class);

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->shouldReceive('getBusinessProcess')->once()->withNoArgs()->andReturn($businessProcess);

        $entity = $this->createNewEntity();
        $entity->addIrhpPermitApplications($irhpPermitApplication);

        $this->assertSame($businessProcess, $entity->getBusinessProcess());
    }

    public function testGetBusinessProcessWithoutIrhpPermitApplication(): void
    {
        $entity = $this->createNewEntity();

        $this->assertNotInstanceOf(\Dvsa\Olcs\Api\Entity\System\RefData::class, $entity->getBusinessProcess());
    }

    public function testGetAnswerValueByQuestionId(): void
    {
        $questionId = 47;
        $answerValue = 'answer value';

        $entity = m::mock(Entity::class)->makePartial();

        $activeApplicationPath = m::mock(ApplicationPath::class);
        $activeApplicationPath->expects('getAnswerValueByQuestionId')
            ->with($questionId, $entity)
            ->andReturn($answerValue);

        $entity->expects('getActiveApplicationPath')
            ->withNoArgs()
            ->andReturn($activeApplicationPath);

        $this->assertSame(
            $answerValue,
            $entity->getAnswerValueByQuestionId($questionId)
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestHasCountryId')]
    public function testHasCountryId(mixed $countryId, mixed $expected): void
    {
        $country1Id = 'FR';
        $country1 = m::mock(Country::class);
        $country1->expects('getId')
            ->withNoArgs()
            ->andReturn($country1Id);

        $country2Id = 'RU';
        $country2 = m::mock(Country::class);
        $country2->shouldReceive('getId')
            ->withNoArgs()
            ->andReturn($country2Id);

        $country3Id = 'DE';
        $country3 = m::mock(Country::class);
        $country3->shouldReceive('getId')
            ->withNoArgs()
            ->andReturn($country3Id);

        $countries = new ArrayCollection([$country1, $country2, $country3]);
        $entity = $this->createNewEntity();
        $entity->updateCountries($countries);

        $this->assertSame($expected, $entity->hasCountryId($countryId));
    }

    public static function dpTestHasCountryId(): \Iterator
    {
        yield ['FR', true];
        yield ['RU', true];
        yield ['DE', true];
        yield ['ES', false];
    }

    public function testGetCountryIds(): void
    {
        $country1 = m::mock(Country::class);
        $country1->expects('getId')
            ->withNoArgs()
            ->andReturn(Country::ID_FRANCE);

        $country2 = m::mock(Country::class);
        $country2->expects('getId')
            ->withNoArgs()
            ->andReturn(Country::ID_RUSSIA);

        $country3 = m::mock(Country::class);
        $country3->expects('getId')
            ->withNoArgs()
            ->andReturn(Country::ID_GERMANY);

        $countries = new ArrayCollection([$country1, $country2, $country3]);
        $entity = $this->createNewEntity();
        $entity->updateCountries($countries);

        $expected = [Country::ID_FRANCE, Country::ID_RUSSIA, Country::ID_GERMANY];

        $this->assertSame(
            $expected,
            $entity->getCountryIds()
        );
    }

    public function testUpdateCountries(): void
    {
        $arrayCollection = m::mock(ArrayCollection::class);

        $entity = $this->createNewEntity();
        $entity->updateCountries($arrayCollection);

        $this->assertSame(
            $arrayCollection,
            $entity->getCountrys()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCalculateTotalPermitsRequired')]
    public function testCalculateTotalPermitsRequired(
        mixed $isEcmtShortTerm,
        mixed $isEcmtAnnual,
        mixed $requiredEuro5,
        mixed $requiredEuro6,
        mixed $expectedTotal
    ): void {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isEcmtShortTerm')
            ->withNoArgs()
            ->andReturn($isEcmtShortTerm);
        $irhpPermitType->shouldReceive('isEcmtAnnual')
            ->withNoArgs()
            ->andReturn($isEcmtAnnual);

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication->expects('getRequiredEuro5')
            ->withNoArgs()
            ->andReturn($requiredEuro5);
        $irhpPermitApplication->expects('getRequiredEuro6')
            ->withNoArgs()
            ->andReturn($requiredEuro6);

        $entity = m::mock(Entity::class)->makePartial();
        $entity->setIrhpPermitType($irhpPermitType);
        $entity->expects('getFirstIrhpPermitApplication')
            ->withNoArgs()
            ->andReturn($irhpPermitApplication);

        $this->assertSame(
            $expectedTotal,
            $entity->calculateTotalPermitsRequired()
        );
    }

    public static function dpCalculateTotalPermitsRequired(): \Iterator
    {
        yield 'ecmt short term' => [true, false, 5, 3, 8];
        yield 'ecmt annual' => [false, true, 4, 9, 13];
    }

    public function testCalculateTotalPermitsRequiredIncorrectType(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(
            'calculateTotalPermitsRequired is only applicable to ECMT short term and ECMT Annual'
        );

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isEcmtShortTerm')
            ->withNoArgs()
            ->andReturn(false);
        $irhpPermitType->expects('isEcmtAnnual')
            ->withNoArgs()
            ->andReturn(false);

        $entity = m::mock(Entity::class)->makePartial();
        $entity->setIrhpPermitType($irhpPermitType);

        $entity->calculateTotalPermitsRequired();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCalculateTotalPermitsRequiredNotSet')]
    public function testCalculateTotalPermitsRequiredNotSet(
        mixed $isEcmtShortTerm,
        mixed $isEcmtAnnual,
        mixed $requiredEuro5,
        mixed $requiredEuro6
    ): void {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('This IRHP Application has not had number of required permits set yet.');

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isEcmtShortTerm')
            ->withNoArgs()
            ->andReturn($isEcmtShortTerm);
        $irhpPermitType->shouldReceive('isEcmtAnnual')
            ->withNoArgs()
            ->andReturn($isEcmtAnnual);

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication->expects('getRequiredEuro5')
            ->withNoArgs()
            ->andReturn($requiredEuro5);
        $irhpPermitApplication->expects('getRequiredEuro6')
            ->withNoArgs()
            ->andReturn($requiredEuro6);

        $entity = m::mock(Entity::class)->makePartial();
        $entity->setIrhpPermitType($irhpPermitType);
        $entity->expects('getFirstIrhpPermitApplication')
            ->withNoArgs()
            ->andReturn($irhpPermitApplication);

        $entity->calculateTotalPermitsRequired();
    }

    public static function dpCalculateTotalPermitsRequiredNotSet(): \Iterator
    {
        yield 'ecmt short term, nothing set' => [true, false, null, null];
        yield 'ecmt short term, only euro 5' => [true, false, 5, null];
        yield 'ecmt short term, only euro 6' => [true, false, null, 10];
        yield 'ecmt annual, nothing set' => [false, true, null, null];
        yield 'ecmt annual, only euro 5' => [false, true, 5, null];
        yield 'ecmt annual, only euro 6' => [false, true, null, 10];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGetPermitIntensityOfUse')]
    public function testGetPermitIntensityOfUse(mixed $emissionsCategoryId, mixed $expectedIntensityOfUse): void
    {
        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication->shouldReceive('getRequiredEuro5')->withNoArgs()
            ->andReturn(2);
        $irhpPermitApplication->shouldReceive('getRequiredEuro6')->withNoArgs()
            ->andReturn(5);

        $entity = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $entity->expects('getFirstIrhpPermitApplication')->withNoArgs()
            ->andReturn($irhpPermitApplication);
        $entity->shouldReceive('calculateTotalPermitsRequired')->withNoArgs()
            ->andReturn(7);
        $entity->expects('getAnswerValueByQuestionId')
            ->with(Question::QUESTION_ID_ECMT_ANNUAL_TRIPS_ABROAD)
            ->andReturn(35);

        $this->assertSame(
            $expectedIntensityOfUse,
            $entity->getPermitIntensityOfUse($emissionsCategoryId)
        );
    }

    /**
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGetPermitIntensityOfUse')]
    public function testGetPermitIntensityOfUseZeroPermitsRequested(mixed $emissionsCategoryId, mixed $expectedIntensityOfUse): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Permit intensity of use cannot be calculated with zero number of permits');

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication->shouldReceive('getRequiredEuro5')->withNoArgs()
            ->andReturn(0);
        $irhpPermitApplication->shouldReceive('getRequiredEuro6')->withNoArgs()
            ->andReturn(0);

        $entity = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $entity->expects('getFirstIrhpPermitApplication')->withNoArgs()
            ->andReturn($irhpPermitApplication);
        $entity->shouldReceive('calculateTotalPermitsRequired')->withNoArgs()
            ->andReturn(0);
        $entity->expects('getAnswerValueByQuestionId')
            ->with(Question::QUESTION_ID_ECMT_ANNUAL_TRIPS_ABROAD)
            ->andReturn(0);

        $entity->getPermitIntensityOfUse($emissionsCategoryId);
    }

    public function testGetPermitIntensityOfUseBadEmissionsCategory(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Unexpected emissionsCategoryId parameter for getPermitIntensityOfUse: xyz');

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);

        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('getFirstIrhpPermitApplication')->withNoArgs()
            ->andReturn($irhpPermitApplication);
        $entity->getPermitIntensityOfUse('xyz');
    }

    public static function dpTestGetPermitIntensityOfUse(): \Iterator
    {
        yield [null, 5];
        yield [RefData::EMISSIONS_CATEGORY_EURO5_REF, 17.5];
        yield [RefData::EMISSIONS_CATEGORY_EURO6_REF, 7];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGetPermitApplicationScore')]
    public function testGetPermitApplicationScore(
        mixed $emissionsCategoryId,
        mixed $internationalJourneys,
        mixed $expectedPermitApplicationScore
    ): void {
        $intensityOfUse = 5;

        $entity = m::mock(Entity::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $entity->expects('getPermitIntensityOfUse')
            ->with($emissionsCategoryId)
            ->andReturn($intensityOfUse);

        $refData = m::mock(RefData::class);
        $refData->expects('getId')->withNoArgs()
            ->andReturn($internationalJourneys);
        $entity->setInternationalJourneys($refData);

        $this->assertSame(
            $expectedPermitApplicationScore,
            $entity->getPermitApplicationScore($emissionsCategoryId)
        );
    }

    public static function dpTestGetPermitApplicationScore(): \Iterator
    {
        yield [null, RefData::INTER_JOURNEY_LESS_60, 1.5];
        yield [null, RefData::INTER_JOURNEY_60_90, 3.75];
        yield [null, RefData::INTER_JOURNEY_MORE_90, 5];
        yield [RefData::EMISSIONS_CATEGORY_EURO5_REF, RefData::INTER_JOURNEY_LESS_60, 1.5];
        yield [RefData::EMISSIONS_CATEGORY_EURO5_REF, RefData::INTER_JOURNEY_60_90, 3.75];
        yield [RefData::EMISSIONS_CATEGORY_EURO5_REF, RefData::INTER_JOURNEY_MORE_90, 5];
        yield [RefData::EMISSIONS_CATEGORY_EURO6_REF, RefData::INTER_JOURNEY_LESS_60, 1.5];
        yield [RefData::EMISSIONS_CATEGORY_EURO6_REF, RefData::INTER_JOURNEY_60_90, 3.75];
        yield [RefData::EMISSIONS_CATEGORY_EURO6_REF, RefData::INTER_JOURNEY_MORE_90, 5];
    }

    public function testGetCamelCaseEntityName(): void
    {
        $application = $this->createNewEntity();

        $this->assertSame(
            'irhpApplication',
            $application->getCamelCaseEntityName()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetEmailCommandLookup')]
    public function testGetEmailCommandLookup(mixed $isEcmtShortTerm, mixed $isEcmtAnnual, mixed $expectedEmailCommandLookup): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->shouldReceive('isEcmtShortTerm')->withNoArgs()
            ->andReturn($isEcmtShortTerm);
        $irhpPermitType->expects('isEcmtAnnual')->withNoArgs()
            ->andReturn($isEcmtAnnual);

        $application = $this->createNewEntity();
        $application->setIrhpPermitType($irhpPermitType);

        $this->assertSame(
            $expectedEmailCommandLookup,
            $application->getEmailCommandLookup()
        );
    }

    public static function dpGetEmailCommandLookup(): \Iterator
    {
        yield [
            true,
            false,
            [
                ApplicationAcceptConsts::SUCCESS_LEVEL_NONE => SendEcmtShortTermUnsuccessful::class,
                ApplicationAcceptConsts::SUCCESS_LEVEL_PARTIAL => SendEcmtShortTermApsgPartSuccessful::class,
                ApplicationAcceptConsts::SUCCESS_LEVEL_FULL => SendEcmtShortTermSuccessful::class
            ]
        ];
        yield [
            false,
            true,
            [
                ApplicationAcceptConsts::SUCCESS_LEVEL_NONE => SendEcmtApsgUnsuccessful::class,
                ApplicationAcceptConsts::SUCCESS_LEVEL_PARTIAL => SendEcmtApsgPartSuccessful::class,
                ApplicationAcceptConsts::SUCCESS_LEVEL_FULL => SendEcmtApsgSuccessful::class
            ]
        ];
    }

    public function testGetEmailCommandLookupException(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('getEmailCommandLookup is only applicable to ECMT short term and ECMT Annual');

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isEcmtShortTerm')->withNoArgs()
            ->andReturn(false);
        $irhpPermitType->expects('isEcmtAnnual')->withNoArgs()
            ->andReturn(false);

        $application = $this->createNewEntity();
        $application->setIrhpPermitType($irhpPermitType);

        $application->getEmailCommandLookup();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpProvideOutcomeNotificationType')]
    public function testGetOutcomeNotificationType(mixed $source, mixed $expectedNotificationType): void
    {
        $sourceRefData = m::mock(RefData::class);
        $sourceRefData->expects('getId')->withNoArgs()
            ->andReturn($source);

        $entity = Entity::createNew(
            $sourceRefData,
            m::mock(RefData::class),
            m::mock(IrhpPermitType::class),
            m::mock(Licence::class)
        );

        $this->assertSame(
            $expectedNotificationType,
            $entity->getOutcomeNotificationType()
        );
    }

    /**
     * Pass array of app statuses to make sure an exception is thrown
     *
     * @return \Iterator<(int | string), mixed>
     */
    public static function dpProvideOutcomeNotificationType(): \Iterator
    {
        yield [IrhpInterface::SOURCE_SELFSERVE, ApplicationAcceptConsts::NOTIFICATION_TYPE_EMAIL];
        yield [IrhpInterface::SOURCE_INTERNAL, ApplicationAcceptConsts::NOTIFICATION_TYPE_MANUAL];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpProvideSuccessLevel')]
    public function testGetSuccessLevel(mixed $permitsRequired, mixed $permitsAwarded, mixed $expectedSuccessLevel): void
    {
        $entity = m::mock(Entity::class)->makePartial();

        $entity->shouldReceive('calculateTotalPermitsRequired')->withNoArgs()
            ->andReturn($permitsRequired);
        $entity->expects('getPermitsAwarded')->withNoArgs()
            ->andReturn($permitsAwarded);

        $this->assertSame(
            $expectedSuccessLevel,
            $entity->getSuccessLevel()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpHasStateRequiredForPostScoringEmail')]
    public function testHasStateRequiredForPostScoringEmail(mixed $isUnderConsideration, mixed $isInScope, mixed $successLevel, mixed $expected): void
    {
        $entity = m::mock(Entity::class)->makePartial();

        $entity->expects('isUnderConsideration')
            ->withNoArgs()
            ->andReturn($isUnderConsideration);

        $entity->shouldReceive('getInScope')
            ->withNoArgs()
            ->andReturn($isInScope);

        $entity->shouldReceive('getSuccessLevel')
            ->withNoArgs()
            ->andReturn($successLevel);

        $this->assertSame(
            $expected,
            $entity->hasStateRequiredForPostScoringEmail()
        );
    }

    public static function dpHasStateRequiredForPostScoringEmail(): \Iterator
    {
        yield [false, false, ApplicationAcceptConsts::SUCCESS_LEVEL_NONE, false];
        yield [false, false, ApplicationAcceptConsts::SUCCESS_LEVEL_PARTIAL, false];
        yield [false, false, ApplicationAcceptConsts::SUCCESS_LEVEL_FULL, false];
        yield [false, true, ApplicationAcceptConsts::SUCCESS_LEVEL_NONE, false];
        yield [false, true, ApplicationAcceptConsts::SUCCESS_LEVEL_PARTIAL, false];
        yield [false, true, ApplicationAcceptConsts::SUCCESS_LEVEL_FULL, false];
        yield [true, false, ApplicationAcceptConsts::SUCCESS_LEVEL_NONE, false];
        yield [true, false, ApplicationAcceptConsts::SUCCESS_LEVEL_PARTIAL, false];
        yield [true, false, ApplicationAcceptConsts::SUCCESS_LEVEL_FULL, false];
        yield [true, true, ApplicationAcceptConsts::SUCCESS_LEVEL_NONE, false];
        yield [true, true, ApplicationAcceptConsts::SUCCESS_LEVEL_PARTIAL, true];
        yield [true, true, ApplicationAcceptConsts::SUCCESS_LEVEL_FULL, true];
    }

    /**
     * Pass array of app statuses to make sure an exception is thrown
     *
     * @return \Iterator<(int | string), mixed>
     */
    public static function dpProvideSuccessLevel(): \Iterator
    {
        yield [10,  1, ApplicationAcceptConsts::SUCCESS_LEVEL_PARTIAL];
        yield [10,  9, ApplicationAcceptConsts::SUCCESS_LEVEL_PARTIAL];
        yield [10,  0, ApplicationAcceptConsts::SUCCESS_LEVEL_NONE];
        yield [ 1,  0, ApplicationAcceptConsts::SUCCESS_LEVEL_NONE];
        yield [ 1,  1, ApplicationAcceptConsts::SUCCESS_LEVEL_FULL];
        yield [10, 10, ApplicationAcceptConsts::SUCCESS_LEVEL_FULL];
    }

    public function testProceedToUnsuccessful(): void
    {
        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('isUnderConsideration')->withNoArgs()
            ->andReturn(true);

        $unsuccessfulStatus = m::mock(RefData::class);
        $entity->proceedToUnsuccessful($unsuccessfulStatus);

        $this->assertSame(
            $unsuccessfulStatus,
            $entity->getStatus()
        );
    }

    public function testProceedToUnsuccessfulException(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(
            'This application is not in the correct state to proceed to unsuccessful (current_status)'
        );

        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('isUnderConsideration')->withNoArgs()
            ->andReturn(false);

        $currentStatus = m::mock(RefData::class);
        $currentStatus->expects('getId')->withNoArgs()
            ->andReturn('current_status');
        $entity->setStatus($currentStatus);

        $entity->proceedToUnsuccessful(m::mock(RefData::class));
    }

    public function testProceedToAwaitingFee(): void
    {
        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('isUnderConsideration')->withNoArgs()
            ->andReturn(true);

        $awaitingFeeStatus = m::mock(RefData::class);
        $entity->proceedToAwaitingFee($awaitingFeeStatus);

        $this->assertSame(
            $awaitingFeeStatus,
            $entity->getStatus()
        );
    }

    public function testProceedToAwaitingFeeException(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(
            'This application is not in the correct state to proceed to awaiting fee (current_status)'
        );

        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('isUnderConsideration')->withNoArgs()
            ->andReturn(false);

        $currentStatus = m::mock(RefData::class);
        $currentStatus->expects('getId')->withNoArgs()
            ->andReturn('current_status');
        $entity->setStatus($currentStatus);

        $entity->proceedToAwaitingFee(m::mock(RefData::class));
    }

    public function testGetPermitsAwarded(): void
    {
        $permitsAwarded = 14;

        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('isUnderConsideration')->withNoArgs()
            ->andReturn(true);
        $firstIrhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $entity->expects('getFirstIrhpPermitApplication')->withNoArgs()->andReturn($firstIrhpPermitApplication);
        $firstIrhpPermitApplication->expects('countPermitsAwarded')->withNoArgs()
            ->andReturn($permitsAwarded);

        $this->assertSame(
            $permitsAwarded,
            $entity->getPermitsAwarded()
        );
    }

    public function testGetPermitsAwardedException(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(
            'This application is not in the correct state to return permits awarded (current_status)'
        );

        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('isUnderConsideration')->withNoArgs()
            ->andReturn(false);

        $currentStatus = m::mock(RefData::class);
        $currentStatus->shouldReceive('getId')->withNoArgs()->twice()
            ->andReturn('current_status');
        $entity->setStatus($currentStatus);

        $entity->getPermitsAwarded(m::mock(RefData::class));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetIntensityOfUseWarningThreshold')]
    public function testGetIntensityOfUseWarningThreshold(
        mixed $isEcmtShortTerm,
        mixed $isEcmtAnnual,
        mixed $requiredEuro5,
        mixed $requiredEuro6,
        mixed $expectedThreshold
    ): void {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isEcmtShortTerm')->withNoArgs()
            ->andReturn($isEcmtShortTerm);
        $irhpPermitType->shouldReceive('isEcmtAnnual')->withNoArgs()
            ->andReturn($isEcmtAnnual);

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication->expects('getRequiredEuro5')->withNoArgs()
            ->andReturn($requiredEuro5);
        $irhpPermitApplication->expects('getRequiredEuro6')->withNoArgs()
            ->andReturn($requiredEuro6);

        $application = $this->createNewEntity();
        $application->setIrhpPermitType($irhpPermitType);
        $application->addIrhpPermitApplications($irhpPermitApplication);

        $this->assertSame(
            $expectedThreshold,
            $application->getIntensityOfUseWarningThreshold()
        );
    }

    public static function dpGetIntensityOfUseWarningThreshold(): \Iterator
    {
        yield [true, false, 5, 8, 800];
        yield [true, false, 4, 2, 400];
        yield [false, true, 5, 8, 800];
        yield [false, true, 4, 2, 400];
    }

    public function testGetIntensityOfUseWarningThresholdException(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(
            'getIntensityOfUseWarningThreshold is only applicable to ECMT short term and ECMT Annual'
        );

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isEcmtShortTerm')->withNoArgs()
            ->andReturn(false);
        $irhpPermitType->expects('isEcmtAnnual')->withNoArgs()
            ->andReturn(false);

        $application = $this->createNewEntity();
        $application->setIrhpPermitType($irhpPermitType);

        $application->getIntensityOfUseWarningThreshold();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetAppSubmittedEmailCommand')]
    public function testGetAppSubmittedEmailCommand(
        mixed $isEcmtShortTerm,
        mixed $isEcmtAnnual,
        mixed $businessProcessId,
        mixed $expectedCommand
    ): void {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->shouldReceive('isEcmtShortTerm')->withNoArgs()
            ->andReturn($isEcmtShortTerm);
        $irhpPermitType->expects('isEcmtAnnual')->withNoArgs()
            ->andReturn($isEcmtAnnual);

        $application = m::mock(Entity::class)->makePartial();
        $businessProcess = m::mock(RefData::class);
        $application->expects('getBusinessProcess')->withNoArgs()->andReturn($businessProcess);
        $businessProcess->expects('getId')
            ->withNoArgs()
            ->andReturn($businessProcessId);

        $application->setIrhpPermitType($irhpPermitType);

        $this->assertSame(
            $expectedCommand,
            $application->getAppSubmittedEmailCommand()
        );
    }

    public static function dpGetAppSubmittedEmailCommand(): \Iterator
    {
        yield [true, false, RefData::BUSINESS_PROCESS_APG, null];
        yield [true, false, RefData::BUSINESS_PROCESS_APGG, null];
        yield [true, false, RefData::BUSINESS_PROCESS_APSG, SendEcmtShortTermAppSubmitted::class];
        yield [false, true, RefData::BUSINESS_PROCESS_APG, null];
        yield [false, true, RefData::BUSINESS_PROCESS_APGG, SendEcmtApggAppSubmitted::class];
        yield [false, true, RefData::BUSINESS_PROCESS_APSG, SendEcmtApsgAppSubmitted::class];
        yield [false, false, RefData::BUSINESS_PROCESS_APG, null];
        yield [false, false, RefData::BUSINESS_PROCESS_APGG, null];
        yield [false, false, RefData::BUSINESS_PROCESS_APSG, null];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetAppWithdrawnEmailCommand')]
    public function testGetAppWithdrawnEmailCommand(mixed $irhpPermitTypeId, mixed $withdrawReason, mixed $expectedCommand): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('getId')->withNoArgs()
            ->andReturn($irhpPermitTypeId);

        $application = m::mock(Entity::class)->makePartial();
        $application->setIrhpPermitType($irhpPermitType);

        $this->assertSame(
            $expectedCommand,
            $application->getAppWithdrawnEmailCommand($withdrawReason)
        );
    }

    public static function dpGetAppWithdrawnEmailCommand(): \Iterator
    {
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT,
            WithdrawableInterface::WITHDRAWN_REASON_NOTSUCCESS,
            null,
        ];
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT,
            WithdrawableInterface::WITHDRAWN_REASON_UNPAID,
            SendEcmtAutomaticallyWithdrawn::class,
        ];
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT,
            WithdrawableInterface::WITHDRAWN_REASON_BY_USER,
            null,
        ];
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT,
            WithdrawableInterface::WITHDRAWN_REASON_DECLINED,
            null,
        ];
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM,
            WithdrawableInterface::WITHDRAWN_REASON_NOTSUCCESS,
            SendEcmtShortTermUnsuccessful::class,
        ];
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM,
            WithdrawableInterface::WITHDRAWN_REASON_UNPAID,
            SendEcmtShortTermAutomaticallyWithdrawn::class,
        ];
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM,
            WithdrawableInterface::WITHDRAWN_REASON_BY_USER,
            null,
        ];
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM,
            WithdrawableInterface::WITHDRAWN_REASON_DECLINED,
            null,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetIssuedEmailCommand')]
    public function testGetIssuedEmailCommand(mixed $isEcmtAnnual, mixed $isEcmtShortTerm, mixed $isApsg, mixed $isApgg, mixed $expectedCommand): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isEcmtAnnual')
            ->withNoArgs()
            ->andReturn($isEcmtAnnual);
        $irhpPermitType->shouldReceive('isEcmtShortTerm')
            ->withNoArgs()
            ->andReturn($isEcmtShortTerm);

        $application = m::mock(Entity::class)->makePartial();
        $application->setIrhpPermitType($irhpPermitType);

        $application->shouldReceive('isApsg')
            ->withNoArgs()
            ->andReturn($isApsg);
        $application->shouldReceive('isApgg')
            ->withNoArgs()
            ->andReturn($isApgg);

        $this->assertSame(
            $expectedCommand,
            $application->getIssuedEmailCommand()
        );
    }

    public static function dpGetIssuedEmailCommand(): \Iterator
    {
        yield [true, false, true, false, SendEcmtApsgIssued::class];
        yield [true, false, false, true, SendEcmtApggIssued::class];
        yield [false, true, true, false, SendEcmtShortTermApsgIssued::class];
        yield [false, true, false, true, SendEcmtShortTermApggIssued::class];
        yield [false, false, true, false, null];
        yield [false, false, false, true, null];
    }

    public function testGetAllocationMode(): void
    {
        $allocationMode = 'ALLOCATION_MODE';

        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitStock->expects('getAllocationMode')->withNoArgs()
            ->andReturn($allocationMode);

        $this->sut->expects('getAssociatedStock')->withNoArgs()
            ->andReturn($irhpPermitStock);

        $this->assertSame(
            $allocationMode,
            $this->sut->getAllocationMode()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpShouldAllocatePermitsOnSubmission')]
    public function testShouldAllocatePermitsOnSubmission(mixed $businessProcessId, mixed $expected): void
    {
        $businessProcess = m::mock(RefData::class);
        $businessProcess->expects('getId')->withNoArgs()
            ->andReturn($businessProcessId);

        $this->sut->expects('getBusinessProcess')
            ->withNoArgs()
            ->andReturn($businessProcess);

        $this->assertSame(
            $expected,
            $this->sut->shouldAllocatePermitsOnSubmission()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpUpdateChecked')]
    public function testUpdateChecked(mixed $checked): void
    {
        $this->sut->updateChecked($checked);
        $this->assertSame($checked, $this->sut->getChecked());
    }

    public static function dpUpdateChecked(): \Iterator
    {
        yield [true];
        yield [false];
    }

    public static function dpShouldAllocatePermitsOnSubmission(): \Iterator
    {
        yield [RefData::BUSINESS_PROCESS_APG, true];
        yield [RefData::BUSINESS_PROCESS_APGG, false];
        yield [RefData::BUSINESS_PROCESS_APSG, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetSubmissionTaskDescription')]
    public function testGetSubmissionTaskDescription(mixed $irhpPermitTypeId, mixed $expectedTaskDescription): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('getId')->withNoArgs()
            ->andReturn($irhpPermitTypeId);

        $this->sut->setIrhpPermitType($irhpPermitType);

        $this->assertSame(
            $expectedTaskDescription,
            $this->sut->getSubmissionTaskDescription()
        );
    }

    public static function dpGetSubmissionTaskDescription(): \Iterator
    {
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT,
            Task::TASK_DESCRIPTION_ANNUAL_ECMT_RECEIVED
        ];
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM,
            Task::TASK_DESCRIPTION_SHORT_TERM_ECMT_RECEIVED
        ];
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL,
            Task::TASK_DESCRIPTION_ECMT_INTERNATIONAL_REMOVALS_RECEIVED
        ];
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL,
            Task::TASK_DESCRIPTION_BILATERAL_RECEIVED
        ];
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL,
            Task::TASK_DESCRIPTION_MULTILATERAL_RECEIVED
        ];
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_CERT_ROADWORTHINESS_VEHICLE,
            Task::TASK_DESCRIPTION_CERT_ROADWORTHINESS_RECEIVED
        ];
        yield [
            IrhpPermitType::IRHP_PERMIT_TYPE_ID_CERT_ROADWORTHINESS_TRAILER,
            Task::TASK_DESCRIPTION_CERT_ROADWORTHINESS_RECEIVED
        ];
    }

    public function testGetSubmissionTaskDescriptionException(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No submission task description defined for permit type foo');

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('getId')->withNoArgs()
            ->andReturn('foo');

        $this->sut->setIrhpPermitType($irhpPermitType);
        $this->sut->getSubmissionTaskDescription();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetSubmissionStatus')]
    public function testGetSubmissionStatus(mixed $businessProcessId, mixed $expectedStatus): void
    {
        $businessProcess = m::mock(RefData::class);
        $businessProcess->expects('getId')->withNoArgs()
            ->andReturn($businessProcessId);

        $this->sut->expects('getBusinessProcess')
            ->withNoArgs()
            ->andReturn($businessProcess);

        $this->assertSame(
            $expectedStatus,
            $this->sut->getSubmissionStatus()
        );
    }

    public static function dpGetSubmissionStatus(): \Iterator
    {
        yield [RefData::BUSINESS_PROCESS_AG, IrhpInterface::STATUS_VALID];
        yield [RefData::BUSINESS_PROCESS_APG, IrhpInterface::STATUS_ISSUING];
        yield [RefData::BUSINESS_PROCESS_APGG, IrhpInterface::STATUS_UNDER_CONSIDERATION];
        yield [RefData::BUSINESS_PROCESS_APSG, IrhpInterface::STATUS_UNDER_CONSIDERATION];
    }

    public function testGetSubmissionStatusException(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No submission status defined for business process foo');

        $businessProcess = m::mock(RefData::class);
        $businessProcess->expects('getId')->withNoArgs()
            ->andReturn('foo');

        $this->sut->expects('getBusinessProcess')
            ->withNoArgs()
            ->andReturn($businessProcess);

        $this->sut->getSubmissionStatus();
    }

    public function testGetCandidatePermitCreationModeMultiStock(): void
    {
        $this->sut->expects('isMultiStock')
            ->withNoArgs()
            ->andReturn(true);

        $this->assertSame(
            IrhpPermitStock::CANDIDATE_MODE_NONE,
            $this->sut->getCandidatePermitCreationMode()
        );
    }

    public function testGetCandidatePermitCreationModeNotMultiStock(): void
    {
        $creationMode = 'CREATION_MODE';

        $this->sut->expects('isMultiStock')
            ->withNoArgs()
            ->andReturn(false);

        $associatedStock = m::mock(IrhpPermitStock::class);
        $this->sut->expects('getAssociatedStock')->withNoArgs()->andReturn($associatedStock);
        $associatedStock->expects('getCandidatePermitCreationMode')
            ->withNoArgs()
            ->andReturn($creationMode);

        $this->assertSame(
            $creationMode,
            $this->sut->getCandidatePermitCreationMode()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpRequiresPreAllocationCheck')]
    public function testRequiresPreAllocationCheck(mixed $isEcmtShortTerm, mixed $isEcmtAnnual, mixed $expected): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isEcmtShortTerm')
            ->withNoArgs()
            ->andReturn($isEcmtShortTerm);
        $irhpPermitType->shouldReceive('isEcmtAnnual')
            ->withNoArgs()
            ->andReturn($isEcmtAnnual);

        $this->sut->setIrhpPermitType($irhpPermitType);

        $this->assertSame(
            $expected,
            $this->sut->requiresPreAllocationCheck()
        );
    }

    public static function dpRequiresPreAllocationCheck(): \Iterator
    {
        yield [true, false, true];
        yield [false, true, true];
        yield [false, false, false];
    }

    public function testFetchOpenSubmissionTask(): void
    {
        $this->sut->expects('getSubmissionTaskDescription')
            ->withNoArgs()
            ->andReturn('submission task');

        $task1 = $this->createMockTask('description 1', 'N', Task::CATEGORY_PERMITS, Task::SUBCATEGORY_FEE_DUE);
        $task2 = $this->createMockTask('submission task', 'Y', Task::CATEGORY_PERMITS, Task::SUBCATEGORY_APPLICATION);
        $task3 = $this->createMockTask('submission task', 'N', Task::CATEGORY_BUS, Task::SUBCATEGORY_APPLICATION);
        $task4 = $this->createMockTask('submission task', 'N', Task::CATEGORY_PERMITS, Task::SUBCATEGORY_FEE_DUE);
        $task5 = $this->createMockTask('submission task', 'N', Task::CATEGORY_PERMITS, Task::SUBCATEGORY_APPLICATION);
        $task6 = $this->createMockTask('description 2', 'N', Task::CATEGORY_PERMITS, Task::SUBCATEGORY_APPLICATION);

        $this->sut->setTasks(
            new ArrayCollection([$task1, $task2, $task3, $task4, $task5, $task6])
        );

        $this->assertSame(
            $task5,
            $this->sut->fetchOpenSubmissionTask()
        );
    }

    public function testFetchOpenSubmissionTaskNull(): void
    {
        $this->sut->expects('getSubmissionTaskDescription')
            ->withNoArgs()
            ->andReturn('submission task');

        $task1 = $this->createMockTask('description 1', 'N', Task::CATEGORY_PERMITS, Task::SUBCATEGORY_FEE_DUE);
        $task2 = $this->createMockTask('submission task', 'Y', Task::CATEGORY_PERMITS, Task::SUBCATEGORY_APPLICATION);
        $task3 = $this->createMockTask('submission task', 'N', Task::CATEGORY_BUS, Task::SUBCATEGORY_APPLICATION);
        $task4 = $this->createMockTask('submission task', 'N', Task::CATEGORY_PERMITS, Task::SUBCATEGORY_FEE_DUE);
        $task5 = $this->createMockTask('description 2', 'N', Task::CATEGORY_PERMITS, Task::SUBCATEGORY_APPLICATION);

        $this->sut->setTasks(
            new ArrayCollection([$task1, $task2, $task3, $task4, $task5])
        );

        $this->assertNotInstanceOf(
            \Dvsa\Olcs\Api\Entity\Task\Task::class,
            $this->sut->fetchOpenSubmissionTask()
        );
    }

    private function createMockTask(mixed $description, mixed $isClosed, mixed $categoryId, mixed $subcategoryId): mixed
    {
        $task = m::mock(Task::class)->makePartial();
        $task->setDescription($description);
        $task->setIsClosed($isClosed);
        $category = m::mock(Category::class);
        $task->shouldReceive('getCategory')->withNoArgs()->zeroOrMoreTimes()->andReturn($category);
        $category->shouldReceive('getId')
            ->withNoArgs()
            ->andReturn($categoryId);
        $subcategory = m::mock(SubCategory::class);
        $task->shouldReceive('getSubCategory')->withNoArgs()->zeroOrMoreTimes()->andReturn($subcategory);
        $subcategory->shouldReceive('getId')
            ->withNoArgs()
            ->andReturn($subcategoryId);

        return $task;
    }

    public function testExpireCertificateWrongPermitType(): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects()->isCertificateOfRoadworthiness()->withNoArgs()->andReturnFalse();
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(Entity::ERR_ROADWORTHINESS_ONLY);
        $entity = $this->createNewEntity(null, null, $irhpPermitType);
        $entity->expireCertificate(m::mock(RefData::class));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpExpireCertificateMotNotExpired')]
    public function testExpireCertificateMotNotExpired(mixed $expiryDate): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(Entity::ERR_ROADWORTHINESS_MOT_EXPIRY);

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects()->isCertificateOfRoadworthiness()->withNoArgs()->andReturnTrue();

        /**
         * Make partial to avoid recreating all the mocks retrieving the expiry date
         *
         * @var Entity|m\mockInterface $entity
         */
        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects()->getMotExpiryDate()->withNoArgs()->andReturn($expiryDate);
        $entity->setIrhpPermitType($irhpPermitType);
        $entity->expireCertificate(m::mock(RefData::class));
    }

    public static function dpExpireCertificateMotNotExpired(): \Iterator
    {
        yield 'no mot expiry date present' => [null];
        yield 'mot expires tomorrow' => [new \DateTime('+1 day')->format('Y-m-d')];
        yield 'mot expires today' => [new \DateTime()->format('Y-m-d')];
    }

    public function testExpireCertificateMotHasExpired(): void
    {
        $validStatus = m::mock(RefData::class);
        $validStatus->expects()->getId()->withNoArgs()->andReturn(IrhpInterface::STATUS_VALID);
        $expiryDate = new \DateTime('-1 day')->format('Y-m-d');
        $expiryStatus = m::mock(RefData::class);

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects()->isCertificateOfRoadworthiness()->withNoArgs()->andReturnTrue();

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitApplication->expects()->hasValidPermits()->withNoArgs()->andReturnFalse();

        /**
         * Make partial to avoid recreating all the mocks retrieving the expiry date
         *
         * @var Entity|m\mockInterface $entity
         */
        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects()->getMotExpiryDate()->twice()->withNoArgs()->andReturn($expiryDate);
        $entity->setIrhpPermitType($irhpPermitType);
        $entity->setStatus($validStatus);
        $entity->setIrhpPermitApplications(new ArrayCollection([$irhpPermitApplication]));

        $entity->expireCertificate($expiryStatus);
        $this->assertSame($expiryStatus, $entity->getStatus());
        $this->assertSame($expiryDate, $entity->getExpiryDate()->format('Y-m-d'));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGetMotExpiryDate')]
    public function testGetMotExpiryDate(mixed $isTrailer, mixed $questionId): void
    {
        $expiryDate = '2020-08-01';

        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('isCertificateOfRoadworthiness')
            ->withNoArgs()
            ->andReturnTrue();
        $entity->expects('isCertificateOfRoadworthinessTrailer')
            ->withNoArgs()
            ->andReturn($isTrailer);
        $entity->expects('getAnswerValueByQuestionId')
            ->with($questionId)
            ->andReturn($expiryDate);

        $this->assertSame(
            $expiryDate,
            $entity->getMotExpiryDate()
        );
    }

    public static function dpTestGetMotExpiryDate(): \Iterator
    {
        yield 'trailer' => [
            true,
            Question::QUESTION_ID_ROADWORTHINESS_TRAILER_MOT_EXPIRY,
        ];
        yield 'vehicle' => [
            false,
            Question::QUESTION_ID_ROADWORTHINESS_VEHICLE_MOT_EXPIRY,
        ];
    }

    public function testGetMotExpiryDateIncorrectType(): void
    {
        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('isCertificateOfRoadworthiness')
            ->withNoArgs()
            ->andReturnFalse();

        $this->assertNull(
            $entity->getMotExpiryDate()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanBeResetToNotYetSubmittedFromValid')]
    public function testCanBeResetToNotYetSubmittedFromValid(mixed $isValid, mixed $isCertificateOfRoadworthiness, mixed $expected): void
    {
        $this->sut->expects('isValid')
            ->withNoArgs()
            ->andReturn($isValid);

        $this->sut->shouldReceive('isCertificateOfRoadworthiness')
            ->withNoArgs()
            ->andReturn($isCertificateOfRoadworthiness);

        $this->assertSame(
            $expected,
            $this->sut->canBeResetToNotYetSubmittedFromValid()
        );
    }

    public static function dpCanBeResetToNotYetSubmittedFromValid(): \Iterator
    {
        yield [true, true, true];
        yield [false, true, false];
        yield [true, false, false];
        yield [false, false, false];
    }

    public function testResetToNotYetSubmittedFromValid(): void
    {
        $status = m::mock(RefData::class);

        $this->sut->expects('canBeResetToNotYetSubmittedFromValid')
            ->withNoArgs()
            ->andReturn(true);

        $this->sut->resetToNotYetSubmittedFromValid($status);

        $this->assertSame($status, $this->sut->getStatus());
    }

    public function testResetToNotYetSubmittedFromValidException(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('Unable to reset this application to Not Yet Submitted');

        $status = m::mock(RefData::class);

        $this->sut->expects('canBeResetToNotYetSubmittedFromValid')
            ->withNoArgs()
            ->andReturn(false);

        $this->sut->resetToNotYetSubmittedFromValid($status);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanBeResetToNotYetSubmittedFromCancelled')]
    public function testCanBeResetToNotYetSubmittedFromCancelled(
        mixed $isCancelled,
        mixed $isEcmtShortTerm,
        mixed $isEcmtAnnual,
        mixed $hasUnderConsiderationOrAwaitingFeeApplicationForStock,
        mixed $expected
    ): void {
        $irhpPermitStock = m::mock(IrhpPermitStock::class);

        $this->sut->shouldReceive('getAssociatedStock')
            ->withNoArgs()
            ->andReturn($irhpPermitStock);
        $this->sut->expects('isCancelled')
            ->withNoArgs()
            ->andReturn($isCancelled);

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->shouldReceive('isEcmtShortTerm')
            ->withNoArgs()
            ->andReturn($isEcmtShortTerm);
        $irhpPermitType->shouldReceive('isEcmtAnnual')
            ->withNoArgs()
            ->andReturn($isEcmtAnnual);
        $this->sut->setIrhpPermitType($irhpPermitType);

        $licence = m::mock(Licence::class);
        $licence->shouldReceive('hasUnderConsiderationOrAwaitingFeeApplicationForStock')
            ->with($irhpPermitStock)
            ->andReturn($hasUnderConsiderationOrAwaitingFeeApplicationForStock);
        $this->sut->setLicence($licence);

        $this->assertSame(
            $expected,
            $this->sut->canBeResetToNotYetSubmittedFromCancelled()
        );
    }

    public static function dpCanBeResetToNotYetSubmittedFromCancelled(): \Iterator
    {
        yield [false, false, true, false, false];
        yield [false, true, false, false, false];
        yield [false, false, false, false, false];
        yield [true, false, true, false, true];
        yield [true, true, false, false, true];
        yield [true, false, false, false, false];
        yield [false, false, true, true, false];
        yield [false, true, false, true, false];
        yield [false, false, false, true, false];
        yield [true, false, true, true, false];
        yield [true, true, false, true, false];
        yield [true, false, false, true, false];
    }

    public function testResetToNotYetSubmittedFromCancelled(): void
    {
        $status = m::mock(RefData::class);

        $this->sut->expects('canBeResetToNotYetSubmittedFromCancelled')
            ->withNoArgs()
            ->andReturn(true);

        $this->sut->resetToNotYetSubmittedFromCancelled($status);

        $this->assertSame($status, $this->sut->getStatus());
    }

    public function testResetToNotYetSubmittedFromCancelledException(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('Unable to reset this application to Not Yet Submitted');

        $status = m::mock(RefData::class);

        $this->sut->expects('canBeResetToNotYetSubmittedFromCancelled')
            ->withNoArgs()
            ->andReturn(false);

        $this->sut->resetToNotYetSubmittedFromCancelled($status);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanBeRevivedFromWithdrawn')]
    public function testCanBeRevivedFromWithdrawn(mixed $withdrawReason, mixed $inScope, mixed $businessProcessId, mixed $expected): void
    {
        $withdrawReasonRefData = m::mock(RefData::class);
        $withdrawReasonRefData->shouldReceive('getId')
            ->withNoArgs()
            ->andReturn($withdrawReason);

        $this->sut->setWithdrawReason($withdrawReasonRefData);

        $this->sut->shouldReceive('isWithdrawn')
            ->withNoArgs()
            ->andReturn(true);

        $this->sut->expects('getInScope')
            ->withNoArgs()
            ->andReturn($inScope);

        $businessProcessRefData = m::mock(RefData::class);
        $businessProcessRefData->expects('getId')
            ->withNoArgs()
            ->andReturn($businessProcessId);

        $this->sut->expects('getBusinessProcess')
            ->withNoArgs()
            ->andReturn($businessProcessRefData);

        $this->assertSame(
            $expected,
            $this->sut->canBeRevivedFromWithdrawn()
        );
    }

    public static function dpCanBeRevivedFromWithdrawn(): \Iterator
    {
        yield [
            WithdrawableInterface::WITHDRAWN_REASON_UNPAID,
            true,
            RefData::BUSINESS_PROCESS_APSG,
            true,
        ];
        yield [
            WithdrawableInterface::WITHDRAWN_REASON_DECLINED,
            true,
            RefData::BUSINESS_PROCESS_APSG,
            true,
        ];
        yield [
            WithdrawableInterface::WITHDRAWN_REASON_NOTSUCCESS,
            true,
            RefData::BUSINESS_PROCESS_APSG,
            false,
        ];
        yield [
            WithdrawableInterface::WITHDRAWN_REASON_DECLINED,
            false,
            RefData::BUSINESS_PROCESS_APSG,
            false,
        ];
        yield [
            WithdrawableInterface::WITHDRAWN_REASON_DECLINED,
            true,
            RefData::BUSINESS_PROCESS_APGG,
            false,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanBeRevivedFromWithdrawnNotWithdrawn')]
    public function testCanBeRevivedFromWithdrawnNotWithdrawn(mixed $inScope, mixed $businessProcessId): void
    {
        $this->sut->setWithdrawReason(null);

        $this->sut->shouldReceive('isWithdrawn')
            ->withNoArgs()
            ->andReturn(false);

        $this->sut->expects('getInScope')
            ->withNoArgs()
            ->andReturn($inScope);

        $businessProcessRefData = m::mock(RefData::class);
        $businessProcessRefData->expects('getId')
            ->withNoArgs()
            ->andReturn($businessProcessId);

        $this->sut->expects('getBusinessProcess')
            ->withNoArgs()
            ->andReturn($businessProcessRefData);

        $this->assertFalse(
            $this->sut->canBeRevivedFromWithdrawn()
        );
    }

    public static function dpCanBeRevivedFromWithdrawnNotWithdrawn(): \Iterator
    {
        yield [true, RefData::BUSINESS_PROCESS_APGG];
        yield [false, RefData::BUSINESS_PROCESS_APSG];
        yield [true, RefData::BUSINESS_PROCESS_APGG];
        yield [false, RefData::BUSINESS_PROCESS_APSG];
    }

    public function testReviveFromWithdrawn(): void
    {
        $withdrawnStatus = m::mock(RefData::class);
        $withdrawnDate = m::mock(DateTime::class);

        $underConsiderationStatus = m::mock(RefData::class);

        $this->sut->setStatus($withdrawnStatus);
        $this->sut->setWithdrawReason(WithdrawableInterface::WITHDRAWN_REASON_DECLINED);
        $this->sut->setWithdrawnDate = $withdrawnDate;

        $this->sut->expects('canBeRevivedFromWithdrawn')
            ->withNoArgs()
            ->andReturn(true);

        $this->sut->reviveFromWithdrawn($underConsiderationStatus);

        $this->assertSame($underConsiderationStatus, $this->sut->getStatus());
        $this->assertNull($this->sut->getWithdrawReason());
        $this->assertNull($this->sut->getWithdrawnDate());
    }

    public function testReviveFromWithdrawnNoBusinessProcess(): void
    {
        $this->sut->expects()->getBusinessProcess()
            ->withNoArgs()
            ->andReturnNull();

        $this->assertFalse($this->sut->canBeRevivedFromWithdrawn());
    }

    public function testReviveFromWithdrawnException(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('Unable to revive this application from a withdrawn state');

        $this->sut->expects('canBeRevivedFromWithdrawn')
            ->withNoArgs()
            ->andReturn(false);

        $this->sut->reviveFromWithdrawn(
            m::mock(RefData::class)
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanBeRevivedFromUnsuccessful')]
    public function testCanBeRevivedFromUnsuccessful(mixed $businessProcessId, mixed $statusId, mixed $expected): void
    {
        $statusRefData = m::mock(RefData::class);
        $statusRefData->expects('getId')
            ->withNoArgs()
            ->andReturn($statusId);

        $this->sut->setStatus($statusRefData);

        $businessProcessRefData = m::mock(RefData::class);
        $businessProcessRefData->expects('getId')
            ->withNoArgs()
            ->andReturn($businessProcessId);

        $this->sut->expects('getBusinessProcess')
            ->withNoArgs()
            ->andReturn($businessProcessRefData);

        $this->assertSame(
            $expected,
            $this->sut->canBeRevivedFromUnsuccessful()
        );
    }

    public static function dpCanBeRevivedFromUnsuccessful(): \Iterator
    {
        yield [
            RefData::BUSINESS_PROCESS_APSG,
            IrhpInterface::STATUS_CANCELLED,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APSG,
            IrhpInterface::STATUS_NOT_YET_SUBMITTED,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APSG,
            IrhpInterface::STATUS_UNDER_CONSIDERATION,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APSG,
            IrhpInterface::STATUS_WITHDRAWN,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APSG,
            IrhpInterface::STATUS_AWAITING_FEE,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APSG,
            IrhpInterface::STATUS_FEE_PAID,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APSG,
            IrhpInterface::STATUS_UNSUCCESSFUL,
            true
        ];
        yield [
            RefData::BUSINESS_PROCESS_APSG,
            IrhpInterface::STATUS_ISSUING,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APSG,
            IrhpInterface::STATUS_VALID,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APSG,
            IrhpInterface::STATUS_EXPIRED,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APGG,
            IrhpInterface::STATUS_CANCELLED,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APGG,
            IrhpInterface::STATUS_NOT_YET_SUBMITTED,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APGG,
            IrhpInterface::STATUS_UNDER_CONSIDERATION,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APGG,
            IrhpInterface::STATUS_WITHDRAWN,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APGG,
            IrhpInterface::STATUS_AWAITING_FEE,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APGG,
            IrhpInterface::STATUS_FEE_PAID,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APGG,
            IrhpInterface::STATUS_UNSUCCESSFUL,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APGG,
            IrhpInterface::STATUS_ISSUING,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APGG,
            IrhpInterface::STATUS_VALID,
            false
        ];
        yield [
            RefData::BUSINESS_PROCESS_APGG,
            IrhpInterface::STATUS_EXPIRED,
            false
        ];
    }

    public function testReviveFromUnsuccessfulNoBusinessProcess(): void
    {
        $this->sut->expects()->getBusinessProcess()
            ->withNoArgs()
            ->andReturnNull();

        $this->assertFalse($this->sut->canBeRevivedFromUnsuccessful());
    }

    public function testReviveFromUnsuccessful(): void
    {
        $underConsiderationStatus = m::mock(RefData::class);

        $this->sut->setStatus(m::mock(RefData::class));
        $this->sut->expects('canBeRevivedFromUnsuccessful')
            ->withNoArgs()
            ->andReturnTrue();

        $this->sut->reviveFromUnsuccessful($underConsiderationStatus);

        $this->assertSame(
            $underConsiderationStatus,
            $this->sut->getStatus()
        );
    }

    public function testReviveFromUnsuccessfulException(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage('Unable to revive this application from an unsuccessful state');

        $this->sut->expects('canBeRevivedFromUnsuccessful')
            ->withNoArgs()
            ->andReturnFalse();

        $this->sut->reviveFromUnsuccessful(
            m::mock(RefData::class)
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('productRefMonthProvider')]
    public function testGetProductReferenceForTier(mixed $expected, mixed $validFrom, mixed $validTo, mixed $now): void
    {
        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $this->sut->addIrhpPermitApplications(new ArrayCollection([$irhpPermitApplication]));

        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()
            ->andReturn($irhpPermitStock);

        $irhpPermitStock->expects('getValidFrom')->with(true)->andReturn($validFrom);
        $irhpPermitStock->expects('getValidTo')->with(true)->andReturn($validTo);
        $this->assertSame($expected, $this->sut->getProductReferenceForTier($now));
    }

    public static function productRefMonthProvider(): \Iterator
    {
        $validFrom = new DateTime('first day of January next year');
        $validTo = new DateTime('last day of December next year');
        yield [
            FeeType::FEE_TYPE_ECMT_ISSUE_100_PRODUCT_REF,
            $validFrom,
            $validTo,
            new DateTime('first day of January next year')
        ];
        yield [
            FeeType::FEE_TYPE_ECMT_ISSUE_100_PRODUCT_REF,
            $validFrom,
            $validTo,
            new DateTime('first day of February next year')
        ];
        yield [
            FeeType::FEE_TYPE_ECMT_ISSUE_100_PRODUCT_REF,
            $validFrom,
            $validTo,
            new DateTime('first day of March next year')
        ];
        yield [
            FeeType::FEE_TYPE_ECMT_ISSUE_75_PRODUCT_REF,
            $validFrom,
            $validTo,
            new DateTime('first day of April next year')
        ];
        yield [
            FeeType::FEE_TYPE_ECMT_ISSUE_75_PRODUCT_REF,
            $validFrom,
            $validTo,
            new DateTime('first day of May next year')
        ];
        yield [
            FeeType::FEE_TYPE_ECMT_ISSUE_75_PRODUCT_REF,
            $validFrom,
            $validTo,
            new DateTime('first day of June next year')
        ];
        yield [
            FeeType::FEE_TYPE_ECMT_ISSUE_50_PRODUCT_REF,
            $validFrom,
            $validTo,
            new DateTime('first day of July next year')
        ];
        yield [
            FeeType::FEE_TYPE_ECMT_ISSUE_50_PRODUCT_REF,
            $validFrom,
            $validTo,
            new DateTime('first day of August next year')
        ];
        yield [
            FeeType::FEE_TYPE_ECMT_ISSUE_50_PRODUCT_REF,
            $validFrom,
            $validTo,
            new DateTime('first day of September next year')
        ];
        yield [
            FeeType::FEE_TYPE_ECMT_ISSUE_25_PRODUCT_REF,
            $validFrom,
            $validTo,
            new DateTime('first day of October next year')
        ];
        yield [
            FeeType::FEE_TYPE_ECMT_ISSUE_25_PRODUCT_REF,
            $validFrom,
            $validTo,
            new DateTime('first day of November next year')
        ];
        yield [
            FeeType::FEE_TYPE_ECMT_ISSUE_25_PRODUCT_REF,
            $validFrom,
            $validTo,
            new DateTime('first day of December next year')
        ];
    }

    public function testCreateAnswer(): void
    {
        $questionText = m::mock(QuestionText::class);
        $answer = $this->sut->createAnswer($questionText, $this->sut);

        $this->assertSame(
            $questionText,
            $answer->getQuestionText()
        );

        $this->assertSame(
            $this->sut,
            $answer->getIrhpApplication()
        );
    }

    public function testOnSubmitApplicationStep(): void
    {
        $this->sut->shouldReceive('resetCheckAnswersAndDeclaration')
            ->withNoArgs()
            ->once()
            ->andReturnNull();

        $this->sut->onSubmitApplicationStep();
    }

    public function testGetAdditionalQaViewData(): void
    {
        $applicationRef = 'OB12345 / 100001';

        $this->sut->expects('getApplicationRef')
            ->withNoArgs()
            ->andReturn($applicationRef);

        $applicationStep = m::mock(ApplicationStep::class);

        $expected = [
            'applicationReference' => $applicationRef
        ];

        $this->assertSame(
            $expected,
            $this->sut->getAdditionalQaViewData($applicationStep)
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsApplicationPathEnabled')]
    public function testIsApplicationPathEnabled(mixed $isEnabled): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isApplicationPathEnabled')
            ->withNoArgs()
            ->andReturn($isEnabled);

        $this->sut->setIrhpPermitType($irhpPermitType);

        $this->assertSame(
            $isEnabled,
            $this->sut->isApplicationPathEnabled()
        );
    }

    public static function dpIsApplicationPathEnabled(): \Iterator
    {
        yield [true];
        yield [false];
    }

    public function testGetRepositoryName(): void
    {
        $this->assertSame(
            'IrhpApplication',
            $this->sut->getRepositoryName()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetIrhpPermitApplicationIdForCountry')]
    public function testGetIrhpPermitApplicationIdForCountry(mixed $result, mixed $countryCode): void
    {
        $countries = [
            [
                'countryCode' => 'FR',
                'countryName' => 'France',
                'status' => SectionableInterface::SECTION_COMPLETION_NOT_STARTED,
                'irhpPermitApplication' => null
            ],
            [
                'countryCode' => 'DE',
                'countryName' => 'Germany',
                'status' => SectionableInterface::SECTION_COMPLETION_INCOMPLETE,
                'irhpPermitApplication' => 3322
            ],
            [
                'countryCode' => 'IT',
                'countryName' => 'Italy',
                'status' => SectionableInterface::SECTION_COMPLETION_COMPLETED,
                'irhpPermitApplication' => null
            ]
        ];

        $this->sut->shouldReceive('getBilateralCountriesAndStatuses')
            ->once()
            ->withNoArgs()
            ->andReturn($countries);

        $countryEntity =  m::mock(Country::class);

        $countryEntity->shouldReceive('getId')->atMost(3)->withNoArgs()->andReturn($countryCode);
        $this->assertSame($result, $this->sut->getIrhpPermitApplicationIdForCountry($countryEntity));
    }

    public static function dpGetIrhpPermitApplicationIdForCountry(): \Iterator
    {
        yield [null, 'NO'];
        yield [3322, 'DE'];
    }

    public function testGetIrhpPermitApplicationIdForCountryMissingIrhpPermitApplication(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(
            'Found irhp_permit_application instance without accompanying irhp_application_country_link'
        );

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $country = m::mock();
        $irhpPermitStock->expects('getCountry')->withNoArgs()->andReturn($country);
        $country->expects('getId')
            ->withNoArgs()
            ->andReturn('NO');

        $this->sut->setIrhpPermitApplications([$irhpPermitApplication]);

        $this->sut->getIrhpPermitApplicationIdForCountry(
            m::mock(Country::class)
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetIrhpPermitApplicationsByCountryName')]
    /**
     * @param string[] $countryDescs country description of each permit application, in the stored order
     * @param string[] $expectedCountryDescs country description of each permit application, in the expected order
     */
    public function testGetIrhpPermitApplicationsByCountryName(array $countryDescs, array $expectedCountryDescs): void
    {
        $irhpPermitApplicationsByCountryDesc = [];
        foreach (array_unique($countryDescs) as $countryDesc) {
            $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
            $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
            $irhpPermitApplication
                ->shouldReceive('getIrhpPermitWindow')
                ->withNoArgs()
                ->atLeast()->once()
                ->andReturn($irhpPermitWindow);
            $irhpPermitStock = m::mock();
            $irhpPermitWindow
                ->shouldReceive('getIrhpPermitStock')
                ->withNoArgs()
                ->atLeast()->once()
                ->andReturn($irhpPermitStock);
            $country = m::mock(Country::class);
            $irhpPermitStock->shouldReceive('getCountry')->withNoArgs()->atLeast()->once()->andReturn($country);
            $country->shouldReceive('getCountryDesc')
                ->withNoArgs()
                ->andReturn($countryDesc);
            $irhpPermitApplicationsByCountryDesc[$countryDesc] = $irhpPermitApplication;
        }

        $toIrhpPermitApplication = static fn (string $countryDesc) => $irhpPermitApplicationsByCountryDesc[$countryDesc];
        $irhpPermitApplications = new ArrayCollection(array_map($toIrhpPermitApplication, $countryDescs));
        $expected = new ArrayCollection(array_map($toIrhpPermitApplication, $expectedCountryDescs));

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->shouldReceive('isBilateral')->once()->withNoArgs()->andReturnTrue();

        $entity = $this->createNewEntity(null, null, $irhpPermitType);
        $entity->setIrhpPermitApplications($irhpPermitApplications);

        $this->assertSame($expected->getValues(), $entity->getIrhpPermitApplicationsByCountryName()->getValues());
    }

    public static function dpGetIrhpPermitApplicationsByCountryName(): array
    {
        return [
            [
                ['A', 'B', 'B', 'C'],
                ['A', 'B', 'B', 'C'],
            ],
            [
                ['C', 'B', 'B', 'A'],
                ['A', 'B', 'B', 'C'],
            ],
        ];
    }

    public function testGetIrhpPermitApplicationsByCountryNameForUnsupportedType(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(
            'Cannot get IrhpPermitApplications by country name for irhpPermitType ' . IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT
        );

        $entity = m::mock(Entity::class)->makePartial();
        $entity
            ->expects('isBilateral')->withNoArgs()
            ->andReturnFalse();
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $entity->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')->withNoArgs()
            ->andReturn(IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT);

        $entity->getIrhpPermitApplicationsByCountryName();
    }

    public function testGetIrhpPermitApplicationByCountryId(): void
    {
        $irhpPermitApplication1 = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication1->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $country = m::mock();
        $irhpPermitStock->expects('getCountry')->withNoArgs()->andReturn($country);
        $country->expects('getId')
            ->withNoArgs()
            ->andReturn(Country::ID_FRANCE);

        $irhpPermitApplication2 = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindowMock = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication2->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock);
        $irhpPermitStockMock = m::mock();
        $irhpPermitWindowMock->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStockMock);
        $countryMock = m::mock();
        $irhpPermitStockMock->expects('getCountry')->withNoArgs()->andReturn($countryMock);
        $countryMock->expects('getId')
            ->withNoArgs()
            ->andReturn(Country::ID_GERMANY);

        $irhpPermitApplications = [$irhpPermitApplication1, $irhpPermitApplication2];

        $entity = $this->createNewEntity();
        $entity->setIrhpPermitApplications($irhpPermitApplications);

        $this->assertSame(
            $entity->getIrhpPermitApplicationByCountryId(Country::ID_GERMANY),
            $irhpPermitApplication2
        );
    }

    public function testGetIrhpPermitApplicationByCountryIdNull(): void
    {
        $irhpPermitApplication1 = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication1->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $country = m::mock();
        $irhpPermitStock->expects('getCountry')->withNoArgs()->andReturn($country);
        $country->expects('getId')
            ->withNoArgs()
            ->andReturn(Country::ID_FRANCE);

        $irhpPermitApplication2 = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindowMock = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication2->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock);
        $irhpPermitStockMock = m::mock();
        $irhpPermitWindowMock->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStockMock);
        $countryMock = m::mock();
        $irhpPermitStockMock->expects('getCountry')->withNoArgs()->andReturn($countryMock);
        $countryMock->expects('getId')
            ->withNoArgs()
            ->andReturn(Country::ID_GERMANY);

        $irhpPermitApplications = [$irhpPermitApplication1, $irhpPermitApplication2];

        $entity = $this->createNewEntity();
        $entity->setIrhpPermitApplications($irhpPermitApplications);

        $this->assertNotInstanceOf(
            \Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication::class,
            $entity->getIrhpPermitApplicationByCountryId(Country::ID_BELARUS)
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetIrhpPermitApplicationByStockCountryId')]
    /**
     * @param string|null $expectedCountryId stock country id of the permit application expected back, or null for none
     */
    public function testGetIrhpPermitApplicationByStockCountryId(mixed $countryId, ?string $expectedCountryId): void
    {
        $irhpPermitApplicationsByCountryId = [];
        foreach (['FR', 'DE', 'CH'] as $stockCountryId) {
            $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
            $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
            $irhpPermitApplication
                ->shouldReceive('getIrhpPermitWindow')
                ->withNoArgs()
                ->zeroOrMoreTimes()
                ->andReturn($irhpPermitWindow);
            $irhpPermitStock = m::mock();
            $irhpPermitWindow
                ->shouldReceive('getIrhpPermitStock')
                ->withNoArgs()
                ->zeroOrMoreTimes()
                ->andReturn($irhpPermitStock);
            $country = m::mock();
            $irhpPermitStock->shouldReceive('getCountry')->withNoArgs()->zeroOrMoreTimes()->andReturn($country);
            $country->shouldReceive('getId')
                ->withNoArgs()
                ->andReturn($stockCountryId);
            $irhpPermitApplicationsByCountryId[$stockCountryId] = $irhpPermitApplication;
        }

        $entity = $this->createNewEntity();
        $entity->setIrhpPermitApplications(new ArrayCollection(array_values($irhpPermitApplicationsByCountryId)));

        $this->assertSame(
            $expectedCountryId === null ? null : $irhpPermitApplicationsByCountryId[$expectedCountryId],
            $entity->getIrhpPermitApplicationByStockCountryId($countryId)
        );
    }

    public static function dpGetIrhpPermitApplicationByStockCountryId(): array
    {
        return [
            ['FR', 'FR'],
            ['DE', 'DE'],
            ['CH', 'CH'],
            ['NO', null],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsApsg')]
    public function testIsApsg(mixed $businessProcessId, mixed $expected): void
    {
        $this->sut->expects('getBusinessProcess')
            ->withNoArgs()
            ->andReturn(isset($businessProcessId) ? new RefData($businessProcessId) : null);

        $this->assertSame(
            $expected,
            $this->sut->isApsg()
        );
    }

    public static function dpIsApsg(): \Iterator
    {
        yield [null, false];
        yield [RefData::BUSINESS_PROCESS_APG, false];
        yield [RefData::BUSINESS_PROCESS_APGG, false];
        yield [RefData::BUSINESS_PROCESS_APSG, true];
        yield [RefData::BUSINESS_PROCESS_AG, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsApgg')]
    public function testIsApgg(mixed $businessProcessId, mixed $expected): void
    {
        $this->sut->expects('getBusinessProcess')
            ->withNoArgs()
            ->andReturn(isset($businessProcessId) ? new RefData($businessProcessId) : null);

        $this->assertSame(
            $expected,
            $this->sut->isApgg()
        );
    }

    public static function dpIsApgg(): \Iterator
    {
        yield [null, false];
        yield [RefData::BUSINESS_PROCESS_APG, false];
        yield [RefData::BUSINESS_PROCESS_APGG, true];
        yield [RefData::BUSINESS_PROCESS_APSG, false];
        yield [RefData::BUSINESS_PROCESS_AG, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsOngoing')]
    public function testIsOngoing(mixed $isNotYetSubmitted, mixed $isUnderConsideration, mixed $isAwaitingFee, mixed $expected): void
    {
        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('isNotYetSubmitted')
            ->withNoArgs()
            ->andReturn($isNotYetSubmitted);
        $entity->shouldReceive('isUnderConsideration')
            ->withNoArgs()
            ->andReturn($isUnderConsideration);
        $entity->shouldReceive('isAwaitingFee')
            ->withNoArgs()
            ->andReturn($isAwaitingFee);

        $this->assertSame(
            $expected,
            $entity->isOngoing()
        );
    }

    public static function dpIsOngoing(): \Iterator
    {
        yield [false, false, false, false];
        yield [false, false, true, true];
        yield [false, true, false, true];
        yield [true, false, false, true];
    }

    public function testGetDocumentsByCategoryAndSubCategory(): void
    {
        $document2 = $this->createMockDocument(6, 8);
        $document5 = $this->createMockDocument(6, 8);

        $documentWithoutSubCategory = m::mock(Document::class);
        $category = m::mock(Category::class);
        $documentWithoutSubCategory->expects('getCategory')->withNoArgs()->andReturn($category);
        $category->expects('getId')
            ->withNoArgs()
            ->andReturn(6);
        $documentWithoutSubCategory->expects('getSubCategory')
            ->withNoArgs()
            ->andReturnNull();

        $documents = new ArrayCollection(
            [
                $this->createMockDocument(1, 2),
                $document2,
                $this->createMockDocument(3, 8),
                $documentWithoutSubCategory,
                $this->createMockDocument(6, 4),
                $document5
            ]
        );

        $this->sut->addDocuments($documents);
        $matchingDocuments = $this->sut->getDocumentsByCategoryAndSubCategory(6, 8);

        $this->assertCount(2, $matchingDocuments);
        $this->assertSame($document2, $matchingDocuments->get(0));
        $this->assertSame($document5, $matchingDocuments->get(1));
    }

    private function createMockDocument(mixed $categoryId, mixed $subCategoryId): mixed
    {
        $document = m::mock(Document::class);
        $category = m::mock(Category::class);
        $document->expects('getCategory')->withNoArgs()->andReturn($category);
        $category->expects('getId')
            ->withNoArgs()
            ->andReturn($categoryId);
        $subCategory = m::mock(SubCategory::class);
        $document->shouldReceive('getSubCategory')->withNoArgs()->zeroOrMoreTimes()->andReturn($subCategory);
        $subCategory->shouldReceive('getId')
            ->withNoArgs()
            ->andReturn($subCategoryId);

        return $document;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsUnderConsiderationOrAwaitingFeeAndAssociatedWithStock')]
    public function testIsUnderConsiderationOrAwaitingFeeAndAssociatedWithStock(
        mixed $isUnderConsideration,
        mixed $isAwaitingFee,
        bool $paramStockIsAssociatedStock,
        mixed $expected
    ): void {
        $irhpApplicationStock = m::mock(IrhpPermitStock::class);
        $paramStock = $paramStockIsAssociatedStock ? $irhpApplicationStock : m::mock(IrhpPermitStock::class);

        $this->sut->expects('isUnderConsideration')
            ->withNoArgs()
            ->andReturn($isUnderConsideration);

        $this->sut->shouldReceive('isAwaitingFee')
            ->withNoArgs()
            ->andReturn($isAwaitingFee);

        $this->sut->shouldReceive('getAssociatedStock')
            ->withNoArgs()
            ->andReturn($irhpApplicationStock);

        $this->assertSame(
            $expected,
            $this->sut->isUnderConsiderationOrAwaitingFeeAndAssociatedWithStock($paramStock)
        );
    }

    public static function dpIsUnderConsiderationOrAwaitingFeeAndAssociatedWithStock(): \Iterator
    {
        yield [false, false, false, false];
        yield [true, false, false, false];
        yield [false, true, false, false];
        yield [false, false, true, false];
        yield [true, false, true, true];
        yield [false, true, true, true];
    }

    public function testUpdateCorCertificateNumber(): void
    {
        $corCertificateNumber = 'UKCR43/01234';

        $this->sut->updateCorCertificateNumber($corCertificateNumber);

        $this->assertSame(
            $corCertificateNumber,
            $this->sut->getCorCertificateNumber()
        );
    }
}
