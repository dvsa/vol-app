<?php

declare(strict_types=1);

/**
 * Refund Fee Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Fee;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Domain\Command\Fee\CancelFee as CancelFeeCmd;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\CommandHandler\Fee\RefundFee;
use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Api\Domain\Util\DateTime\DateTime;
use Dvsa\Olcs\Api\Entity\Fee\Fee as FeeEntity;
use Dvsa\Olcs\Api\Entity\Fee\FeeTransaction as FeeTransactionEntity;
use Dvsa\Olcs\Api\Entity\Fee\FeeType;
use Dvsa\Olcs\Api\Entity\Fee\Transaction as TransactionEntity;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Service\CpmsHelperInterface as CpmsHelper;
use Dvsa\Olcs\Transfer\Command\Fee\RefundFee as Cmd;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;
use LmcRbacMvc\Service\AuthorizationService;
use Dvsa\Olcs\Api\Entity\User\User;

/**
 * Refund Fee Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */
final class RefundFeeTest extends AbstractCommandHandlerTestCase
{
    private CpmsHelper&m\MockInterface $mockCpmsService;

    public function setUp(): void
    {
        $this->mockCpmsService = m::mock(CpmsHelper::class);
        $this->mockedSmServices = [
            'CpmsHelperService' => $this->mockCpmsService,
            AuthorizationService::class => m::mock(AuthorizationService::class)->makePartial(),
            'config' => [],
        ];

        $this->sut = new RefundFee();
        $this->mockRepo('Fee', Repository\Fee::class);

        /** @var UserEntity $mockUser */
        $mockUser = m::mock(User::class)
            ->shouldReceive('getLoginId')->withNoArgs()
            ->andReturn('bob')
            ->getMock();

        $identity = m::mock();
        $this->mockedSmServices[AuthorizationService::class]
            ->shouldReceive('getIdentity')
            ->withNoArgs()
            ->zeroOrMoreTimes()
            ->andReturn($identity);
        $identity->shouldReceive('getUser')->withNoArgs()
            ->andReturn($mockUser);

        parent::setUp();
    }

    #[\Override]
    protected function initReferences(): void
    {
        $this->refData = [
            TransactionEntity::TYPE_REFUND,
            TransactionEntity::STATUS_COMPLETE,
            FeeEntity::METHOD_REFUND,
        ];

        $this->references = [
            FeeEntity::class => [
                69 => m::mock(FeeEntity::class),
            ],
            FeeTransactionEntity::class => [
                101 => m::mock(FeeTransactionEntity::class),
                102 => m::mock(FeeTransactionEntity::class),
                103 => m::mock(FeeTransactionEntity::class),
            ],
        ];

        parent::initReferences();
    }

    public function testHandleCommand(): void
    {
        $now = new DateTime();

        // set up data
        $feeId = 69;

        $data = [
            'id' => $feeId,
            'customerReference' => 'foo',
            'customerName' => 'bar',
            'address' => 'cake'
        ];

        $ft1 = $this->mapReference(FeeTransactionEntity::class, 101);
        $transactionMock = m::mock(TransactionEntity::class);
        $ft1->expects('getTransaction')->withNoArgs()->andReturn($transactionMock);
        $transactionMock->expects('getReference')->withNoArgs()
            ->andReturn('payment_ref_1');
        $ft1
            ->expects('getAmount')->withNoArgs()
            ->andReturn('10.00');

        $ft2 = $this->mapReference(FeeTransactionEntity::class, 102);
        $transactionMock2 = m::mock(TransactionEntity::class);
        $ft2->expects('getTransaction')->withNoArgs()->andReturn($transactionMock2);
        $transactionMock2->expects('getReference')->withNoArgs()
            ->andReturn('payment_ref_2');
        $ft2
            ->expects('getAmount')->withNoArgs()
            ->andReturn('5.00');

        $ft3 = $this->mapReference(FeeTransactionEntity::class, 103);
        $transactionMock3 = m::mock(TransactionEntity::class);
        $ft3->expects('getTransaction')->withNoArgs()->andReturn($transactionMock3);
        $transactionMock3->expects('getReference')->withNoArgs()
            ->andReturn('payment_ref_3');

        $fee = $this->mapReference(FeeEntity::class, $feeId);
        $fee->setFeeTransactions(new ArrayCollection([$ft1, $ft2, $ft3]));
        $fee->expects('getFeeTransactionsForRefund')->withNoArgs()
            ->andReturn(new ArrayCollection([$ft1, $ft2, $ft3]));
        $feeType = m::mock(FeeType::class);
        $fee->expects('getFeeType')->withNoArgs()->andReturn($feeType);
        $feeType->expects('getFeeType')->withNoArgs()->andReturn(new RefData(FeeType::FEE_TYPE_GRANT));

        $command = Cmd::create($data);

        // expectations
        $this->repoMap['Fee']
            ->shouldReceive('fetchUsingId')
            ->once()
            ->with($command)
            ->andReturn($fee);

        $this->mockCpmsService
            ->shouldAllowMockingMethod('refundFee')->shouldReceive('refundFee')
            ->once()
            ->with(
                $fee,
                [
                    'customer_name' => 'bar',
                    'customer_reference' => 'foo',
                    'customer_address' => 'cake'
                ]
            )
            ->andReturn(
                [
                    'payment_ref_1' => 'refund_ref_1',
                    'payment_ref_2' => 'refund_ref_2',
                    // 'payment_ref_3 NOT refunded
                ]
            );

        $this->repoMap['Fee']
            ->shouldReceive('save')
            ->once()
            ->with($fee)
            ->andReturnNull();

        $this->expectedSideEffect(
            CancelFeeCmd::class,
            ['id' => $feeId],
            new Result()->addMessage('fee cancelled')
        );

        // assertions
        $result = $this->sut->handleCommand($command);

        $expected = [
            'id' => [
                'transaction' => null, // not bothered what this is
            ],
            'messages' => [
                'Refund transaction created',
                'fee cancelled',
            ]
        ];

        $this->assertSame($expected, $result->toArray());

        $this->assertSame(5, $fee->getFeeTransactions()->count()); // payment_ref_3 not refunded

        $this->assertSame($ft1, $fee->getFeeTransactions()->get(3)->getReversedFeeTransaction());
        $this->assertEquals('-10.00', $fee->getFeeTransactions()->get(3)->getAmount());

        $this->assertSame($ft2, $fee->getFeeTransactions()->get(4)->getReversedFeeTransaction());
        $this->assertEquals('-5.00', $fee->getFeeTransactions()->get(4)->getAmount());

        $transaction = $fee->getFeeTransactions()->get(3)->getTransaction();
        $this->assertSame($transaction, $fee->getFeeTransactions()->get(4)->getTransaction());

        $this->assertSame($this->mapRefData(TransactionEntity::TYPE_REFUND), $transaction->getType());
        $this->assertSame($this->mapRefData(TransactionEntity::STATUS_COMPLETE), $transaction->getStatus());
        $this->assertSame($this->mapRefData(FeeEntity::METHOD_REFUND), $transaction->getPaymentMethod());
        $this->assertSame(
            'Non over payment refund refund_ref_1, refund_ref_2',
            $transaction->getComment()
        );
        $this->assertEquals($now, $transaction->getCompletedDate());
        $this->assertSame('bob', $transaction->getProcessedByUser()->getLoginId());
        $this->assertNull($transaction->getReference());
    }

    public function testHandleCommandCpmsResponseException(): void
    {
        $feeId = 69;

        $command = Cmd::create(
            ['id' => $feeId, 'customerReference' => null, 'customerName' => null, 'address' => null]
        );

        $fee = $this->mapReference(FeeEntity::class, $feeId);

        // expectations
        $this->repoMap['Fee']
            ->shouldReceive('fetchUsingId')
            ->once()
            ->with($command)
            ->andReturn($fee);

        $this->mockCpmsService
            ->shouldAllowMockingMethod('refundFee')->shouldReceive('refundFee')
            ->once()
            ->with($fee, [])
            ->andThrow(new \Dvsa\Olcs\Api\Service\CpmsResponseException('ohnoes'));

        $this->expectException(\Dvsa\Olcs\Api\Domain\Exception\RuntimeException::class);

        $this->sut->handleCommand($command);
    }

    public function testHandleCommandCpmsServiceException(): void
    {
        $feeId = 69;

        $command = Cmd::create(
            ['id' => $feeId, 'customerReference' => null, 'customerName' => null, 'address' => null]
        );

        $fee = $this->mapReference(FeeEntity::class, $feeId);

        // expectations
        $this->repoMap['Fee']
            ->shouldReceive('fetchUsingId')
            ->once()
            ->with($command)
            ->andReturn($fee);

        $this->mockCpmsService
            ->shouldAllowMockingMethod('refundFee')->shouldReceive('refundFee')
            ->once()
            ->with($fee, [])
            ->andThrow(new \Dvsa\Olcs\Api\Service\CpmsV2HelperServiceException('error'));

        $this->expectException(\Dvsa\Olcs\Api\Domain\Exception\RuntimeException::class);

        $this->sut->handleCommand($command);
    }
}
