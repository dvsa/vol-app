<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\IrhpApplication;

use Dvsa\Olcs\Transfer\Query\IrhpApplication\Documents;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Query\IrhpApplication\Documents::class)]
final class DocumentsTest extends \PHPUnit\Framework\TestCase
{
    public function testStructure(): void
    {
        $irhpApplicationId = 30;
        $category = 25;
        $subCategory = 40;

        $sut = Documents::create(
            [
                'id' => $irhpApplicationId,
                'category' => $category,
                'subCategory' => $subCategory,
            ]
        );
        $this->assertEquals($irhpApplicationId, $sut->getId());
        $this->assertEquals($category, $sut->getCategory());
        $this->assertEquals($subCategory, $sut->getSubCategory());
        $this->assertEquals(
            [
                'id' => $irhpApplicationId,
                'category' => $category,
                'subCategory' => $subCategory,
            ],
            $sut->getArrayCopy()
        );
    }
}
