<?php

namespace Common\Form\Model\Form\Lva\Fieldset;

use Laminas\Form\Annotation as Form;

#[Form\Name('companiesHouse')]
class PeopleCompaniesHouse
{
    #[Form\Type('TextArea')]
    #[Form\Attributes(['class' => 'long', 'id' => 'peopleCompaniesHouseDetails'])]
    #[Form\Options(['label' => 'lva-people-companies-house.details.label', 'hint' => 'lva-people-companies-house.details.hint', 'hint-position' => 'above'])]
    #[Form\Required(false)]
    #[Form\Filter('Laminas\Filter\StringTrim')]
    #[Form\Validator('Laminas\Validator\StringLength', options: ['max' => 4000])]
    public $details;
}
