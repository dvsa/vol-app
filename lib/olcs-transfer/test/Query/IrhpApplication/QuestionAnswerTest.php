<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\IrhpApplication;

use Dvsa\Olcs\Transfer\Query\IrhpApplication\QuestionAnswer;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Query\IrhpApplication\QuestionAnswer::class)]
final class QuestionAnswerTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $sut = QuestionAnswer::create(
            [
              'id' => 1,
            ]
        );
        $this->assertSame(1, $sut->getId());
        $this->assertSame(
            [
                'id' => 1,
            ],
            $sut->getArrayCopy()
        );
    }
}
