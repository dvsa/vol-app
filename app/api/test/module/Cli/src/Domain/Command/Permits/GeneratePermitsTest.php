<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Cli\Domain\Command\Permits;

use Dvsa\Olcs\Cli\Domain\Command\Permits\GeneratePermits;

/**
 * Generate permits test
 *
 */
final class GeneratePermitsTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $sut = GeneratePermits::create(
            [
                'ids' => [1, 2, 3],
                'user' => 456,
            ]
        );

        $this->assertSame([1, 2, 3], $sut->getIds());
        $this->assertSame(456, $sut->getUser());
        $this->assertSame([
            'ids' => [1, 2, 3],
            'user' => 456,
        ], $sut->getArrayCopy());
    }
}
