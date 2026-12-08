<?php

declare(strict_types=1);

/**
 * Application Inspection Request Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\InspectionRequest;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Domain\QueryHandler\InspectionRequest\ApplicationInspectionRequestList as QueryHandler;
use Dvsa\Olcs\Transfer\Query\InspectionRequest\ApplicationInspectionRequestList as Query;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\Repository\InspectionRequest as InspectionRequestRepo;
use Dvsa\Olcs\Api\Domain\Repository\Application as ApplicationRepo;
use Dvsa\Olcs\Api\Entity\Application\Application;

/**
 * Application Inspection Request List Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class ApplicationInspectionRequestListTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new QueryHandler();
        $this->mockRepo('InspectionRequest', InspectionRequestRepo::class);
        $this->mockRepo('Application', ApplicationRepo::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $query = Query::create(['application' => 1]);

        $mockLicence = m::mock(Application::class)
            ->shouldReceive('getLicence')->withNoArgs()
            ->andReturn(
                m::mock()
                ->shouldReceive('getId')->withNoArgs()
                ->andReturn(2)
                ->once()
                ->getMock()
            )
            ->once()
            ->getMock();

        $this->repoMap['Application']
            ->shouldReceive('fetchWithLicence')
            ->with(1)
            ->once()
            ->andReturn($mockLicence);

        $inspectionRequests = new ArrayCollection();
        $inspectionRequest = m::mock()
            ->shouldReceive('serialize')->with(['reportType', 'requestType', 'resultType', 'licence', 'application'])
            ->andReturn(['foo'])
            ->once()
            ->getMock();

        $inspectionRequests->add($inspectionRequest);

        $this->repoMap['InspectionRequest']
            ->shouldReceive('fetchPage')
            ->with($query, 2)
            ->andReturn(['result' => $inspectionRequests, 'count' => 1])
            ->once()
            ->getMock();

        $this->assertSame(['result' => [['foo']], 'count' => 1], $this->sut->handleQuery($query));
    }
}
