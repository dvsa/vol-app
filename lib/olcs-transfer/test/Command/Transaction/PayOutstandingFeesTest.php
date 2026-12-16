<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Transaction;

use Dvsa\Olcs\Transfer\Command\Transaction\PayOutstandingFees;

/**
 * Pay Outstanding Fees test
 */
final class PayOutstandingFeesTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'feeIds' => [1, 2],
            'organisationId' => 69,
            'applicationId' => 99,
            'irhpApplication' => 8,
            'cpmsRedirectUrl' => 'http://olcs-selfserve/foo',
            'paymentMethod' => 'fpm_card_online',
            'received' => '1234.56',
            'receiptDate' => '2015-06-18',
            'payer' => 'Dan',
            'slipNo' => '1234',
            'chequeNo' => '2345',
            'chequeDate' => '2015-06-17',
            'poNo' => '3456',
            'customerReference' => 'foo',
            'customerName' => 'bar',
            'address' => 'cake',
            'shouldResolveOnly' => true,
        ];

        $command = PayOutstandingFees::create($data);

        $this->assertSame([1, 2], $command->getFeeIds());
        $this->assertSame(69, $command->getOrganisationId());
        $this->assertSame(99, $command->getApplicationId());
        $this->assertSame(8, $command->getIrhpApplication());
        $this->assertSame('http://olcs-selfserve/foo', $command->getCpmsRedirectUrl());
        $this->assertSame('fpm_card_online', $command->getPaymentMethod());
        $this->assertSame('1234.56', $command->getReceived());
        $this->assertSame('2015-06-18', $command->getReceiptDate());
        $this->assertSame('Dan', $command->getPayer());
        $this->assertSame('1234', $command->getSlipNo());
        $this->assertSame('2345', $command->getChequeNo());
        $this->assertSame('2015-06-17', $command->getChequeDate());
        $this->assertSame('3456', $command->getPoNo());
        $this->assertSame('foo', $command->getCustomerReference());
        $this->assertSame('bar', $command->getCustomerName());
        $this->assertSame('cake', $command->getAddress());
        $this->assertTrue($command->getShouldResovleOnly());
    }
}
