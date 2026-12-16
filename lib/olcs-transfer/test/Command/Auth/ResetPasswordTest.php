<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Auth;

use Dvsa\Olcs\Transfer\Command\Auth\ResetPassword;

/**
 * @see ResetPassword
 */
final class ResetPasswordTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $password = 'password';
        $username = 'username';
        $realm = 'realm';
        $confirmationId = 'confirmation id';
        $tokenId = 'token id';

        $data = [
            'password' => $password,
            'username' => $username,
            'realm' => $realm,
            'confirmationId' => $confirmationId,
            'tokenId' => $tokenId,
        ];

        $command = ResetPassword::create($data);

        $this->assertSame($password, $command->getPassword());
        $this->assertSame($username, $command->getUsername());
        $this->assertSame($realm, $command->getRealm());
        $this->assertSame($confirmationId, $command->getConfirmationId());
        $this->assertSame($tokenId, $command->getTokenId());
    }
}
