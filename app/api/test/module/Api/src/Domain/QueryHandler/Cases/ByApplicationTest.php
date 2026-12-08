<?php

declare(strict_types=1);

/**
 * ByApplication Test
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Cases;

use Dvsa\Olcs\Api\Domain\QueryHandler\Cases\ByApplication;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository\Cases as CasesRepo;
use Dvsa\Olcs\Api\Domain\Repository\Application as ApplicationRepo;
use Dvsa\Olcs\Transfer\Query\Cases\ByApplication as Qry;
use Mockery as m;
use Dvsa\Olcs\Transfer\Query\Cases\ByLicence;

/**
 * ByApplication Test
 */
final class ByApplicationTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new ByApplication();
        $this->mockRepo('Cases', CasesRepo::class);
        $this->mockRepo('Application', ApplicationRepo::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $applicationId = 7;
        $licenceId = 99;
        $query = Qry::create(
            [
                'application' => $applicationId,
                'order' => 'ASC',
                'sort' => 'caseType',
                'limit' => 25,
                'page' => 13

            ]
        );

        $mockResult = m::mock();

        $licence = m::mock()
            ->expects('getId')->withNoArgs()
            ->andReturn($licenceId)
            ->getMock();

        $application = m::mock()
            ->expects('getLicence')->withNoArgs()
            ->andReturn($licence)
            ->getMock();

        $this->repoMap['Application']->expects('fetchById')
            ->with($applicationId)
            ->andReturn($application);

        $this->queryHandler->expects('handleQuery')
            ->andReturnUsing(
                function (ByLicence $dto) use ($mockResult, $query, $applicationId) {
                    $this->assertInstanceOf(\Dvsa\Olcs\Transfer\Query\Cases\ByLicence::class, $dto);
                    $data = $dto->getArrayCopy();

                    $this->assertSame($query->getSort(), $data['sort']);
                    $this->assertSame($query->getOrder(), $data['order']);
                    $this->assertSame($query->getPage(), $data['page']);
                    $this->assertSame($query->getLimit(), $data['limit']);
                    $this->assertSame($query->getApplication(), $applicationId);

                    return $mockResult;
                }
            );

        $this->assertSame($mockResult, $this->sut->handleQuery($query));
    }
}
