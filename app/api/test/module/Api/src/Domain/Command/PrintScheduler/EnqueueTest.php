<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Command\PrintScheduler;

use Dvsa\Olcs\Api\Domain\Command\PrintScheduler\Enqueue;

/**
 * Enqueue
 *
 * @author Mat Evans <mat.evans@valtech.co.uk>
 */
final class EnqueueTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $command = Enqueue::create(
            [
                'documentId' => 12,
                'documents' => [101, 102],
                'type' => 'TYPE',
                'jobName' => 'JOB_NAME',
                'user' => 1,
                'copies' => 10,
            ]
        );

        $this->assertSame(12, $command->getDocumentId());
        $this->assertSame([101, 102], $command->getDocuments());
        $this->assertSame('TYPE', $command->getType());
        $this->assertSame('JOB_NAME', $command->getJobName());
        $this->assertSame(1, $command->getUser());
        $this->assertSame(10, $command->getCopies());
        $this->assertSame(false, $command->getIsDiscPrinting());
        $this->assertEquals(
            [
                'documentId' => 12,
                'documents' => [101, 102],
                'type' => 'TYPE',
                'jobName' => 'JOB_NAME',
                'user' => 1,
                'copies' => 10,
                'isDiscPrinting' => false,
            ],
            $command->getArrayCopy()
        );
    }
}
