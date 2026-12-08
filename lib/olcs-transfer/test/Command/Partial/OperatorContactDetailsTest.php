<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Partial;

use Dvsa\Olcs\Transfer\Command\Partial\OperatorContactDetails;

/**
 * Operator Contact Details Partial test
 */
final class OperatorContactDetailsTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'id' => 69,
            'version' => 1,
            'emailAddress' => 'foo@bar.com',
            'address' => ['address details'],
            'phoneContacts' => [
                ['phoneNumber' => 1],
                ['phoneNumber' => 2],
            ]
        ];

        $command = OperatorContactDetails::create($data);

        $this->assertSame(69, $command->getId());
        $this->assertSame(1, $command->getVersion());
        $this->assertSame('foo@bar.com', $command->getEmailAddress());
        $this->assertSame(['address details'], $command->getAddress());
        $this->assertSame(
            [
                ['phoneNumber' => 1],
                ['phoneNumber' => 2],
            ],
            $command->getPhoneContacts()
        );
    }
}
