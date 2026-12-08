<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\Transaction;

use Dvsa\Olcs\Transfer\Query\Transaction\TransactionByReference;

/**
 * Transaction by reference Test
 */
final class TransactionByReferenceTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $query = TransactionByReference::create(['reference' => 'OLCS-1234-ABCD', 'foo' => 'bar']);

        $this->assertEquals('OLCS-1234-ABCD', $query->getReference());
    }
}
