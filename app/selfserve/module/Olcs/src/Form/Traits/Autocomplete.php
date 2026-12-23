<?php

namespace Olcs\Form\Traits;

use Laminas\Form\Element\DateSelect;
use Laminas\Form\ElementInterface;
use Laminas\Form\FieldsetInterface;

trait Autocomplete
{
    private function addPersonAutocomplete(FieldsetInterface $person): void
    {
        $person->get('forename')->setAttribute('autocomplete', 'given-name');
        $person->get('familyName')->setAttribute('autocomplete', 'family-name');
        $birthDate = $person->get('birthDate');
        $this->addBirthDateAutocomplete($birthDate);
    }

    private function addBirthDateAutocomplete(ElementInterface $field): void
    {
        $field->getDayElement()->setAttribute('autocomplete', 'bday-day');
        $field->getMonthElement()->setAttribute('autocomplete', 'bday-month');
        $field->getYearElement()->setAttribute('autocomplete', 'bday-year');
    }
}
