<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Processing\Note;

use PHPUnit\Framework\TestCase as TestCase;
use Dvsa\Olcs\Transfer\Command\Processing\Note\Create;

/**
 * Create test
 */
final class CreateTest extends TestCase
{
    public function testStructure(): void
    {
        $data = [
            'foo' => 'bar',
            'application' => 1,
            'busReg' => 2,
            'case' => 3,
            'licence' => 4,
            'organisation' => 5,
            'transportManager' => 6,
            'irhpApplication' => 7,
            'comment' => 'Some text',
            'priority' => 'Y',
        ];

        $command = Create::create($data);

        $this->assertSame(1, $command->getApplication());
        $this->assertSame(2, $command->getBusReg());
        $this->assertSame(3, $command->getCase());
        $this->assertSame(4, $command->getLicence());
        $this->assertSame(5, $command->getOrganisation());
        $this->assertSame(6, $command->getTransportManager());
        $this->assertSame(7, $command->getIrhpApplication());
        $this->assertSame('Some text', $command->getComment());
        $this->assertSame('Y', $command->getPriority());

        $this->assertEquals(
            [
                'application' => 1,
                'busReg' => 2,
                'case' => 3,
                'licence' => 4,
                'organisation' => 5,
                'transportManager' => 6,
                'irhpApplication' => 7,
                'comment' => 'Some text',
                'priority' => 'Y',
            ],
            $command->getArrayCopy()
        );
    }
}
