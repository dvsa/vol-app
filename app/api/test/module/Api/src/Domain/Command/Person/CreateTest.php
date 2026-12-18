<?php

declare(strict_types=1);

/**
 * Create Person
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\Command\Person;

use Dvsa\Olcs\Api\Domain\Command\Person\Create;

/**
 * Create Person
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class CreateTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $command = Create::create(
            [
                'firstName' => 'fn',
                'lastName' => 'ln',
                'title' => 'mr',
                'birthDate' => '2015-01-01',
                'birthPlace' => 'bp'
            ]
        );

        $this->assertSame('fn', $command->getFirstName());
        $this->assertSame('ln', $command->getLastName());
        $this->assertSame('mr', $command->getTitle());
        $this->assertSame('2015-01-01', $command->getBirthDate());
        $this->assertSame('bp', $command->getBirthPlace());
    }
}
