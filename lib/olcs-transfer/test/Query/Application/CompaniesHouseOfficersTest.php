<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Query\Application;

use Dvsa\Olcs\Transfer\Query\Application\CompaniesHouseOfficers;
use Dvsa\OlcsTest\Transfer\Query\QueryTest;
use PHPUnit\Framework\TestCase;

final class CompaniesHouseOfficersTest extends TestCase
{
    use QueryTest;

    protected function createBlankDto()
    {
        return new CompaniesHouseOfficers();
    }

    protected function getOptionalDtoFields()
    {
        return ['officer'];
    }

    protected function getValidFieldValues()
    {
        return [
            'id' => ['1', '1533392'],
            'officer' => ['aB1cD2eF3gH4iJ5kL6mN7oP8qR9', 'Zy9_xW8vU7tS6rQ5pO4nM3lK2-j', 'a-b'],
        ];
    }

    protected function getInvalidFieldValues()
    {
        return [
            'id' => [0],
            'officer' => ['a/b', '../x', 'a b', str_repeat('a', 65)],
        ];
    }

    protected function getFilterTransformations()
    {
        return [
            'id' => [[99, '99']],
            'officer' => [[' abc ', 'abc']],
        ];
    }
}
