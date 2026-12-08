<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Fee;

use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Domain\QueryHandler\Fee\Fee as QueryHandler;
use Dvsa\Olcs\Api\Domain\QueryHandler\Result;
use Dvsa\Olcs\Api\Domain\Repository\Fee as FeeRepo;
use Dvsa\Olcs\Api\Entity\Fee\Fee as FeeEntity;
use Dvsa\Olcs\Api\Entity\Fee\FeeTransaction as FeeTransactionEntity;
use Dvsa\Olcs\Api\Entity\Fee\FeeType as FeeTypeEntity;
use Dvsa\Olcs\Api\Entity\Fee\Transaction as TransactionEntity;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Transfer\Query\Fee\Fee as Qry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Licence\Licence;

/**
 * Fee Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */
final class FeeTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new QueryHandler();
        $this->mockRepo('Fee', FeeRepo::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $query = Qry::create(['id' => 69]);

        $mockFee = m::mock(FeeEntity::class);

        $this->repoMap['Fee']
            ->shouldReceive('disableSoftDeleteable')->withNoArgs()
            ->once()
            ->andReturnNull()
            ->shouldReceive('fetchUsingId')
            ->with($query)
            ->once()
            ->andReturn($mockFee);

        $mockFee
            ->shouldReceive('allowEdit')->withNoArgs()
            ->once()
            ->andReturn(true)
            ->shouldReceive('getLatestPaymentRef')->withNoArgs()
            ->once()
            ->andReturn('TestReceiptNo')
            ->shouldReceive('getPaymentMethod')->withNoArgs()
            ->once()
            ->andReturn('TestPaymentMethod')
            ->shouldReceive('getProcessedBy')->withNoArgs()
            ->once()
            ->andReturn('TestProcessedBy')
            ->shouldReceive('getPayer')->withNoArgs()
            ->once()
            ->andReturn('TestPayer')
            ->shouldReceive('getSlipNo')->withNoArgs()
            ->once()
            ->andReturn('TestSlipNo')
            ->shouldReceive('getChequePoNumber')->withNoArgs()
            ->once()
            ->andReturn('TestChequePoNumber')
            ->shouldReceive('getWaiveReason')->withNoArgs()
            ->once()
            ->andReturn('TestWaiveReason')
            ->shouldReceive('getOutstandingAmount')->withNoArgs()
            ->once()
            ->andReturn('TestOutstanding')
            ->shouldReceive('getCustomerReference')->withNoArgs()
            ->once()
            ->andReturn(111)
            ->shouldReceive('getOutstandingWaiveTransaction')->withNoArgs()->once()
            ->andReturn(null)
            ->shouldReceive('canRefund')->withNoArgs()
            ->once()
            ->andReturn(true)
            ->shouldReceive('getLicence')->withNoArgs()
            ->andReturn(
                m::mock(Licence::class)
                    ->shouldReceive('getExpiryDate')->withNoArgs()
                    ->andReturn('2017-01-01')
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $created = new DateTime('2015-10-29');
        $completed = new DateTime('2015-10-30');
        $status = new RefData(TransactionEntity::STATUS_COMPLETE);
        $ft1 = $this->getMockFeeTransaction(5, $created, $completed, $status, '10.00', 'Payment', 'Cash');
        $ft2 = $this->getMockFeeTransaction(6, $created, $completed, $status, '20.00', 'Payment', 'Cash');
        $ft3 = $this->getMockFeeTransaction(7, $created, $completed, $status, '-10.00', 'Refund', 'Refund');
        $ft4 = $this->getMockFeeTransaction(
            8,
            $created,
            $completed,
            $status,
            '-20.00',
            null,
            null,
            $ft3->getTransaction()
        );
        $ft5 = m::mock(FeeTransactionEntity::class)
            ->expects('getTransaction')->withNoArgs()
            ->andReturn(
                m::mock(TransactionEntity::class)
                    ->expects('getId')->withNoArgs()
                    ->andReturn(9)
                    ->shouldReceive('isOutstanding')->withNoArgs()->once()
                    ->andReturn(true)
                    ->shouldReceive('isWaive')->withNoArgs()->once()
                    ->andReturn(true)
                    ->getMock()
            )
            ->getMock();

        $mockFee
            ->expects('getFeeTransactions')->withNoArgs()
            ->andReturn(new ArrayCollection([$ft1, $ft2, $ft3, $ft4, $ft5]));

        $mockFee
            ->expects('getFeeType')->withNoArgs()
            ->andReturn(
                m::mock(FeeTypeEntity::class)
                    ->shouldReceive('getVatRate')->withNoArgs()->twice()
                    ->andReturn('20.00')
                    ->shouldReceive('getVatCode')->withNoArgs()->once()
                    ->andReturn('S')
                    ->getMock()
            );

        $result = $this->sut->handleQuery($query);

        $this->assertInstanceOf(Result::class, $result);

        $mockFee
            ->shouldReceive('serialize')
            ->once()->andReturn(['id' => 69]);

        $expected = [
            'id' => '69',
            'allowEdit' => true,
            'receiptNo' => 'TestReceiptNo',
            'paymentMethod' => 'TestPaymentMethod',
            'processedBy' => 'TestProcessedBy',
            'payer' => 'TestPayer',
            'slipNo' => 'TestSlipNo',
            'chequePoNumber' => 'TestChequePoNumber',
            'waiveReason' => 'TestWaiveReason',
            'outstanding' => 'TestOutstanding',
            'hasOutstandingWaiveTransaction' => false,
            'canRefund' => true,
            'displayTransactions' => [
                5 => [
                    'transactionId' => 5,
                    'type' => 'Payment',
                    'createdOn' => $created,
                    'completedDate' => $completed,
                    'method' => 'Cash DISPLAY_AMOUNT',
                    'processedBy' => 'someuser',
                    'amount' => '10.00',
                    'status' => $status,
                    'migratedFromOlbs' => false,
                ],
                6 => [
                    'transactionId' => 6,
                    'type' => 'Payment',
                    'createdOn' => $created,
                    'completedDate' => $completed,
                    'method' => 'Cash DISPLAY_AMOUNT',
                    'processedBy' => 'someuser',
                    'amount' => '20.00',
                    'status' => $status,
                    'migratedFromOlbs' => false,
                ],
                // multiple feeTransaction records with the same transaction id
                // should group for display, summing the amounts
                7 => [
                    'transactionId' => 7,
                    'type' => 'Refund',
                    'createdOn' => $created,
                    'completedDate' => $completed,
                    'method' => 'Refund DISPLAY_AMOUNT',
                    'processedBy' => 'someuser',
                    'amount' => '-30.00',
                    'status' => $status,
                    'migratedFromOlbs' => false,
                ],
            ],
            'vatInfo' => '20% (S)',
            'licenceExpiryDate' => '2017-01-01',
            'customerReference' => 111,
        ];

        $this->assertEquals($expected, $result->serialize());
    }

    /**
     * Helper method to get a mock FeeTransaction record
     *
     * @param int               $id transaction id
     * @param DateTime          $created
     * @param DateTime          $completed
     * @param RefData           $status
     * @param string            $amount
     * @param string            $type (description)
     * @param string            $method (description)
     * @param TransactionEntity $transaction optional transaction reference
     *
     * @return m\Mock (FeeTransactionEntity)
     */
    private function getMockFeeTransaction(
        mixed $id,
        mixed $created,
        mixed $completed,
        mixed $status,
        mixed $amount,
        mixed $type,
        mixed $method,
        mixed $transaction = null
    ): m\MockInterface {
        if (is_null($transaction)) {
            $transaction = m::mock(TransactionEntity::class);
            $transaction
                ->expects('isMigrated')->withNoArgs()
                ->andReturn(false)
                ->shouldReceive('getId')->withNoArgs()
                ->andReturn($id)
                ->shouldReceive('isOutstanding')->withNoArgs()
                ->andReturn(false)
                ->shouldReceive('getCreatedOn')->withNoArgs()->once()
                ->andReturn($created)
                ->shouldReceive('getCompletedDate')->withNoArgs()->once()
                ->andReturn($completed)
                ->shouldReceive('getStatus')->withNoArgs()->once()
                ->andReturn($status);
            $typeMock = m::mock(RefData::class);
            $transaction->expects('getType')->withNoArgs()->andReturn($typeMock);
            $typeMock->expects('getDescription')->withNoArgs()
                ->andReturn($type);
            $paymentMethod = m::mock(RefData::class);
            $transaction->shouldReceive('getPaymentMethod')->withNoArgs()->twice()->andReturn($paymentMethod);
            $paymentMethod->expects('getDescription')->withNoArgs()
                ->andReturn($method);
            $transaction
                ->expects('getProcessedByFullName')->withNoArgs()
                ->andReturn('someuser');
            $transaction
                ->expects('getDisplayAmount')->withNoArgs()
                ->andReturn('DISPLAY_AMOUNT');
        }

        $feeTransaction = m::mock(FeeTransactionEntity::class)
            ->shouldReceive('getTransaction')->withNoArgs()
            ->andReturn($transaction)
            ->shouldReceive('getAmount')->withNoArgs()->once()
            ->andReturn($amount)
            ->getMock();

        return $feeTransaction;
    }
}
