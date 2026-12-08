<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Auth;

use Dvsa\Olcs\Transfer\Command\Auth\ForgotPassword;

/**
 * @see ForgotPassword
 */
final class ForgotPasswordTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $username = 'username';
        $realm = 'realm';

        $data = [
            'username' => $username,
            'realm' => $realm,
        ];

        $command = ForgotPassword::create($data);

        $this->assertSame($username, $command->getUsername());
        $this->assertSame($realm, $command->getRealm());
    }
}
