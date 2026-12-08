<?php

declare(strict_types=1);

/**
 * Operator tasks controller tests
 */

namespace OlcsTest\Controller\Operator;

use Olcs\Controller\Operator\OperatorProcessingTasksController as Sut;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\Service\Table\TableBuilder;

/**
 * Operator tasks controller tests
 */
final class OperatorProcessingTasksControllerTest extends MockeryTestCase
{
    private Sut&m\MockInterface $sut;

    public function setUp(): void
    {
        parent::setUp();

        $this->sut = m::mock(Sut::class)
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
    }

    /**
     * Test the index action
     */
    #[\PHPUnit\Framework\Attributes\Group('task')]
    public function testIndexActionWithDefaultParams(): void
    {
        $organisationId  = 69;
        $filters = ['filter' => 'value'];

        $this->sut->shouldReceive('processTasksActions')->once()->with('organisation')->andReturn(false);

        // mock params
        $mockParams =  m::mock()
            ->shouldReceive('fromRoute')
            ->once()
            ->with('organisation')
            ->andReturn($organisationId)
            ->getMock();
        $this->sut->shouldAllowMockingMethod('params')->expects('params')->withNoArgs()->andReturn($mockParams);

        $this->sut->shouldReceive('mapTaskFilters')->once()
            ->with(
                [
                    'organisation' => $organisationId,
                    'assignedToTeam' => '',
                    'assignedToUser' => ''
                ]
            )
            ->andReturn($filters);

        // mock table
        $mockTable =  m::mock(TableBuilder::class)
            ->shouldReceive('removeColumn')
            ->once()
            ->with('name')
            ->andReturnNull()
            ->shouldReceive('removeColumn')
            ->once()
            ->with('link')
            ->andReturnNull()
            ->getMock();
        $this->sut->shouldReceive('getTaskTable')->once()->with($filters)->andReturn($mockTable);

        // mock form
        $mockForm =  m::mock();

        $this->sut->expects('getTaskForm')->with($filters)->andReturn($mockForm);

        $this->sut->expects('setTableFilters')->with($mockForm)->andReturnNull();

        $this->sut->expects('loadScripts')
            ->with(['tasks', 'table-actions', 'forms/filter'])
            ->andReturnNull();

        $this->sut->shouldReceive('renderView')->once()->andReturn('view');

        $result = $this->sut->indexAction();

        $this->assertSame('view', $result);
    }

    /**
     * Test the index action
     */
    #[\PHPUnit\Framework\Attributes\Group('task')]
    public function testIndexActionWithRedir(): void
    {
        $this->sut->shouldReceive('processTasksActions')->once()->with('organisation')->andReturn('redir');

        $result = $this->sut->indexAction();

        $this->assertSame('redir', $result);
    }
}
