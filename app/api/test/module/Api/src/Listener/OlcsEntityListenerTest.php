<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Listener;

use Doctrine\ORM\Event\LifecycleEventArgs;
use Dvsa\Olcs\Api\Entity;
use Dvsa\Olcs\Api\Listener\OlcsEntityListener;
use Dvsa\OlcsTest\Api\Listener\Stub\EntityStub;
use Psr\Container\ContainerInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use LmcRbacMvc\Service\AuthorizationService;
use Dvsa\Olcs\Api\Domain\Repository\User as UserRepo;
use Dvsa\Olcs\Api\Rbac\IdentityProviderInterface;
use Dvsa\Olcs\Api\Entity\User\User as UserEntity;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\UnitOfWork;
use Doctrine\ORM\Mapping\ClassMetadata;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Listener\OlcsEntityListener::class)]
final class OlcsEntityListenerTest extends MockeryTestCase
{
    /** @var  OlcsEntityListener */
    private $sut;
    private AuthorizationService&m\MockInterface $mockAuth;

    private EntityManager&m\MockInterface $mockEm;
    private UnitOfWork&m\MockInterface $mockUow;
    private ClassMetadata&m\MockInterface $mockMeta;
    private UserRepo&m\MockInterface $mockUserRepo;
    private m\MockInterface $mockRepoManager;
    private IdentityProviderInterface&m\MockInterface $mockIdentityProvider;

    #[\Override]
    public function setUp(): void
    {
        $this->mockMeta = m::mock(\Doctrine\ORM\Mapping\ClassMetadata::class);
        $this->mockUow = m::mock(\Doctrine\ORM\UnitOfWork::class);

        $this->mockEm = m::mock(\Doctrine\ORM\EntityManager::class);
        $this->mockEm->shouldReceive('getUnitOfWork')->withNoArgs()->atMost(1)->andReturn($this->mockUow);

        $this->mockAuth = m::mock(AuthorizationService::class);

        $this->mockUserRepo = m::mock(\Dvsa\Olcs\Api\Domain\Repository\User::class);

        $this->mockRepoManager = m::mock();
        $this->mockRepoManager->shouldReceive('get')
            ->with('User')
            ->andReturn($this->mockUserRepo);

        $this->mockIdentityProvider = m::mock(IdentityProviderInterface::class);

        $mockSl = m::mock(ContainerInterface::class);
        $mockSl
            ->shouldReceive('get')
            ->andReturnUsing(
                function (string $key) {
                    $map = [
                        AuthorizationService::class => $this->mockAuth,
                        'RepositoryServiceManager' => $this->mockRepoManager,
                        IdentityProviderInterface::class => $this->mockIdentityProvider
                    ];

                    return $map[$key];
                }
            );

        $this->sut = new OlcsEntityListener()->__invoke($mockSl, OlcsEntityListener::class);
    }

    public function testGetSubscribedEvents(): void
    {
        $this->assertSame(['preSoftDelete'], $this->sut->getSubscribedEvents());
    }

    public function testUpdateFieldMethodNotExists(): void
    {
        $mockEntity = m::mock();

        $identity = m::mock();
        $this->mockAuth->expects('getIdentity')->withNoArgs()->andReturn($identity);
        $identity->expects('getUser')->withNoArgs()->andReturn(m::mock());

        $this->mockMeta
            ->shouldReceive('getReflectionProperty')->never();

        $this->mockEm
            ->shouldReceive('getClassMetadata')->once()->andReturn($this->mockMeta)
            ->shouldReceive('persist')->never();

        $this->mockUow
            ->shouldReceive('scheduleExtraUpdate')->never();

        $this->mockIdentityProvider
            ->shouldReceive('getMasqueradedAsSystemUser')->withNoArgs()
            ->andReturn(false)
            ->once()
            ->getMock();

        //  call
        $lifecycleEvent = new \Doctrine\Persistence\Event\LifecycleEventArgs($mockEntity, $this->mockEm);
        $this->sut->preSoftDelete($lifecycleEvent);
    }

    public function testUpdateFieldNotNotify(): void
    {
        $mockEntity = m::mock(Entity\Note\Note::class);

        $identity = m::mock();
        $this->mockAuth->expects('getIdentity')->withNoArgs()->andReturn($identity);
        $identity->expects('getUser')->withNoArgs()->andReturn(m::mock());

        $mockProperty = m::mock(\ReflectionProperty::class)
            ->shouldReceive('getValue')->once()->with($mockEntity)->andReturn('unit_OldVal')
            ->shouldReceive('setValue')->once()->with($mockEntity, null)->andReturnNull()
            ->getMock();

        $this->mockMeta
            ->shouldReceive('getReflectionProperty')->with('lastModifiedBy')->once()->andReturn($mockProperty)
            ->shouldReceive('hasAssociation')->with('lastModifiedBy')->once()->andReturn(false);

        $this->mockEm
            ->shouldReceive('getClassMetadata')->once()->andReturn($this->mockMeta)
            ->shouldReceive('persist')->never();

        $this->mockUow
            ->shouldReceive('propertyChanged')->never()
            ->shouldReceive('scheduleExtraUpdate')->once()->andReturnNull();

        $this->mockIdentityProvider
            ->shouldReceive('getMasqueradedAsSystemUser')->withNoArgs()
            ->andReturn(false)
            ->once()
            ->getMock();

        //  call
        $lifecycleEvent = new \Doctrine\Persistence\Event\LifecycleEventArgs($mockEntity, $this->mockEm);
        $this->sut->preSoftDelete($lifecycleEvent);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestModifiedBy')]
    public function testModifiedBy(mixed $currentUser, mixed $expect): void
    {
        $mockEntity = new EntityStub();

        $identity = m::mock();
        $this->mockAuth->expects('getIdentity')->withNoArgs()->andReturn($identity);
        $identity->expects('getUser')->withNoArgs()->andReturn($currentUser);

        $field = 'lastModifiedBy';
        $oldValue = 'unit_OldVal';

        $mockPropery = m::mock(\ReflectionProperty::class)
            ->shouldReceive('getValue')->once()->with($mockEntity)->andReturn($oldValue)
            ->shouldReceive('setValue')->once()->with($mockEntity, $expect)->andReturnNull()
            ->getMock();

        $this->mockMeta
            ->shouldReceive('getReflectionProperty')->once()->with($field)->andReturn($mockPropery)
            ->shouldReceive('hasAssociation')->once()->with($field)->andReturn(true);

        $this->mockEm
            ->shouldReceive('getClassMetadata')->once()->with(EntityStub::class)->andReturn($this->mockMeta)
            ->shouldReceive('persist')->times($expect ? 1 : 0)->with($expect)->andReturnNull();

        $this->mockUow
            ->shouldReceive('propertyChanged')->once()->with($mockEntity, $field, $oldValue, $expect)->andReturnNull()
            ->shouldReceive('scheduleExtraUpdate')->once()->with(
                $mockEntity,
                [
                    $field => [$oldValue, $expect],
                ]
            )->andReturnNull();

        $this->mockIdentityProvider
            ->shouldReceive('getMasqueradedAsSystemUser')->withNoArgs()
            ->andReturn(false)
            ->once()
            ->getMock();

        //  call
        $lifecycleEvent = new \Doctrine\Persistence\Event\LifecycleEventArgs($mockEntity, $this->mockEm);
        $this->sut->preSoftDelete($lifecycleEvent);
    }

    public static function dpTestModifiedBy(): \Iterator
    {
        $mockUser = Entity\User\User::create(
            'abc',
            Entity\User\User::USER_TYPE_OPERATOR,
            ['loginId' => 'loginId']
        );
        yield [
            'currentUser' => $mockUser,
            'expect' => $mockUser,
        ];
        yield [
            'currentUser' => Entity\User\User::anon(),
            'expect' => null,
        ];
        yield [
            'currentUser' => null,
            'expect' => null,
        ];
    }

    public function testGetModifiedByUserSystem(): void
    {
        $mockEntity = new EntityStub();

        $user = new UserEntity('pid', 'system');
        $user->setLoginId('loginId');
        $user->setId(1);

        $this->mockUserRepo
            ->expects('fetchById')
            ->with(1)
            ->andReturn($user);

        $field = 'lastModifiedBy';
        $oldValue = 'unit_OldVal';

        $mockPropery = m::mock(\ReflectionProperty::class)
            ->shouldReceive('getValue')->once()->with($mockEntity)->andReturn($oldValue)
            ->shouldReceive('setValue')->once()->with($mockEntity, $user)->andReturnNull()
            ->getMock();

        $this->mockMeta
            ->shouldReceive('getReflectionProperty')->once()->with($field)->andReturn($mockPropery)
            ->shouldReceive('hasAssociation')->once()->with($field)->andReturn(true);

        $this->mockEm
            ->shouldReceive('getClassMetadata')->once()->with(EntityStub::class)->andReturn($this->mockMeta)
            ->shouldReceive('persist')->times($user ? 1 : 0)->with($user)->andReturnNull();

        $this->mockUow
            ->shouldReceive('propertyChanged')->once()->with($mockEntity, $field, $oldValue, $user)->andReturnNull()
            ->shouldReceive('scheduleExtraUpdate')->once()->with(
                $mockEntity,
                [
                    $field => [$oldValue, $user],
                ]
            )->andReturnNull();

        $this->mockIdentityProvider
            ->shouldReceive('getMasqueradedAsSystemUser')->withNoArgs()
            ->andReturn(true)
            ->once()
            ->getMock();

        //  call
        $lifecycleEvent = new \Doctrine\Persistence\Event\LifecycleEventArgs($mockEntity, $this->mockEm);
        $this->sut->preSoftDelete($lifecycleEvent);
    }
}
