<?php

declare(strict_types=1);

namespace Dvsa\Olcs\Auth\Adapter;

use Dvsa\Contracts\Auth\Exceptions\ClientException;
use Dvsa\Contracts\Auth\ResourceOwnerInterface;
use Dvsa\Olcs\Auth\Exception\ResetPasswordException;
use Dvsa\Olcs\Transfer\Result\Auth\ChangeExpiredPasswordResult;
use Dvsa\Olcs\Transfer\Result\Auth\ChangePasswordResult;
use Dvsa\Olcs\Transfer\Result\Auth\DeleteUserResult;
use Laminas\Authentication\Adapter\ValidatableAdapterInterface;
use Laminas\Authentication\Result;

/**
 * The user account operations the API needs from whichever identity provider the auth config picks.
 */
interface IdentityProviderAdapterInterface extends ValidatableAdapterInterface
{
    public function changePassword(string $identifier, string $previousPassword, string $newPassword): ChangePasswordResult;

    /**
     * @param bool $permanent false sets a temporary password the user must change when they next sign in
     *
     * @throws ResetPasswordException
     */
    public function resetPassword(string $identifier, string $newPassword, bool $permanent = true): bool;

    /**
     * @throws ClientException
     */
    public function register(string $identifier, string $password, string $email, array $attributes = []): void;

    /**
     * @throws ClientException
     */
    public function registerIfNotPresent(string $identifier, string $password, string $email, array $attributes = []): bool;

    public function changeExpiredPassword(string $newPassword, string $challengeToken, string $username): ChangeExpiredPasswordResult;

    public function refreshToken(string $refreshToken, string $identifier): Result;

    /**
     * @throws ClientException
     */
    public function changeAttribute(string $identifier, string $key, string $value): void;

    public function deleteUser(string $identifier): DeleteUserResult;

    /**
     * @throws ClientException
     */
    public function disableUser(string $identifier): void;

    /**
     * @throws ClientException
     */
    public function enableUser(string $identifier): void;

    /**
     * @throws ClientException
     */
    public function getUserByIdentifier(string $identifier): ResourceOwnerInterface;

    /**
     * @throws ClientException
     */
    public function doesUserExist(string $identifier): bool;
}
