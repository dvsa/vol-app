<?php

declare(strict_types=1);

/**
 * Update Person
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\Command\Person;

use Dvsa\Olcs\Api\Domain\Command\Person\UpdateFull;

/**
 * Update Person
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class UpdateFullTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $command = UpdateFull::create(
            [
                'id' => 1,
                'version' => 2,
                'firstName' => 'fn',
                'lastName' => 'ln',
                'title' => 'mr',
                'birthDate' => '2015-01-01',
                'birthPlace' => 'bp'
            ]
        );

        $this->assertSame(1, $command->getId());
        $this->assertSame(2, $command->getVersion());
        $this->assertSame('fn', $command->getFirstName());
        $this->assertSame('ln', $command->getLastName());
        $this->assertSame('mr', $command->getTitle());
        $this->assertSame('2015-01-01', $command->getBirthDate());
        $this->assertSame('bp', $command->getBirthPlace());
    }
}
