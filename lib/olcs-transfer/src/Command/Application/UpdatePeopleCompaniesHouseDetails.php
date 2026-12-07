<?php

declare(strict_types=1);

namespace Dvsa\Olcs\Transfer\Command\Application;

use Dvsa\Olcs\Transfer\Command\AbstractCommand;
use Dvsa\Olcs\Transfer\FieldType\Traits\Identity;
use Dvsa\Olcs\Transfer\Util\Attribute as Transfer;

#[Transfer\RouteName('backend/application/single/people/companies-house-details')]
#[Transfer\Method('PUT')]
final class UpdatePeopleCompaniesHouseDetails extends AbstractCommand
{
    use Identity;

    #[Transfer\Optional]
    #[Transfer\Filter('Laminas\Filter\StringTrim')]
    #[Transfer\Validator('Laminas\Validator\StringLength', options: ['max' => 4000])]
    protected $details;

    public function getDetails()
    {
        return $this->details;
    }
}
