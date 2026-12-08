<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Assertion\User;

use Dvsa\Olcs\Api\Assertion\User\ReadUserSelfserve as Sut;
use Dvsa\Olcs\Api\Entity\Organisation\OrganisationUser;
use Dvsa\Olcs\Api\Entity\User\User;
use Doctrine\Common\Collections\ArrayCollection;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use LmcRbacMvc\Service\AuthorizationService;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;

/**
 * Read User Selfserve Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ReadUserSelfserveTest extends MockeryTestCase
{
    private Sut $sut;

    private AuthorizationService&m\MockInterface $auth;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = new Sut();
        $this->auth = m::mock(AuthorizationService::class);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('getAssertForOperatorDataProvider')]
    public function testAssertForOperator(
        mixed $currentUserType,
        mixed $currentUserEntityId,
        mixed $userType,
        mixed $userEntityId,
        mixed $expected
    ): void {
        $currentUserOrgUser = m::mock(OrganisationUser::class);
        $organisation = m::mock(Organisation::class);
        $currentUserOrgUser->expects('getOrganisation')->withNoArgs()->andReturn($organisation);
        $organisation->expects('getId')->withNoArgs()->andReturn($currentUserEntityId);

        $currentUser = m::mock(User::class)->makePartial();
        $currentUser->shouldReceive('getOrganisationUsers')
            ->withNoArgs()->twice()->andReturn(new ArrayCollection([$currentUserOrgUser]));

        $userOrgUser = m::mock(OrganisationUser::class);
        $organisationMock = m::mock(Organisation::class);
        $userOrgUser->expects('getOrganisation')->withNoArgs()->andReturn($organisationMock);
        $organisationMock->expects('getId')->withNoArgs()->andReturn($userEntityId);

        $user = m::mock(User::class)->makePartial();
        $user->shouldReceive('getOrganisationUsers')
            ->withNoArgs()->twice()->andReturn(new ArrayCollection([$userOrgUser]));

        $identity = m::mock();
        $this->auth->expects('getIdentity')->withNoArgs()->andReturn($identity);
        $identity->expects('getUser')->withNoArgs()->andReturn($currentUser);

        $this->assertSame($expected, $this->sut->assert($this->auth, $user));
    }

    public static function getAssertForOperatorDataProvider(): \Iterator
    {
        // operator manages operator
        yield [User::USER_TYPE_OPERATOR, 123, User::USER_TYPE_OPERATOR, 123, true];
        yield [User::USER_TYPE_OPERATOR, 123, User::USER_TYPE_OPERATOR, 1, false];
        // operator manages TM
        yield [User::USER_TYPE_OPERATOR, 123, User::USER_TYPE_TRANSPORT_MANAGER, 123, true];
        yield [User::USER_TYPE_OPERATOR, 123, User::USER_TYPE_TRANSPORT_MANAGER, 1, false];
    }
}
