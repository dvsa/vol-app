<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\Person;

use Dvsa\Olcs\Transfer\Query\Person\CompaniesHouseDisqualifications;
use Dvsa\OlcsTest\Transfer\Query\QueryTest;
use PHPUnit\Framework\TestCase;

final class CompaniesHouseDisqualificationsTest extends TestCase
{
    use QueryTest;

    protected function createBlankDto()
    {
        return new CompaniesHouseDisqualifications();
    }

    protected function getOptionalDtoFields()
    {
        return [];
    }

    protected function getValidFieldValues()
    {
        return [
            'id' => ['1', '1475001'],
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
