<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Messaging\Conversation;

use PHPUnit\Framework\TestCase;

class CloseTest extends TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 111,
        ];

        $command = \Dvsa\Olcs\Transfer\Command\Messaging\Conversation\Close::create($data);

        $this->assertEquals(111, $command->getId());
    }
}
