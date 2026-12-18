<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Organisation;

use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\QueryHandler\Organisation\People as QueryHandler;
use Dvsa\Olcs\Transfer\Query\Organisation\People as Qry;
use Mockery as m;
use LmcRbacMvc\Service\AuthorizationService;
use Dvsa\OlcsTest\Api\Entity\User as UserEntity;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Entity\User\User;
use Doctrine\Common\Collections\ArrayCollection;

/**
 * PeopleTest
 *
 * @author Mat Evans <mat.evans@valtech.co.uk>
 */
final class PeopleTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new QueryHandler();
        $this->mockRepo('Organisation', \Dvsa\Olcs\Api\Domain\Repository\Organisation::class);

        /** @var UserEntity $currentUser */
        $currentUser = m::mock(User::class)->makePartial();

        $this->mockedSmServices = [
            AuthorizationService::class => m::mock(AuthorizationService::class),
        ];

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $query = Qry::create(['id' => 724]);

        $mockOrganisation = m::mock(Organisation::class);
        $mockOrganisation->shouldReceive('isSoleTrader')->with()->once()->andReturn('IS_SOLE_TRADER');
        $mockOrganisation->shouldReceive('getDisqualifications')->with()->once()->andReturn(
            new \Doctrine\Common\Collections\ArrayCollection(['ONE'])
        );
        $mockOrganisation->shouldReceive('serialize')->with(
            [
                'disqualifications',
                'organisationPersons' => [
                    'person' => [
                        'title',
                        'disqualifications'
                    ]
                ]
            ]
        )->once()->andReturn(['SERIALIZED']);
        $mockOrganisation->expects('isUnlicensed')->withNoArgs()->andReturn(false);
        $mockOrganisation->expects('isMlh')->withNoArgs()->andReturn(true);

        $this->repoMap['Organisation']->shouldReceive('fetchUsingId')->with($query)->once()
            ->andReturn($mockOrganisation);

        $result = $this->sut->handleQuery($query);

        $expected = [
            'SERIALIZED',
            'isSoleTrader' => 'IS_SOLE_TRADER',
            'isDisqualified' => true,
            'licence' => null,
            'organisationIsMlh' => true
        ];

        $this->assertSame($expected, $result->serialize());
    }

    public function testHandleQueryUnlicensed(): void
    {
        $query = Qry::create(['id' => 724]);

        $licence = m::mock(Licence::class);
        $licence->expects('serialize')->with([])
            ->andReturn(['licence' => 'foo']);

        $mockOrganisation = m::mock(Organisation::class);
        $mockOrganisation->shouldReceive('isSoleTrader')->with()->once()->andReturn('IS_SOLE_TRADER');
        $mockOrganisation->shouldReceive('getDisqualifications')->with()->once()->andReturn(
            new \Doctrine\Common\Collections\ArrayCollection(['ONE'])
        );
        $mockOrganisation->shouldReceive('serialize')->with(
            [
                'disqualifications',
                'organisationPersons' => [
                    'person' => [
                        'title',
                        'disqualifications'
                    ]
                ]
            ]
        )->once()->andReturn(['SERIALIZED']);
        $mockOrganisation->expects('isUnlicensed')->withNoArgs()->andReturn(true);
        $licences = m::mock(ArrayCollection::class);
        $mockOrganisation->expects('getLicences')->withNoArgs()->andReturn($licences);
        $licences->expects('first')->withNoArgs()
            ->andReturn($licence);
        $mockOrganisation->expects('isMlh')->withNoArgs()->andReturn(true);

        $this->repoMap['Organisation']->shouldReceive('fetchUsingId')->with($query)->once()
            ->andReturn($mockOrganisation);

        $result = $this->sut->handleQuery($query);

        $expected = [
            'SERIALIZED',
            'isSoleTrader' => 'IS_SOLE_TRADER',
            'isDisqualified' => true,
            'licence' => ['licence' => 'foo'],
            'organisationIsMlh' => true
        ];

        $this->assertSame($expected, $result->serialize());
    }
}
