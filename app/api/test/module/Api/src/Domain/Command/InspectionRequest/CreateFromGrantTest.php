<?php

declare(strict_types=1);

/**
 * Create From Grant Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\Command\InspectionRequest;

use Dvsa\Olcs\Api\Domain\Command\InspectionRequest\CreateFromGrant;
use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Transfer\Command\CommandInterface;

/**
 * Create From Grant Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class CreateFromGrantTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $command = CreateFromGrant::create(
            [
                'application' => 1,
                'duePeriod' => 2,
                'caseworkerNotes' => 'notes',
            ]
        );

        $this->assertSame(1, $command->getApplication());
        $this->assertSame(2, $command->getDuePeriod());
        $this->assertSame('notes', $command->getCaseworkerNotes());
    }
}
