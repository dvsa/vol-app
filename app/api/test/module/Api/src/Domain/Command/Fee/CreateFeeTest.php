<?php

declare(strict_types=1);

/**
 * Create Fee Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\Command\Fee;

use Dvsa\Olcs\Api\Domain\Command\Fee\CreateFee;
use Dvsa\Olcs\Api\Entity\Fee\Fee;

/**
 * Create Fee Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class CreateFeeTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'foo' => 'bar',
            'application' => 111,
            'licence' => 222,
            'task' => 333,
            'amount' => '5.50',
            'invoicedDate' => '2015-01-01',
            'feeType' => 444,
            'description' => 'Some fee',
            'busReg' => 555,
            'irfoGvPermit' => 1,
            'irfoPsvAuth' => 2,
            'irfoFeeExempt' => 'Y',
            'waiveReason' => 'testing',
            'quantity' => 2,
            'irhpApplication' => 34,
            'irhpPermitApplication' => 48,
        ];

        $command = CreateFee::create($data);

        $this->assertSame(111, $command->getApplication());
        $this->assertSame(222, $command->getLicence());
        $this->assertSame(333, $command->getTask());
        $this->assertSame('5.50', $command->getAmount());
        $this->assertSame('2015-01-01', $command->getInvoicedDate());
        $this->assertSame(444, $command->getFeeType());
        $this->assertSame('Some fee', $command->getDescription());
        $this->assertSame(Fee::STATUS_OUTSTANDING, $command->getFeeStatus());
        $this->assertSame(555, $command->getBusReg());
        $this->assertSame(1, $command->getIrfoGvPermit());
        $this->assertSame(2, $command->getIrfoPsvAuth());
        $this->assertSame('Y', $command->getIrfoFeeExempt());
        $this->assertSame('testing', $command->getWaiveReason());
        $this->assertSame(2, $command->getQuantity());
        $this->assertSame(34, $command->getIrhpApplication());
        $this->assertSame(48, $command->getIrhpPermitApplication());
        $this->assertEquals(
            [
                'application' => 111,
                'licence' => 222,
                'task' => 333,
                'amount' => '5.50',
                'invoicedDate' => '2015-01-01',
                'feeType' => 444,
                'description' => 'Some fee',
                'feeStatus' => Fee::STATUS_OUTSTANDING,
                'busReg' => 555,
                'irfoGvPermit' => 1,
                'irfoPsvAuth' => 2,
                'irfoFeeExempt' => 'Y',
                'waiveReason' => 'testing',
                'quantity' => 2,
                'irhpApplication' => 34,
                'irhpPermitApplication' => 48,
            ],
            $command->getArrayCopy()
        );

        $command->exchangeArray(['feeStatus' => 'SomeOtherStatus']);

        $this->assertSame('SomeOtherStatus', $command->getFeeStatus());
    }
}
