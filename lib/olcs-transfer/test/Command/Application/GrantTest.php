<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Application;

use Dvsa\Olcs\Transfer\Command\Application\Grant;

/**
 * Grant test
 */
final class GrantTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 111,
            'shouldCreateInspectionRequest' => false,
            'dueDate' => 3,
            'notes' => 'foo',
        ];

        $command = Grant::create($data);

        $this->assertEquals(111, $command->getId());
        $this->assertFalse($command->getShouldCreateInspectionRequest());
        $this->assertEquals(3, $command->getDueDate());
        $this->assertEquals('foo', $command->getNotes());
    }
}
