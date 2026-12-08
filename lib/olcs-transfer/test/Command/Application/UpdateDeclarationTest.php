<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Application;

use Dvsa\Olcs\Transfer\Command\Application\UpdateDeclaration;

/**
 * Update Business Type test
 */
final class UpdateDeclarationTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 111,
            'version' => 222,
            'declarationConfirmation' => 'Y',
            'interimRequested' => 'N',
            'interimReason' => 'foobar',
            'signatureType' => 'sig_physical_signature',
        ];

        $command = UpdateDeclaration::create($data);

        $this->assertSame(111, $command->getId());
        $this->assertSame(222, $command->getVersion());
        $this->assertSame('Y', $command->getDeclarationConfirmation());
        $this->assertSame('N', $command->getInterimRequested());
        $this->assertSame('foobar', $command->getInterimReason());
        $this->assertSame('sig_physical_signature', $command->getSignatureType());
    }
}
