<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Assertion\User;

use Dvsa\Olcs\Api\Assertion\User\ManageUserSelfserve as Sut;
use Dvsa\Olcs\Api\Entity\User\Permission;
use Dvsa\Olcs\Api\Entity\User\User;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use LmcRbacMvc\Service\AuthorizationService;
use Dvsa\Olcs\Api\Entity\ContactDetails\ContactDetails;
use Dvsa\Olcs\Api\Entity\Bus\LocalAuthority;

/**
 * Check whether the current user can manage a user via selfserve
 */
final class ManageUserSelfserveTest extends MockeryTestCase
{
    private Sut $sut;

    private AuthorizationService&m\MockInterface $auth;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = new Sut();
        $this->auth = m::mock(AuthorizationService::class);
    }

    public function testAssertWithoutContext(): void
    {
        $this->assertSame(true, $this->sut->assert($this->auth));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('getAssertForPartnerDataProvider')]
    public function testAssertForPartner(
        mixed $isGranted,
        mixed $currentUserType,
        mixed $currentUserEntityId,
        mixed $userType,
        mixed $userEntityId,
        mixed $expected
    ): void {
        $currentUser = m::mock(User::class);
        $currentUser->shouldReceive('getUserType')->withNoArgs()->andReturn($currentUserType);
        $partnerContactDetails = m::mock(ContactDetails::class);
        $currentUser
            ->shouldReceive('getPartnerContactDetails')
            ->withNoArgs()
            ->zeroOrMoreTimes()
            ->andReturn($partnerContactDetails);
        $partnerContactDetails->shouldReceive('getId')->withNoArgs()->andReturn($currentUserEntityId);

        $user = m::mock(User::class);
        $user->shouldReceive('getUserType')->withNoArgs()->andReturn($userType);
        $partnerContactDetailsMock = m::mock(ContactDetails::class);
        $user
            ->shouldReceive('getPartnerContactDetails')
            ->withNoArgs()
            ->zeroOrMoreTimes()
            ->andReturn($partnerContactDetailsMock);
        $partnerContactDetailsMock->shouldReceive('getId')->withNoArgs()->andReturn($userEntityId);

        $identity = m::mock();
        $this->auth->expects('getIdentity')->withNoArgs()->andReturn($identity);
        $identity->expects('getUser')->withNoArgs()->andReturn($currentUser);

        $this->auth->shouldReceive('isGranted')
            ->once()
            ->with(Permission::PARTNER_ADMIN)
            ->andReturn($isGranted);

        $this->assertSame($expected, $this->sut->assert($this->auth, $user));
    }

    public static function getAssertForPartnerDataProvider(): \Iterator
    {
        yield [true, User::USER_TYPE_PARTNER, 123, User::USER_TYPE_PARTNER, 123, true];
        yield [true, User::USER_TYPE_PARTNER, 123, User::USER_TYPE_PARTNER, 1, false];
        yield [true, User::USER_TYPE_LOCAL_AUTHORITY, 123, User::USER_TYPE_PARTNER, 123, false];
        yield [false, User::USER_TYPE_PARTNER, 123, User::USER_TYPE_PARTNER, 123, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('getAssertForLocalAuthorityDataProvider')]
    public function testAssertForLocalAuthority(
        mixed $isGranted,
        mixed $currentUserType,
        mixed $currentUserEntityId,
        mixed $userType,
        mixed $userEntityId,
        mixed $expected
    ): void {
        $currentUser = m::mock(User::class);
        $currentUser->shouldReceive('getUserType')->withNoArgs()->andReturn($currentUserType);
        $localAuthority = m::mock(LocalAuthority::class);
        $currentUser->shouldReceive('getLocalAuthority')->withNoArgs()->zeroOrMoreTimes()->andReturn($localAuthority);
        $localAuthority->shouldReceive('getId')->withNoArgs()->andReturn($currentUserEntityId);

        $user = m::mock(User::class);
        $user->shouldReceive('getUserType')->withNoArgs()->andReturn($userType);
        $localAuthorityMock = m::mock(LocalAuthority::class);
        $user->shouldReceive('getLocalAuthority')->withNoArgs()->zeroOrMoreTimes()->andReturn($localAuthorityMock);
        $localAuthorityMock->shouldReceive('getId')->withNoArgs()->andReturn($userEntityId);

        $identity = m::mock();
        $this->auth->expects('getIdentity')->withNoArgs()->andReturn($identity);
        $identity->expects('getUser')->withNoArgs()->andReturn($currentUser);

        $this->auth->shouldReceive('isGranted')
            ->once()
            ->with(Permission::LOCAL_AUTHORITY_ADMIN)
            ->andReturn($isGranted);

        $this->assertSame($expected, $this->sut->assert($this->auth, $user));
    }

    public static function getAssertForLocalAuthorityDataProvider(): \Iterator
    {
        yield [true, User::USER_TYPE_LOCAL_AUTHORITY, 123, User::USER_TYPE_LOCAL_AUTHORITY, 123, true];
        yield [true, User::USER_TYPE_LOCAL_AUTHORITY, 123, User::USER_TYPE_LOCAL_AUTHORITY, 1, false];
        yield [true, User::USER_TYPE_PARTNER, 123, User::USER_TYPE_LOCAL_AUTHORITY, 123, false];
        yield [false, User::USER_TYPE_LOCAL_AUTHORITY, 123, User::USER_TYPE_LOCAL_AUTHORITY, 123, false];
    }

    public function testAssertForOperatorTm(): void
    {
        $user = m::mock(User::class);
        $user->expects('getUserType')->withNoArgs()->andReturn(User::USER_TYPE_OPERATOR);

        $this->auth->expects('isGranted')->with(Permission::OPERATOR_ADMIN)->andReturnFalse();
        $this->auth->expects('isGranted')->with(Permission::OPERATOR_TC)->andReturnFalse();

        $this->assertFalse($this->sut->assert($this->auth, $user));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanRead')]
    public function testAssertForOperatorAdmin(bool $canRead): void
    {
        $user = m::mock(User::class);
        $user->expects('getUserType')->withNoArgs()->andReturn(User::USER_TYPE_OPERATOR);

        $this->auth->expects('isGranted')->with(Permission::OPERATOR_ADMIN)->andReturnTrue();

        $this->auth->expects('isGranted')
            ->with(Permission::CAN_READ_USER_SELFSERVE, $user)
            ->andReturn($canRead);

        $this->assertSame($canRead, $this->sut->assert($this->auth, $user));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCanRead')]
    public function testAssertForOperatorTc(bool $canRead): void
    {
        $user = m::mock(User::class);
        $user->expects('getUserType')->withNoArgs()->andReturn(User::USER_TYPE_OPERATOR);

        $this->auth->expects('isGranted')->with(Permission::OPERATOR_ADMIN)->andReturnFalse();
        $this->auth->expects('isGranted')->with(Permission::OPERATOR_TC)->andReturnTrue();

        $this->auth->expects('isGranted')
            ->with(Permission::CAN_READ_USER_SELFSERVE, $user)
            ->andReturn($canRead);

        $this->assertSame($canRead, $this->sut->assert($this->auth, $user));
    }

    public static function dpCanRead(): \Iterator
    {
        yield [true];
        yield [false];
    }

    public function testAssertForInternal(): void
    {
        $user = m::mock(User::class);
        $user->expects('getUserType')->withNoArgs()->andReturn(User::USER_TYPE_INTERNAL);

        $this->assertFalse($this->sut->assert($this->auth, $user));
    }
}
