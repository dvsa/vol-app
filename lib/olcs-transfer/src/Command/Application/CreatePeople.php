<?php

namespace Dvsa\Olcs\Transfer\Command\Application;

use Dvsa\Olcs\Transfer\Command\AbstractPeople;
use Dvsa\Olcs\Transfer\Util\Attribute as Transfer;

#[Transfer\RouteName('backend/application/single/people')]
#[Transfer\Method('POST')]
final class CreatePeople extends AbstractPeople
{
    #[Transfer\Optional]
    #[Transfer\Filter('Laminas\Filter\StringTrim')]
    #[Transfer\Validator('Laminas\Validator\Regex', options: ['pattern' => '/^[A-Za-z0-9_-]{1,64}$/'])]
    protected $companiesHouseOfficer;

    public function getCompaniesHouseOfficer()
    {
        return $this->companiesHouseOfficer;
    }
}
