<?php

declare(strict_types=1);

/**
 * Bus Test
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Bus;

use Mockery as m;
use Dvsa\Olcs\Api\Domain\QueryHandler\Bus\Bus;
use Dvsa\Olcs\Api\Entity\Bus\BusReg;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository\Bus as BusRepo;
use Dvsa\Olcs\Transfer\Query\Bus\BusReg as Qry;
use Dvsa\OlcsTest\Api\Entity\User as UserEntity;
use LmcRbacMvc\Service\AuthorizationService;
use Dvsa\Olcs\Api\Entity\User\User;

/**
 * Bus Test
 */
final class BusTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new Bus();
        $this->mockRepo('Bus', BusRepo::class);

        /** @var UserEntity $currentUser */
        $currentUser = m::mock(User::class)->makePartial();
        $currentUser->expects('isAnonymous')->withNoArgs()->andReturn(true);

        $this->mockedSmServices = [
            AuthorizationService::class => m::mock(AuthorizationService::class),
        ];

        $identity = m::mock();
        $this->mockedSmServices[AuthorizationService::class]
            ->expects('getIdentity')
            ->withNoArgs()
            ->andReturn($identity);
        $identity->expects('getUser')->withNoArgs()
            ->andReturn($currentUser);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $query = Qry::create(['id' => 111]);

        $bus = m::mock(BusReg::class)->makePartial();
        $bus->expects('serialize')
            ->andReturn(['foo']);

        $this->repoMap['Bus']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($bus);

        $result = $this->sut->handleQuery($query);

        $this->assertEquals(['foo'], $result->serialize());
    }
}
