<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Auth\Adapter\Stub;

use Dvsa\Contracts\Auth\ResourceOwnerInterface;
use Dvsa\Olcs\Auth\Adapter\IdentityProviderAdapterInterface;
use Dvsa\Olcs\Transfer\Result\Auth\ChangeExpiredPasswordResult;
use Dvsa\Olcs\Transfer\Result\Auth\ChangePasswordResult;
use Dvsa\Olcs\Transfer\Result\Auth\DeleteUserResult;
use Laminas\Authentication\Adapter\AbstractAdapter;
use Laminas\Authentication\Result;
use LogicException;

/**
 * A concrete adapter for the one factory branch that constructs the configured class itself.
 *
 * That branch does `new $adapterClass($adapterConfig)`, so it needs a real class taking the
 * adapter config array — an interface name cannot stand in for it.
 *
 * @see \Dvsa\Olcs\Auth\Adapter\ValidatableAdapterFactory
 */
final class ValidatableAdapterStub extends AbstractAdapter implements IdentityProviderAdapterInterface
{
    public function __construct(public readonly array $config = [])
    {
    }

    #[\Override]
    public function authenticate(): Result
    {
        return new Result(Result::SUCCESS, $this->identity);
    }

    #[\Override]
    public function changePassword(string $identifier, string $previousPassword, string $newPassword): ChangePasswordResult
    {
        throw new LogicException(__METHOD__ . ' is not used');
    }

    #[\Override]
    public function resetPassword(string $identifier, string $newPassword, bool $permanent = true): bool
    {
        throw new LogicException(__METHOD__ . ' is not used');
    }

    #[\Override]
    public function register(string $identifier, string $password, string $email, array $attributes = []): void
    {
        throw new LogicException(__METHOD__ . ' is not used');
    }

    #[\Override]
    public function registerIfNotPresent(string $identifier, string $password, string $email, array $attributes = []): bool
    {
        throw new LogicException(__METHOD__ . ' is not used');
    }

    #[\Override]
    public function changeExpiredPassword(string $newPassword, string $challengeToken, string $username): ChangeExpiredPasswordResult
    {
        throw new LogicException(__METHOD__ . ' is not used');
    }

    #[\Override]
    public function refreshToken(string $refreshToken, string $identifier): Result
    {
        throw new LogicException(__METHOD__ . ' is not used');
    }

    #[\Override]
    public function changeAttribute(string $identifier, string $key, string $value): void
    {
        throw new LogicException(__METHOD__ . ' is not used');
    }

    #[\Override]
    public function deleteUser(string $identifier): DeleteUserResult
    {
        throw new LogicException(__METHOD__ . ' is not used');
    }

    #[\Override]
    public function disableUser(string $identifier): void
    {
        throw new LogicException(__METHOD__ . ' is not used');
    }

    #[\Override]
    public function enableUser(string $identifier): void
    {
        throw new LogicException(__METHOD__ . ' is not used');
    }

    #[\Override]
    public function getUserByIdentifier(string $identifier): ResourceOwnerInterface
    {
        throw new LogicException(__METHOD__ . ' is not used');
    }

    #[\Override]
    public function doesUserExist(string $identifier): bool
    {
        throw new LogicException(__METHOD__ . ' is not used');
    }
}
