<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\SubCategory;

use Dvsa\Olcs\Transfer\Query\SubCategory\GetList;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Query\SubCategory\GetList::class)]
final class GetListTest extends MockeryTestCase
{
    public function testGetSet(): void
    {
        $sut = GetList::create(
            [
                'isTaskCategory' => 'unit_Task',
                'isDocCategory' => 'unit_Doc',
                'isScanCategory' => 'unit_Scan',
                'category' => 'unit_Cat',
                'isOnlyWithItems' => 'unit_isOnlyWithItems',
            ]
        );

        $this->assertSame('unit_Task', $sut->getIsTaskCategory());
        $this->assertSame('unit_Doc', $sut->getIsDocCategory());
        $this->assertSame('unit_Scan', $sut->getIsScanCategory());
        $this->assertSame('unit_Cat', $sut->getCategory());
        $this->assertSame('unit_isOnlyWithItems', $sut->getIsOnlyWithItems());
    }
}
