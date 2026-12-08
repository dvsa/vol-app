<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Transaction;

use Dvsa\Olcs\Transfer\Command\Transaction\CompleteTransaction;

/**
 * Complete Transaction test
 */
final class CompleteTransactionTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'reference' => 'OLCS-1234-ABCD',
            'paymentMethod' => 'fpm_card_online',
            'cpmsData' => ['foo' => 'bar'],
            'submitApplicationId' => 69,
        ];

        $command = CompleteTransaction::create($data);

        $this->assertSame('OLCS-1234-ABCD', $command->getReference());
        $this->assertSame('fpm_card_online', $command->getPaymentMethod());
        $this->assertSame(['foo' => 'bar'], $command->getCpmsData());
        $this->assertSame(69, $command->getSubmitApplicationId());
    }
}
