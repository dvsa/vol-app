<?php

declare(strict_types=1);

/**
 * Create Task Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\Command\Task;

use Dvsa\Olcs\Api\Domain\Command\Task\CreateTask;

/**
 * Create Task Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class CreateTaskTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $data = [
            'foo' => 'bar',
            'category' => 111,
            'subCategory' => 222,
            'description' => 'Some Task',
            'actionDate' => '2015-01-01',
            'assignedToUser' => 333,
            'assignedToTeam' => 444,
            'isClosed' => true,
            'urgent' => true,
            'messaging' => true,
            'application' => 555,
            'licence' => 666,
            'busReg' => 123,
            'case' => 124,
            'submission' => 765,
            'transportManager' => 125,
            'irfoOrganisation' => 126,
            'irhpApplication' => 973,
            'assignedByUser' => 7,
            'surrender' => 112

        ];

        $command = CreateTask::create($data);

        $this->assertSame(111, $command->getCategory());
        $this->assertSame(222, $command->getSubCategory());
        $this->assertSame('Some Task', $command->getDescription());
        $this->assertSame('2015-01-01', $command->getActionDate());
        $this->assertSame(333, $command->getAssignedToUser());
        $this->assertSame(444, $command->getAssignedToTeam());
        $this->assertSame(true, $command->getIsClosed());
        $this->assertSame(true, $command->getUrgent());
        $this->assertSame(555, $command->getApplication());
        $this->assertSame(666, $command->getLicence());
        $this->assertSame(123, $command->getBusReg());
        $this->assertSame(124, $command->getCase());
        $this->assertSame(125, $command->getTransportManager());
        $this->assertSame(126, $command->getIrfoOrganisation());
        $this->assertSame(973, $command->getIrhpApplication());
        $this->assertSame(765, $command->getSubmission());
        $this->assertSame(7, $command->getAssignedByUser());
        $this->assertSame(112, $command->getSurrender());

        $this->assertEquals(
            [
                'category' => 111,
                'subCategory' => 222,
                'description' => 'Some Task',
                'actionDate' => '2015-01-01',
                'assignedToUser' => 333,
                'assignedToTeam' => 444,
                'isClosed' => true,
                'urgent' => true,
                'messaging' => true,
                'application' => 555,
                'licence' => 666,
                'busReg' => 123,
                'case' => 124,
                'submission' => 765,
                'transportManager' => 125,
                'irfoOrganisation' => 126,
                'irhpApplication' => 973,
                'assignedByUser' => 7,
                'surrender' => 112
            ],
            $command->getArrayCopy()
        );
    }
}
