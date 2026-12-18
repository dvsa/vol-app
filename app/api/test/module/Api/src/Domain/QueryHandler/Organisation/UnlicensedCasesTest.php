<?php

declare(strict_types=1);

/**
 * Unlicensed Cases Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Organisation;

use Doctrine\ORM\Query;
use Dvsa\Olcs\Api\Domain\QueryHandler\Organisation\UnlicensedCases;
use Dvsa\Olcs\Api\Domain\Repository\Cases as CasesRepo;
use Dvsa\Olcs\Api\Domain\Repository\Organisation as OrganisationRepo;
use Dvsa\Olcs\Api\Entity\Cases\Cases as CaseEntity;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation as OrganisationEntity;
use Dvsa\Olcs\Transfer\Query\Organisation\UnlicensedCases as Qry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use LmcRbacMvc\Service\AuthorizationService;
use Dvsa\OlcsTest\Api\Entity\User as UserEntity;
use Dvsa\Olcs\Api\Entity\User\User;
use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Transfer\Query\Cases\ByLicence;

/**
 * Unlicensed Cases Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */
final class UnlicensedCasesTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new UnlicensedCases();
        $this->mockRepo('Organisation', OrganisationRepo::class);
        $this->mockRepo('Cases', CasesRepo::class);

        /** @var UserEntity $currentUser */
        $currentUser = m::mock(User::class)->makePartial();

        $this->mockedSmServices = [
            AuthorizationService::class => m::mock(AuthorizationService::class),
        ];

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $organisationId = 69;
        $licenceId = 7;

        $query = Qry::create(
            [
                'id' => $organisationId,
                'page' => 1,
                'limit' => 10,
                'sort' => 'id',
                'order' => 'ASC',
            ]
        );

        $mockOrganisation = m::mock(OrganisationEntity::class)
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $licences = m::mock(ArrayCollection::class);
        $mockOrganisation->expects('getLicences')->withNoArgs()->andReturn($licences);
        $first = m::mock();
        $licences->expects('first')->withNoArgs()->andReturn($first);
        $first->expects('getId')->withNoArgs()->andReturn($licenceId);
        $mockOrganisation->expects('serialize')->with([])->andReturn(['id' => $organisationId]);

        $this->repoMap['Organisation']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($mockOrganisation);

        $this->repoMap['Cases']->shouldReceive('fetchList')
            ->with(
                m::on(
                    function (ByLicence $query) use ($licenceId) {
                        $this->assertSame($licenceId, $query->getLicence());
                        $this->assertSame(1, $query->getPage());
                        $this->assertSame(10, $query->getLimit());
                        $this->assertSame('id', $query->getSort());
                        $this->assertSame('ASC', $query->getOrder());
                        return true;
                    }
                ),
                Query::HYDRATE_OBJECT
            )
            ->once()
            ->andReturn(
                [
                    m::mock(CaseEntity::class)
                        ->expects('serialize')->with([])
                        ->andReturn(['id' => 1])
                        ->getMock(),
                    m::mock(CaseEntity::class)
                        ->expects('serialize')->with([])
                        ->andReturn(['id' => 2])
                        ->getMock(),
                ]
            )
            ->shouldReceive('fetchCount')
            ->once()
            ->andReturn(1);

        $expected = [
            'id' => $organisationId,
            'cases' => [
                'result' => [
                    ['id' => 1],
                    ['id' => 2],
                ],
                'count' => 1,
            ],
            'licenceId' => $licenceId,
        ];

        $result = $this->sut->handleQuery($query);

        $this->assertSame($expected, $result->serialize());
    }
}
