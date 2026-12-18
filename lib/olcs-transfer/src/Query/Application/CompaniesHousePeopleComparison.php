<?php

declare(strict_types=1);

namespace Dvsa\Olcs\Transfer\Query\Application;

use Dvsa\Olcs\Transfer\FieldType\Traits\Identity;
use Dvsa\Olcs\Transfer\Query\AbstractQuery;
use Dvsa\Olcs\Transfer\Util\Attribute as Transfer;

#[Transfer\RouteName('backend/application/single/people/companies-house-comparison')]
class CompaniesHousePeopleComparison extends AbstractQuery
{
    use Identity;
}
