<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Submission;

use Dvsa\Olcs\Api\Domain\QueryHandler\Submission\Submission;
use Dvsa\Olcs\Api\Domain\Repository\Submission as SubmissionRepo;
use Dvsa\Olcs\Api\Entity\Submission\Submission as SubmissionEntity;
use Dvsa\Olcs\Transfer\Query\Submission\Submission as Qry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\System\RefData;

/**
 * Submission Test
 */
final class SubmissionTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new Submission();
        $this->mockRepo('Submission', SubmissionRepo::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $query = Qry::create(['id' => 1]);

        $submission = m::mock(SubmissionEntity::class);
        $submissionType = m::mock(RefData::class);
        $submission->expects('getSubmissionType')->withNoArgs()->andReturn($submissionType);
        $submissionType->shouldReceive('getId')->withNoArgs()->once()->andReturn('submission_type_o_bus_reg');
        $submission->shouldReceive('canClose')->withNoArgs()->once()->andReturn(true);
        $submission->shouldReceive('isClosed')->withNoArgs()->once()->andReturn(false);
        $submission->shouldReceive('canReopen')->withNoArgs()->once()->andReturn(false);
        $submission->shouldReceive('isNi')->withNoArgs()->once()->andReturn(true);
        $submission->expects('serialize')->andReturn(['foo']);

        $this->repoMap['Submission']
            ->shouldReceive('disableSoftDeleteable')
            ->with(
                [
                    \Dvsa\Olcs\Api\Entity\Pi\Reason::class,
                    \Dvsa\Olcs\Api\Entity\User\User::class
                ]
            )
            ->once()
            ->andReturnNull()
            ->shouldReceive('fetchUsingId')
            ->with($query)->once()
            ->andReturn($submission)
            ->shouldReceive('getRefdataReference')
            ->with('submission_type_t_bus_reg')->once()
            ->andReturn('title');

        $result = $this->sut->handleQuery($query);
        $this->assertSame(
            [
                'foo',
                'canClose' => true,
                'isClosed' => false,
                'canReopen' => false,
                'submissionTypeTitle' => 'title',
                'isNi' => true
            ],
            $result->serialize()
        );
    }
}
