<?php

declare(strict_types=1);

/**
 * Process Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\Command\ContinuationDetail;

use Dvsa\Olcs\Api\Domain\Command\ContinuationDetail\Process;

/**
 * Process Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class ProcessTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $command = Process::create(
            [
                'id' => 1,
                'user' => 2
            ]
        );

        $this->assertSame(1, $command->getId());
        $this->assertSame(2, $command->getUser());
    }
}
