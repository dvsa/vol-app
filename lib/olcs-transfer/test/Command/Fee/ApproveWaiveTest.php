<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Fee;

use Dvsa\Olcs\Transfer\Command\Fee\ApproveWaive;

/**
 * Approve Waive test
 */
final class ApproveWaiveTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 111,
            'version' => 1,
            'waiveReason' => 'foo',
        ];

        $command = ApproveWaive::create($data);

        $this->assertSame(111, $command->getId());
        $this->assertSame(1, $command->getVersion());
        $this->assertSame('foo', $command->getWaiveReason());
    }
}
