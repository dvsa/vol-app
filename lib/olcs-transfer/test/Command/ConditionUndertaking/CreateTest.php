<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\ConditionUndertaking;

use Dvsa\Olcs\Transfer\Command\ConditionUndertaking\Create;

/**
 * Create test
 */
final class CreateTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'type' => 'cdt_con',
            'conditionCategory' => 'cu_cat_env',
            'notes' => 'notes',
            'fulfilled' => 'Y',
            'attachedTo' => 'cat_lic',
            'operatingCentre' => 1,
        ];

        $command = Create::create($data);

        $this->assertSame('cdt_con', $command->getType());
        $this->assertSame('cu_cat_env', $command->getConditionCategory());
        $this->assertSame('notes', $command->getNotes());
        $this->assertSame('Y', $command->getFulfilled());
        $this->assertSame('cat_lic', $command->getAttachedTo());
        $this->assertSame(1, $command->getOperatingCentre());
    }
}
