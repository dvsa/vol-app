<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\ConditionUndertaking;

use Dvsa\Olcs\Transfer\Command\ConditionUndertaking\Update;

/**
 * Update test
 */
final class UpdateTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 1,
            'version' => 2,
            'type' => 'cdt_con',
            'conditionCategory' => 'cu_cat_env',
            'notes' => 'notes',
            'fulfilled' => 'Y',
            'attachedTo' => 'cat_lic',
            'operatingCentre' => 1,
        ];

        $command = Update::create($data);

        $this->assertSame(1, $command->getId());
        $this->assertSame(2, $command->getVersion());
        $this->assertSame('cdt_con', $command->getType());
        $this->assertSame('cu_cat_env', $command->getConditionCategory());
        $this->assertSame('notes', $command->getNotes());
        $this->assertSame('Y', $command->getFulfilled());
        $this->assertSame('cat_lic', $command->getAttachedTo());
        $this->assertSame(1, $command->getOperatingCentre());
    }
}
