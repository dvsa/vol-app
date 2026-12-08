<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Messaging;

use PHPUnit\Framework\TestCase;

final class EnableFileUploadTest extends TestCase
{
    public function testStructure(): void
    {
        $data = [
            'organisation' => 111,
        ];

        $command = \Dvsa\Olcs\Transfer\Command\Messaging\EnableFileUpload::create($data);

        $this->assertSame(111, $command->getOrganisation());
    }
}
