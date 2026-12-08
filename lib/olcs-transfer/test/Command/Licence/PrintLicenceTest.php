<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Licence;

use Dvsa\Olcs\Transfer\Command\Licence\PrintLicence;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Command\Licence\PrintLicence::class)]
final class PrintLicenceTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 111
        ];

        $command = PrintLicence::create($data);

        $this->assertSame(111, $command->getId());
        $this->assertSame(true, $command->getDispatch());
    }

    public function testStructureDispatch(): void
    {
        $data = [
            'id' => 111,
            'dispatch' => false
        ];

        $command = PrintLicence::create($data);

        $this->assertSame(111, $command->getId());
        $this->assertSame(false, $command->getDispatch());
    }
}
