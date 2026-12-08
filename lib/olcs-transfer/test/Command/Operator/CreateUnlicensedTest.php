<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Operator;

use Dvsa\Olcs\Transfer\Command\Operator\CreateUnlicensed as Cmd;

/**
 * Create Unlicensed Operator command test
 */
final class CreateUnlicensedTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'name' => 'Foo Ltd.',
            'operatorType' => 'lcat_psv',
            'trafficArea' => 'B',
            'contactDetails' => ['foo'],
            'isExempt' => 'Y'
        ];

        $command = Cmd::create($data);

        $this->assertSame('Foo Ltd.', $command->getName());
        $this->assertSame('lcat_psv', $command->getOperatorType());
        $this->assertSame('B', $command->getTrafficArea());
        $this->assertSame(['foo'], $command->getContactDetails());
        $this->assertSame('Y', $command->getIsExempt());
    }
}
