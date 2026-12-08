<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Fee;

use Dvsa\Olcs\Transfer\Command\Fee\CreateFee;

/**
 * Create Fee test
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
            'quantity' => 3,
            'irhpApplication' => 27,
            'irhpPermitApplication' => 440,
        ];

        $command = CreateFee::create($data);

        $this->assertSame(111, $command->getApplication());
        $this->assertSame(222, $command->getLicence());
        $this->assertSame(333, $command->getTask());
        $this->assertSame('5.50', $command->getAmount());
        $this->assertSame('2015-01-01', $command->getInvoicedDate());
        $this->assertSame(444, $command->getFeeType());
        $this->assertSame('Some fee', $command->getDescription());
        $this->assertSame('lfs_ot', $command->getFeeStatus());
        $this->assertSame(555, $command->getBusReg());
        $this->assertSame(1, $command->getIrfoGvPermit());
        $this->assertSame(2, $command->getIrfoPsvAuth());
        $this->assertSame(3, $command->getQuantity());
        $this->assertSame(27, $command->getIrhpApplication());
        $this->assertSame(440, $command->getIrhpPermitApplication());

        $this->assertEquals(
            [
                'application' => 111,
                'licence' => 222,
                'task' => 333,
                'amount' => '5.50',
                'invoicedDate' => '2015-01-01',
                'feeType' => 444,
                'description' => 'Some fee',
                'feeStatus' => 'lfs_ot',
                'busReg' => 555,
                'irfoGvPermit' => 1,
                'irfoPsvAuth' => 2,
                'quantity' => 3,
                'irhpApplication' => 27,
                'irhpPermitApplication' => 440,
            ],
            $command->getArrayCopy()
        );

        $command->exchangeArray(['feeStatus' => 'SomeOtherStatus']);

        $this->assertSame('SomeOtherStatus', $command->getFeeStatus());
    }
}
