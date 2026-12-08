<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\IrhpApplication;

use Dvsa\Olcs\Transfer\Command\IrhpApplication\Create;

/**
 * Create test
 *
 * @author Andy Newton <andy@vitri.ltd>
 */
final class CreateTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'irhpPermitType' => 2,
            'licence' => 7,
            'irhpPermitStock' => 3
        ];

        $command = Create::create($data);

        $this->assertSame($data['irhpPermitType'], $command->getIrhpPermitType());
        $this->assertSame($data['licence'], $command->getLicence());
        $this->assertSame($data['irhpPermitStock'], $command->getIrhpPermitStock());
    }
}
