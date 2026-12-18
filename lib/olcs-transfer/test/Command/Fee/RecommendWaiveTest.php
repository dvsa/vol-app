<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Fee;

use Dvsa\Olcs\Transfer\Command\Fee\RecommendWaive;

/**
 * Recommend Waive test
 */
final class RecommendWaiveTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 111,
            'version' => 1,
            'waiveReason' => 'foo',
        ];

        $command = RecommendWaive::create($data);

        $this->assertSame(111, $command->getId());
        $this->assertSame(1, $command->getVersion());
        $this->assertSame('foo', $command->getWaiveReason());
    }
}
