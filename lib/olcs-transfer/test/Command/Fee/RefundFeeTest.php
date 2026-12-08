<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Fee;

use Dvsa\Olcs\Transfer\Command\Fee\RefundFee;

/**
 * Refund fee test
 */
final class RefundFeeTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 1,
            'customerReference' => 'foo',
            'customerName' => 'bar',
            'address' => 'cake'
        ];

        $command = RefundFee::create($data);

        $this->assertSame(1, $command->getId());
        $this->assertSame('foo', $command->getCustomerReference());
        $this->assertSame('bar', $command->getCustomerName());
        $this->assertSame('cake', $command->getAddress());
    }
}
