<?php

declare(strict_types=1);

namespace Dvsa\Olcs\Transfer\Query\Application;

use Dvsa\Olcs\Transfer\FieldType\Traits\Identity;
use Dvsa\Olcs\Transfer\Query\AbstractQuery;
use Dvsa\Olcs\Transfer\Util\Attribute as Transfer;

#[Transfer\RouteName('backend/application/single/people/companies-house-officers')]
class CompaniesHouseOfficers extends AbstractQuery
{
    use Identity;

    #[Transfer\Optional]
    #[Transfer\Filter('Laminas\Filter\StringTrim')]
    #[Transfer\Validator('Laminas\Validator\Regex', options: ['pattern' => '/^[A-Za-z0-9_-]{1,64}$/'])]
    protected $officer;

    public function getOfficer()
    {
        return $this->officer;
    }
}
