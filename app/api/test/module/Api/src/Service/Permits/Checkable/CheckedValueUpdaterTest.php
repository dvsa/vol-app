<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\Checkable;

use Dvsa\Olcs\Api\Domain\Repository\Task as TaskRepository;
use Dvsa\Olcs\Api\Entity\Task\Task;
use Dvsa\Olcs\Api\Service\Permits\Checkable\CheckableApplicationInterface;
use Dvsa\Olcs\Api\Service\Permits\Checkable\CheckedValueUpdater;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * CheckedValueUpdaterTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
final class CheckedValueUpdaterTest extends MockeryTestCase
{
    private CheckableApplicationInterface&m\MockInterface $checkableApplication;

    private TaskRepository&m\MockInterface $taskRepo;

    private CheckedValueUpdater $checkedValueUpdater;

    #[\Override]
    public function setUp(): void
    {
        $this->checkableApplication = m::mock(CheckableApplicationInterface::class);

        $this->taskRepo = m::mock(TaskRepository::class);

        $this->checkedValueUpdater = new CheckedValueUpdater($this->taskRepo);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpCheckNotRequired')]
    public function testCheckNotRequired(mixed $checked): void
    {
        $this->checkableApplication->expects('requiresPreAllocationCheck')
            ->withNoArgs()
            ->andReturn(false);

        $this->checkedValueUpdater->updateIfRequired($this->checkableApplication, $checked);
    }

    public static function dpCheckNotRequired(): \Iterator
    {
        yield [true];
        yield [false];
    }

    public function testCheckRequiredNotChecked(): void
    {
        $checked = false;

        $this->checkableApplication->expects('requiresPreAllocationCheck')
            ->withNoArgs()
            ->andReturn(true);
        $this->checkableApplication->shouldReceive('updateChecked')
            ->with($checked)
            ->once()
            ->andReturnNull();

        $this->checkedValueUpdater->updateIfRequired($this->checkableApplication, $checked);
    }

    public function testCheckRequiredAndCheckedTaskFound(): void
    {
        $checked = true;

        $task = m::mock(Task::class);
        $task->shouldReceive('setIsClosed')
            ->with('Y')
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->taskRepo->shouldReceive('save')
            ->with($task)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->checkableApplication->expects('requiresPreAllocationCheck')
            ->withNoArgs()
            ->andReturn(true);
        $this->checkableApplication->shouldReceive('updateChecked')
            ->with($checked)
            ->once()
            ->andReturnNull();
        $this->checkableApplication->expects('fetchOpenSubmissionTask')
            ->withNoArgs()
            ->andReturn($task);

        $this->checkedValueUpdater->updateIfRequired($this->checkableApplication, $checked);
    }

    public function testCheckRequiredAndCheckedTaskNotFound(): void
    {
        $checked = true;

        $this->checkableApplication->expects('requiresPreAllocationCheck')
            ->withNoArgs()
            ->andReturn(true);
        $this->checkableApplication->shouldReceive('updateChecked')
            ->with($checked)
            ->once()
            ->andReturnNull();
        $this->checkableApplication->expects('fetchOpenSubmissionTask')
            ->withNoArgs()
            ->andReturn(null);

        $this->checkedValueUpdater->updateIfRequired($this->checkableApplication, $checked);
    }
}
