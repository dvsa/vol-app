<?php

declare(strict_types=1);

namespace OlcsTest\Service\Data;

use CommonTest\Common\Service\Data\AbstractListDataServiceTestCase;
use Olcs\Service\Data\ScannerSubCategory;

#[\PHPUnit\Framework\Attributes\CoversClass(\Olcs\Service\Data\ScannerSubCategory::class)]
final class ScannerSubCategoryTest extends AbstractListDataServiceTestCase
{
    private ScannerSubCategory $sut;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sut = new ScannerSubCategory($this->abstractListDataServiceServices);
    }

    public function testFetchListData(): void
    {
        $this->assertSame(ScannerSubCategory::TYPE_IS_SCAN, $this->sut->getCategoryType());
    }
}
