<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\Application;

use Dvsa\Olcs\Transfer\Query\Application\CompaniesHousePeopleComparison;
use Dvsa\OlcsTest\Transfer\Query\QueryTest;
use PHPUnit\Framework\TestCase;

final class CompaniesHousePeopleComparisonTest extends TestCase
{
    use QueryTest;

    protected function createBlankDto()
    {
        return new CompaniesHousePeopleComparison();
    }

    protected function getOptionalDtoFields()
    {
        return [];
    }

    protected function getValidFieldValues()
    {
        return [
            'id' => ['1', '1533392'],
        ];
    }

    protected function getInvalidFieldValues()
    {
        return [
            'id' => [0],
        ];
    }

    protected function getFilterTransformations()
    {
        return [
            'id' => [[99, '99']],
        ];
    }
}
