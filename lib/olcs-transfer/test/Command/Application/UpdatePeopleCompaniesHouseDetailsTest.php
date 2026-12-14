<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Application;

use Dvsa\Olcs\Transfer\Command\Application\UpdatePeopleCompaniesHouseDetails;
use Dvsa\OlcsTest\Transfer\Command\CommandTest;
use PHPUnit\Framework\TestCase;

final class UpdatePeopleCompaniesHouseDetailsTest extends TestCase
{
    use CommandTest;

    protected function createBlankDto()
    {
        return new UpdatePeopleCompaniesHouseDetails();
    }

    protected function getOptionalDtoFields()
    {
        return ['details'];
    }

    protected function getValidFieldValues()
    {
        return [
            'id' => ['1', '1533392'],
            'details' => ['One director resigned last week.', str_repeat('a', 4000)],
        ];
    }

    protected function getInvalidFieldValues()
    {
        return [
            'id' => [0],
            'details' => [str_repeat('a', 4001)],
        ];
    }

    protected function getFilterTransformations()
    {
        return [
            'id' => [[99, '99']],
            'details' => [[' text ', 'text']],
        ];
    }
}
