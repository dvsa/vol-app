<?php

declare(strict_types=1);

/**
 * Update Transport Managers Status Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\Command\ApplicationCompletion;

use Dvsa\Olcs\Api\Domain\Command\ApplicationCompletion\UpdateTransportManagersStatus;

/**
 * Update Transport Managers Status Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class UpdateTransportManagersStatusTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $command = UpdateTransportManagersStatus::create(['id' => 111, 'foo' => 'bar']);

        $this->assertSame(111, $command->getId());
        $this->assertSame(['id' => 111], $command->getArrayCopy());
    }
}
