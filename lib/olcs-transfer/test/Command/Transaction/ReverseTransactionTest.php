<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Transaction;

use Dvsa\Olcs\Transfer\Command\Transaction\ReverseTransaction;

/**
 * Reverse transaction test
 */
final class ReverseTransactionTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 1,
            'reason' => 'foo',
            'customerReference' => 'bar',
            'customerName' => 'cake',
            'address' => 'baz',
        ];

        $command = ReverseTransaction::create($data);

        $this->assertSame(1, $command->getId());
        $this->assertSame('foo', $command->getReason());
        $this->assertSame('bar', $command->getCustomerReference());
        $this->assertSame('cake', $command->getCustomerName());
        $this->assertSame('baz', $command->getAddress());
    }
}
