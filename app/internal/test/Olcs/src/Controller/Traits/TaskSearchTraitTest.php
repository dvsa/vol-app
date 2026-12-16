<?php

declare(strict_types=1);

namespace OlcsTest\Controller\Traits;

use Common\Service\Helper\FormHelperService;
use Dvsa\Olcs\Utils\Constants\FilterOptions;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery as m;
use Olcs\Service\Data\SubCategory as SubCategoryDS;
use Laminas\Form\Element\Select;
use Laminas\Mvc\Controller\Plugin\Redirect;
use OlcsTest\Controller\Traits\Stub\StubTaskSearchTrait;

#[\PHPUnit\Framework\Attributes\CoversTrait(\Olcs\Controller\Traits\TaskSearchTrait::class)]
final class TaskSearchTraitTest extends MockeryTestCase
{
    public const int ID = 99999;
    public const int TEAM_ID = 8888;

    private StubTaskSearchTrait&m\MockInterface $sut;
    private FormHelperService&m\MockInterface $mockFormHelper;
    private SubCategoryDS&m\MockInterface $mockSubCategoryDataService;

    #[\Override]
    public function setUp(): void
    {
        $this->mockFormHelper = m::mock(FormHelperService::class);
        $this->mockSubCategoryDataService = m::mock(SubCategoryDS::class)->makePartial();
        $this->sut = m::mock(\OlcsTest\Controller\Traits\Stub\StubTaskSearchTrait::class, [$this->mockFormHelper, $this->mockSubCategoryDataService])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods(true);
    }

    public function testUpdateSelectValueOptions(): void
    {
        $options = [
            'exists1' => 'exists1_Val',
            'exists2' => 'exists2_Val',
            'exists3' => 'exists3_Val',
        ];

        $changeOptions =
            [
                'exists2' => 'exists2_NewVal',
                'new1' => 'new Val',
                'exists1' => null,
                'new2' => '',
                'new3' => null,
            ];

        $mockEl = m::mock(\Laminas\Form\Element\Select::class);
        $mockEl->shouldReceive('getValueOptions')->withNoArgs()->once()->andReturn($options);
        $mockEl->shouldReceive('setValueOptions')
            ->with(['exists2' => 'exists2_NewVal', 'new1' => 'new Val', 'new2' => '', 'exists3' => 'exists3_Val'])
            ->once()
            ->andReturnUsing(
                function (array $arg) {
                    $this->assertEquals([
                        'exists2' => 'exists2_NewVal',
                        'exists3' => 'exists3_Val',
                        'new1' => 'new Val',
                        'new2' => '',
                    ], $arg);

                    return $this;
                }
            );

        $this->sut->traitUpdateSelectValueOptions($mockEl, $changeOptions);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestMapTaskFilters')]
    public function testMapTaskFilters(mixed $extra, mixed $expect): void
    {
        $userData = [
            'id' => self::ID,
            'team' => [
                'id' => self::TEAM_ID,
            ],
        ];

        $mockUser = m::mock(\Laminas\Http\Request::class)
            ->shouldAllowMockingMethod('getUserData')->shouldReceive('getUserData')->withNoArgs()->once()->andReturn($userData)
            ->getMock();

        $mockRequest = m::mock(\Laminas\Http\Request::class);
        $query = m::mock();
        $mockRequest->expects('getQuery')->withNoArgs()->andReturn($query);
        $query->shouldReceive('toArray')->withNoArgs()->once()->andReturn(['query' => 'unit_Query']);

        $this->sut
            ->shouldAllowMockingMethod('getRequest')->shouldReceive('getRequest')->withNoArgs()->once()->andReturn($mockRequest)
            ->shouldReceive('currentUser')->withNoArgs()->once()->andReturn($mockUser);

        $this->assertSame($expect, $this->sut->traitMapTaskFilters($extra));
    }

    public static function dpTestMapTaskFilters(): \Iterator
    {
        yield [
            'extra' => [
                'assignedToUser' => null,
                'assignedToTeam' => null,
                'date' => 'unit_Date',
                'status' => 'unit_Status',
                'sort' => null,
                'order' => '',
                'page' => 0,
                'showTasks' => '0',
                'newKey' => 'unit_NewKey',
            ],
            'expect' =>
                [
                    'date' => 'unit_Date',
                    'status' => 'unit_Status',
                    'limit' => 10,
                    'newKey' => 'unit_NewKey',
                    'query' => 'unit_Query',
                ],
        ];
    }

    public function testGetTaskForm(): void
    {
        $expectCategory = 8001;
        $expectTeam = 9001;
        $filters = [
            'assignedToTeam' => $expectTeam,
            'category' => $expectCategory,
        ];

        $listData = [
            'assignedToTeam' => ['unit_ListDataTeam'],
            'assignedToUser' => ['unit_ListDataUser'],
        ];

        $mockShowField = m::mock(Select::class);
        $mockShowField->shouldReceive('setValueOptions')->once()->with(m::hasKey(FilterOptions::SHOW_ALL))
            ->andReturnNull();

        $mockTeamField = m::mock(\Laminas\Form\Element\Select::class);
        $mockTeamField->shouldReceive('setValueOptions')->once()->with($listData['assignedToTeam'])->andReturnNull();
        $mockUserField = m::mock(\Laminas\Form\Element\Select::class);
        $mockUserField->shouldReceive('setValueOptions')->once()->with($listData['assignedToUser'])->andReturnNull();

        $mockForm = m::mock(\Laminas\Form\FormInterface::class)->makePartial()
            ->shouldReceive('setData')->once()->with($filters)->andReturnNull()
            ->shouldReceive('get')->once()->with('assignedToTeam')->andReturn($mockTeamField)
            ->shouldReceive('get')->once()->with('assignedToUser')->andReturn($mockUserField)
            ->shouldReceive('get')->once()->with('showTasks')->andReturn($mockShowField)
            ->getMock();

        $mockReq = m::mock(\Laminas\Http\Request::class);

        $this->mockSubCategoryDataService
            ->shouldReceive('setCategory')->once()->with($expectCategory)->andReturnNull()
            ->getMock();

        $this->mockFormHelper
            ->shouldReceive('createForm')->once()->with('TasksHome', false)->andReturn($mockForm)
            ->shouldReceive('setFormActionFromRequest')->once()->with($mockForm, $mockReq)->andReturnSelf();

        //  call
        /** @var \OlcsTest\Controller\Traits\Stub\StubTaskSearchTrait $sut */
        $this->sut
            ->shouldAllowMockingMethod('getRequest')->shouldReceive('getRequest')->withNoArgs()->once()->andReturn($mockReq)
            ->getMock()->shouldAllowMockingMethod('getListDataTeam')->shouldReceive('getListDataTeam')->with('All')->once()->andReturn($listData['assignedToTeam'])
            ->getMock()->shouldAllowMockingMethod('getListDataUser')->shouldReceive('getListDataUser')->once()->with($expectTeam, 'All')->andReturn($listData['assignedToUser'])
            ->getMock();

        $this->sut->traitGetTaskForm($filters);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestProcessTasksActions')]
    public function testProcessTasksActions(mixed $type, mixed $action, mixed $id, mixed $paramName, mixed $expected): void
    {
        $query = ['query' => 'unit_Query'];

        $mockRequest = m::mock(\Laminas\Http\Request::class);
        $mockRequest->shouldReceive('isPost')->withNoArgs()->once()->andReturn(true);
        $queryMock = m::mock();
        $mockRequest->expects('getQuery')->withNoArgs()->andReturn($queryMock);
        $queryMock->shouldReceive('toArray')->withNoArgs()->once()->andReturn($query);

        $mockParams = m::mock();
        $mockParams->expects('fromPost')->with('action')->andReturn($action);
        $mockParams->shouldReceive('fromPost')->with('id')->andReturn($id);

        $this->sut
            ->shouldAllowMockingMethod('getRequest')->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($mockRequest)
            ->getMock()->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->andReturn($mockParams)
            ->getMock()->shouldAllowMockingMethod('params')->shouldReceive('params')->with($paramName)->andReturn(200);
        $redirect = m::mock(Redirect::class);
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->expects('toRoute')
            ->with('task_action', $expected, ['query' => $query])
            ->andReturn('REDIR');

        $this->assertSame(
            'REDIR',
            $this->sut->traitProcessTasksActions($type)
        );
    }

    public static function dpTestProcessTasksActions(): \Iterator
    {
        yield [
            'type' => '',
            'action' => 'create task',
            'id' => null,
            'paramName' => '',
            'expected' => ['action' => 'add']
        ];
        yield [
            'type' => '',
            'action' => 'edit',
            'id' => [100],
            'paramName' => '',
            'expected' => ['action' => 'edit', 'task' => 100]
        ];
        yield [
            'type' => '',
            'action' => 're-assign task',
            'id' => [100, 101],
            'paramName' => '',
            'expected' => ['action' => 'reassign', 'task' => '100-101']
        ];
        yield [
            'type' => '',
            'action' => 'close task',
            'id' => [100, 101],
            'paramName' => '',
            'expected' => ['action' => 'close', 'task' => '100-101']
        ];
        yield [
            'type' => 'organisation',
            'action' => 'add',
            'id' => null,
            'paramName' => 'organisation',
            'expected' => ['type' => 'organisation', 'typeId' => 200, 'action' => 'add']
        ];
        yield [
            'type' => 'licence',
            'action' => 'add',
            'id' => null,
            'paramName' => 'licence',
            'expected' => ['type' => 'licence', 'typeId' => 200, 'action' => 'add']
        ];
        yield [
            'type' => 'application',
            'action' => 'add',
            'id' => null,
            'paramName' => 'application',
            'expected' => ['type' => 'application', 'typeId' => 200, 'action' => 'add']
        ];
        yield [
            'type' => 'transportManager',
            'action' => 'add',
            'id' => null,
            'paramName' => 'transportManager',
            'expected' => ['type' => 'tm', 'typeId' => 200, 'action' => 'add']
        ];
        yield [
            'type' => 'busReg',
            'action' => 'add',
            'id' => null,
            'paramName' => 'busRegId',
            'expected' => ['type' => 'busreg', 'typeId' => 200, 'action' => 'add']
        ];
        yield [
            'type' => 'case',
            'action' => 'add',
            'id' => null,
            'paramName' => 'case',
            'expected' => ['type' => 'case', 'typeId' => 200, 'action' => 'add']
        ];
        yield [
            'type' => 'irhpapplication',
            'action' => 'add',
            'id' => null,
            'paramName' => 'irhpAppId',
            'expected' => ['type' => 'irhpapplication', 'typeId' => 200, 'action' => 'add']
        ];
    }
}
