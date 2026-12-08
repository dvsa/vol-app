<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Bus\Ebsr;

use Dvsa\Olcs\Api\Domain\QueryHandler\Bus\Ebsr\OrganisationUnprocessedList;
use Dvsa\Olcs\Api\Domain\QueryHandler\ResultList;
use Dvsa\Olcs\Api\Domain\Repository\EbsrSubmission as EbsrSubmissionRepo;
use Dvsa\Olcs\Api\Entity\Doc\Document as DocumentEntity;
use Dvsa\Olcs\Api\Entity\Ebsr\EbsrSubmission as EbsrSubmissionEntity;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation as OrganisationEntity;
use Dvsa\Olcs\Transfer\Query\Bus\Ebsr\OrganisationUnprocessedList as Qry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use LmcRbacMvc\Identity\IdentityInterface;
use LmcRbacMvc\Service\AuthorizationService;
use Mockery as m;

/**
 * OrganisationUnprocessedList Test
 */
final class OrganisationUnprocessedListTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new OrganisationUnprocessedList();
        $this->mockRepo('EbsrSubmission', EbsrSubmissionRepo::class);

        $this->mockedSmServices = [
            AuthorizationService::class => m::mock(AuthorizationService::class)
        ];

        parent::setUp();
    }

    /**
     * Tests a query when organisation exists
     */
    public function testHandleQuery(): void
    {
        $query = Qry::create([]);

        $organisationId = 1245;
        $organisation = m::mock(OrganisationEntity::class);
        $organisation->expects('getId')->withNoArgs()->andReturn($organisationId);

        $identity = m::mock(IdentityInterface::class);
        $user = m::mock();
        $identity->shouldAllowMockingMethod('getUser')->shouldReceive('getUser')->withNoArgs()->twice()->andReturn($user);
        $organisationUsers = m::mock();
        $user->expects('getOrganisationUsers')->withNoArgs()->andReturn($organisationUsers);
        $organisationUsers->shouldReceive('isEmpty')->withNoArgs()->once()->andReturn(false);
        $user->shouldReceive('getRelatedOrganisation')->withNoArgs()->once()->andReturn($organisation);

        $this->mockedSmServices[AuthorizationService::class]
            ->shouldReceive('getIdentity')->withNoArgs()
            ->once()
            ->andReturn($identity);

        $document1 = m::mock(DocumentEntity::class)->makePartial();
        $document1->setId(1);

        $document2 = m::mock(DocumentEntity::class)->makePartial();
        $document2->setId(2);

        $ebsrSub1 = m::mock(EbsrSubmissionEntity::class);
        $ebsrSub1->shouldReceive('getDocument')->withNoArgs()->once()->andReturn($document1);

        $ebsrSub2 = m::mock(EbsrSubmissionEntity::class);
        $ebsrSub2->shouldReceive('getDocument')->withNoArgs()->once()->andReturn($document2);

        $searchResults = [
            0 => $ebsrSub1,
            1 => $ebsrSub2,
        ];

        $expectedDocuments = [
            0 => $document1,
            1 => $document2
        ];

        $expectedQueryResult = new ResultList($expectedDocuments, [])->serialize();

        $this->repoMap['EbsrSubmission']->expects('fetchForOrganisationByStatus')
            ->with($organisationId, EbsrSubmissionEntity::UPLOADED_STATUS)
            ->andReturn($searchResults);

        $this->assertEquals($expectedQueryResult, $this->sut->handleQuery($query));
    }

    /**
     * Tests handleQuery when no organisation exists
     */
    public function testHandleQueryNoOrganisation(): void
    {
        $this->expectException(\Dvsa\Olcs\Api\Domain\Exception\ValidationException::class);

        $query = Qry::create([]);

        $identity = m::mock(IdentityInterface::class);
        $user = m::mock();
        $identity->shouldAllowMockingMethod('getUser')->expects('getUser')->withNoArgs()->andReturn($user);
        $organisationUsers = m::mock();
        $user->expects('getOrganisationUsers')->withNoArgs()->andReturn($organisationUsers);
        $organisationUsers->shouldReceive('isEmpty')->withNoArgs()->once()->andReturn(true);

        $this->mockedSmServices[AuthorizationService::class]
            ->shouldReceive('getIdentity')->withNoArgs()
            ->once()
            ->andReturn($identity);

        $this->sut->handleQuery($query);
    }
}
