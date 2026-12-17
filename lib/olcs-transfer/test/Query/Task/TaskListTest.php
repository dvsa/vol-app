<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\Task;

use Dvsa\Olcs\Transfer\Query\Task\TaskList;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Query\Task\TaskList::class)]
final class TaskListTest extends MockeryTestCase
{
    public function testGetSet(): void
    {
        $data = [
            'assignedToUser' => 'unit_assignedToUser',
            'category' => 'unit_category',
            'taskSubCategory' => 'unit_taskSubCategory',
            'date' => 'unit_date',
            'status' => 'unit_status',
            'urgent' => 'unit_urgent',
            'messaging' => 'unit_messaging',
            'showTasks' => 'unit_showTasks',
            'assignedToTeam' => 'unit_assignedToTeam',
            'transportManager' => 'unit_transportManager',
            'busReg' => 'unit_busReg',
            'case' => 'unit_case',
            'licence' => 'unit_licence',
            'application' => 'unit_application',
            'organisation' => 'unit_organisation',
            'page' => 'unit_page',
            'limit' => 'unit_limit',
            'sort' => 'unit_sort',
            'order' => 'unit_order',
        ];

        $sut = TaskList::create($data);

        $this->assertSame('unit_assignedToUser', $sut->getAssignedToUser());
        $this->assertSame('unit_assignedToTeam', $sut->getAssignedToTeam());
        $this->assertSame('unit_category', $sut->getCategory());
        $this->assertSame('unit_taskSubCategory', $sut->getTaskSubCategory());
        $this->assertSame('unit_date', $sut->getDate());
        $this->assertSame('unit_status', $sut->getStatus());
        $this->assertSame('unit_urgent', $sut->getUrgent());
        $this->assertEquals('unit_messaging', $sut->getMessaging());
        $this->assertSame('unit_showTasks', $sut->getShowTasks());
        $this->assertSame('unit_transportManager', $sut->getTransportManager());
        $this->assertSame('unit_organisation', $sut->getOrganisation());
        $this->assertSame('unit_busReg', $sut->getBusReg());
        $this->assertSame('unit_case', $sut->getCase());
        $this->assertSame('unit_licence', $sut->getLicence());
        $this->assertSame('unit_application', $sut->getApplication());
        $this->assertSame('unit_page', $sut->getPage());
        $this->assertSame('unit_limit', $sut->getLimit());
        $this->assertSame('unit_sort', $sut->getSort());
        $this->assertSame('unit_order', $sut->getOrder());
    }
}
