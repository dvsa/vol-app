<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Cli\Domain\Command\MessageQueue;

use Dvsa\Olcs\Cli\Domain\Command\MessageQueue\Enqueue;
use PHPUnit\Framework\TestCase;

final class EnqueueTest extends TestCase
{
    public function testStructure(): void
    {
        $sut = new Enqueue();
        $dto = $sut::create([
            'messageData' => [[123], [345]],
            'messageType' => 'SomeMessage',
            'queueType' => 'SomeQueue'
        ]);

        $this->assertSame([[123], [345]], $dto->getMessageData());
        $this->assertSame('SomeMessage', $dto->getMessageType());
        $this->assertSame('SomeQueue', $dto->getQueueType());
    }
}
