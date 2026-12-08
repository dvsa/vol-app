<?php

declare(strict_types=1);

namespace OlcsTest\Controller;

use Common\Rbac\User;
use Common\RefData;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Controller\IndexController;
use LmcRbacMvc\Service\AuthorizationService;

/**
 * Class Index Controller Test
 */
final class IndexControllerTest extends MockeryTestCase
{
    /** @var IndexController|\Mockery\MockInterface  */
    protected $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = m::mock(IndexController::class)
            ->makePartial();
    }

    public function testIndexLogin(): void
    {
        $currentUser = m::mock(AuthorizationService::class);
        $this->sut->shouldAllowMockingMethod('currentUser')->expects('currentUser')->withNoArgs()->andReturn($currentUser);
        $currentUser->shouldReceive('getIdentity')->withNoArgs()
            ->once()
            ->andReturnNull();

        $redirect = m::mock();
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->shouldReceive('toRoute')
            ->with('auth/login/GET')
            ->once()
            ->andReturn('REDIRECT');

        $this->assertSame('REDIRECT', $this->sut->indexAction());
    }

    public function testIndexLoginAnon(): void
    {
        $mockIdentity = new User();
        $mockIdentity->setUserType(User::USER_TYPE_ANON);

        $currentUser = m::mock(AuthorizationService::class);
        $this->sut->shouldAllowMockingMethod('currentUser')->expects('currentUser')->withNoArgs()->andReturn($currentUser);
        $currentUser->shouldReceive('getIdentity')->withNoArgs()
            ->once()
            ->andReturn($mockIdentity);

        $redirect = m::mock();
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->shouldReceive('toRoute')
            ->with('auth/login/GET')
            ->once()
            ->andReturn('REDIRECT');

        $this->assertSame('REDIRECT', $this->sut->indexAction());
    }

    public function testIndexLoginNotIdentified(): void
    {
        $mockIdentity = new User();
        $mockIdentity->setUserType(User::USER_TYPE_NOT_IDENTIFIED);

        $currentUser = m::mock(AuthorizationService::class);
        $this->sut->shouldAllowMockingMethod('currentUser')->expects('currentUser')->withNoArgs()->andReturn($currentUser);
        $currentUser->shouldReceive('getIdentity')->withNoArgs()
            ->once()
            ->andReturn($mockIdentity);

        $this->expectException(\Exception::class);

        $this->sut->indexAction();
    }

    public function testIndexDashboard(): void
    {
        $mockIdentity = new User();
        $mockIdentity->setUserType(User::USER_TYPE_OPERATOR);
        $mockIdentity->setUserData(['eligibleForPrompt' => false]);

        $currentUser = m::mock(AuthorizationService::class);
        $this->sut->shouldAllowMockingMethod('currentUser')->expects('currentUser')->withNoArgs()->andReturn($currentUser);
        $currentUser->shouldReceive('getIdentity')->withNoArgs()
            ->once()
            ->andReturn($mockIdentity);

        $this->sut->shouldAllowMockingMethod('isGranted')->expects('isGranted')
            ->with(RefData::PERMISSION_SELFSERVE_DASHBOARD)
            ->andReturn(true);

        $redirect = m::mock();
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->shouldReceive('toRoute')
            ->with('dashboard', [], ['code' => 303])
            ->once()
            ->andReturn('REDIRECT');

        $this->assertSame('REDIRECT', $this->sut->indexAction());
    }

    public function testIndexPrompt(): void
    {
        $mockIdentity = new User();
        $mockIdentity->setUserType(User::USER_TYPE_OPERATOR);
        $mockIdentity->setUserData(['eligibleForPrompt' => true]);

        $currentUser = m::mock(AuthorizationService::class);
        $this->sut->shouldAllowMockingMethod('currentUser')->expects('currentUser')->withNoArgs()->andReturn($currentUser);
        $currentUser->shouldReceive('getIdentity')->withNoArgs()
            ->once()
            ->andReturn($mockIdentity);

        $this->sut->shouldAllowMockingMethod('isGranted')->expects('isGranted')
            ->with(RefData::PERMISSION_SELFSERVE_DASHBOARD)
            ->andReturn(true);

        $redirect = m::mock();
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->shouldReceive('toRoute')
            ->with('prompt', [], ['code' => 303])
            ->once()
            ->andReturn('REDIRECT');

        $this->assertSame('REDIRECT', $this->sut->indexAction());
    }

    public function testIndexBusReg(): void
    {
        $mockIdentity = new User();
        $mockIdentity->setUserType(User::USER_TYPE_LOCAL_AUTHORITY);

        $currentUser = m::mock(AuthorizationService::class);
        $this->sut->shouldAllowMockingMethod('currentUser')->expects('currentUser')->withNoArgs()->andReturn($currentUser);
        $currentUser->shouldReceive('getIdentity')->withNoArgs()
            ->once()
            ->andReturn($mockIdentity);

        $this->sut->shouldAllowMockingMethod('isGranted')->expects('isGranted')
            ->with(RefData::PERMISSION_SELFSERVE_DASHBOARD)
            ->andReturn(false);

        $redirect = m::mock();
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->shouldReceive('toRoute')
            ->with('busreg-registrations', [], ['code' => 303])
            ->once()
            ->andReturn('REDIRECT');

        $this->assertSame('REDIRECT', $this->sut->indexAction());
    }

    public function testIndexSearch(): void
    {
        $mockIdentity = new User();
        $mockIdentity->setUserType(User::USER_TYPE_OPERATOR);

        $currentUser = m::mock(AuthorizationService::class);
        $this->sut->shouldAllowMockingMethod('currentUser')->expects('currentUser')->withNoArgs()->andReturn($currentUser);
        $currentUser->shouldReceive('getIdentity')->withNoArgs()
            ->once()
            ->andReturn($mockIdentity);

        $this->sut->shouldAllowMockingMethod('isGranted')->expects('isGranted')
            ->with(RefData::PERMISSION_SELFSERVE_DASHBOARD)
            ->andReturn(false);

        $redirect = m::mock();
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->shouldReceive('toRoute')
            ->with('search')
            ->once()
            ->andReturn('REDIRECT');

        $this->assertSame('REDIRECT', $this->sut->indexAction());
    }
}
