<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Organisation;

use Dvsa\Olcs\Transfer\Command\Organisation\UpdateBusinessType;

/**
 * Update Business Type test
 */
final class UpdateBusinessTypeTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 111,
            'application' => 222,
            'licence' => 333,
            'variation' => 444,
            'version' => 1,
            'businessType' => 'org_t_rc',
            'foo' => 'bar'
        ];

        $command = UpdateBusinessType::create($data);

        $this->assertSame(111, $command->getId());
        $this->assertSame(222, $command->getApplication());
        $this->assertSame(333, $command->getLicence());
        $this->assertSame(444, $command->getVariation());
        $this->assertSame(1, $command->getVersion());
        $this->assertSame('org_t_rc', $command->getBusinessType());
    }
}
