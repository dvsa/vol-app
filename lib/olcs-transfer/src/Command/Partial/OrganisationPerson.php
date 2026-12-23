<?php

namespace Dvsa\Olcs\Transfer\Command\Partial;

use Dvsa\Olcs\Transfer\Util\Attribute as Transfer;

class OrganisationPerson extends Person
{
    #[Transfer\Filter('Laminas\Filter\StringTrim')]
    #[Transfer\Validator('Dvsa\Olcs\Transfer\Validators\DateOfBirth')]
    #[Transfer\Optional]
    protected $birthDate;
}
