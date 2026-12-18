<?php

declare(strict_types=1);

namespace Dvsa\Olcs\Transfer\Query\Person;

use Dvsa\Olcs\Transfer\FieldType\Traits\Identity;
use Dvsa\Olcs\Transfer\Query\AbstractQuery;
use Dvsa\Olcs\Transfer\Util\Attribute as Transfer;

#[Transfer\RouteName('backend/person/single/companies-house-disqualifications')]
class CompaniesHouseDisqualifications extends AbstractQuery
{
    use Identity;
}
