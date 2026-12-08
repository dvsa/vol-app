<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\ContinuationDetail;

use Dvsa\Olcs\Transfer\Command\ContinuationDetail\UpdateFinances;

/**
 * UpdateFinancesTest
 */
final class UpdateFinancesTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 1,
            'version' => 2,
            'averageBalanceAmount' => '-123.33',
            'hasOverdraft' => 'Y',
            'overdraftAmount' => '234.45',
            'hasOtherFinances' => 'Y',
            'otherFinancesAmount' => '345.12',
            'otherFinancesDetails' => 'FOO',
            'hasFactoring' => 'FOO',
            'factoringAmount' => '98',
        ];

        $command = UpdateFinances::create($data);

        $this->assertSame(1, $command->getId());
        $this->assertSame(2, $command->getVersion());
        $this->assertSame($data['averageBalanceAmount'], $command->getAverageBalanceAmount());
        $this->assertSame($data['hasOverdraft'], $command->getHasOverdraft());
        $this->assertSame($data['overdraftAmount'], $command->getOverdraftAmount());
        $this->assertSame($data['hasOtherFinances'], $command->getHasOtherFinances());
        $this->assertSame($data['otherFinancesAmount'], $command->getOtherFinancesAmount());
        $this->assertSame($data['otherFinancesDetails'], $command->getOtherFinancesDetails());
        $this->assertSame($data['hasFactoring'], $command->getHasFactoring());
        $this->assertSame($data['factoringAmount'], $command->getFactoringAmount());
    }
}
