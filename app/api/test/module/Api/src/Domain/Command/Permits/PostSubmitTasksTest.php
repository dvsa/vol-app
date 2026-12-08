<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Command\Permits;

use Dvsa\Olcs\Api\Domain\Command\Permits\PostSubmitTasks;

/**
 * PostSubmitTasks test
 *
 */
final class PostSubmitTasksTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $sut = PostSubmitTasks::create(
            [
                'id' => 100,
                'irhpPermitType' => 1,
            ]
        );

        $this->assertSame(100, $sut->getId());
        $this->assertSame(1, $sut->getIrhpPermitType());
        $this->assertSame([
            'id' => 100,
            'irhpPermitType' => 1,
        ], $sut->getArrayCopy());
    }
}
