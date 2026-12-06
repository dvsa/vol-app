<?php

declare(strict_types=1);

/**
 * SubmissionAction Test
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Submission;

use Mockery as m;
use Dvsa\Olcs\Api\Domain\QueryHandler\Submission\SubmissionAction;
use Dvsa\Olcs\Api\Domain\QueryHandler\BundleSerializableInterface;
use Dvsa\Olcs\Api\Domain\Repository\SubmissionAction as SubmissionActionRepo;
use Dvsa\Olcs\Transfer\Query\Submission\SubmissionAction as Qry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;

/**
 * SubmissionAction Test
 */
final class SubmissionActionTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new SubmissionAction();
        $this->mockRepo('SubmissionAction', SubmissionActionRepo::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $query = Qry::create(['id' => 1]);

        $this->repoMap['SubmissionAction']
            ->shouldReceive('disableSoftDeleteable')
            ->with(
                [
                    \Dvsa\Olcs\Api\Entity\Pi\Reason::class
                ]
            )
            ->once()
            ->andReturnNull()
            ->shouldReceive('fetchUsingId')
            ->with($query)->once()
            ->andReturn(
                m::mock(BundleSerializableInterface::class)
                    ->expects('serialize')->with(['actionTypes', 'reasons'])
                    ->andReturn(['foo'])
                    ->getMock()
            );

        $result = $this->sut->handleQuery($query);
        $this->assertEquals(['foo'], $result->serialize());
    }
}
