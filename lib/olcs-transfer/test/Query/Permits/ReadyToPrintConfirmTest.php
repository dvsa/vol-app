<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\Permits;

use Dvsa\Olcs\Transfer\Query\Permits\ReadyToPrintConfirm;

/**
 * ReadyToPrintConfirm Test
 */
final class ReadyToPrintConfirmTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $sut = ReadyToPrintConfirm::create(
            [
                'ids' => [1, 2, 3],
            ]
        );
        $this->assertSame([1, 2, 3], $sut->getIds());
        $this->assertSame(
            ['ids' => [1, 2, 3]],
            $sut->getArrayCopy()
        );
    }
}
