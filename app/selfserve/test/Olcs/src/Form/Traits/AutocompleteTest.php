<?php

declare(strict_types=1);

namespace OlcsTest\Form\Traits;

use Laminas\Form\Element;
use Laminas\Form\Element\DateSelect;
use Laminas\Form\Fieldset;
use Olcs\Form\Traits\Autocomplete;
use PHPUnit\Framework\TestCase;

final class AutocompleteTest extends TestCase
{
    public function testPersonAutocompleteWorksWithAnyFieldsetName(): void
    {
        $helper = new class {
            use Autocomplete {
                addPersonAutocomplete as public;
            }
        };
        $person = new Fieldset('details');
        $person->add(new Element('forename'));
        $person->add(new Element('familyName'));
        $birthDate = new DateSelect('birthDate');
        $person->add($birthDate);

        $helper->addPersonAutocomplete($person);

        self::assertSame('given-name', $person->get('forename')->getAttribute('autocomplete'));
        self::assertSame('family-name', $person->get('familyName')->getAttribute('autocomplete'));
        self::assertSame('bday-day', $birthDate->getDayElement()->getAttribute('autocomplete'));
        self::assertSame('bday-month', $birthDate->getMonthElement()->getAttribute('autocomplete'));
        self::assertSame('bday-year', $birthDate->getYearElement()->getAttribute('autocomplete'));
    }

    public function testBirthDateAutocompleteWorksWithoutNameFields(): void
    {
        $helper = new class {
            use Autocomplete {
                addBirthDateAutocomplete as public;
            }
        };
        $birthDate = new DateSelect('birthDate');
        $value = ['day' => '5', 'month' => '6', 'year' => '1990'];
        $birthDate->setValue($value);

        $helper->addBirthDateAutocomplete($birthDate);

        self::assertSame('bday-day', $birthDate->getDayElement()->getAttribute('autocomplete'));
        self::assertSame('bday-month', $birthDate->getMonthElement()->getAttribute('autocomplete'));
        self::assertSame('bday-year', $birthDate->getYearElement()->getAttribute('autocomplete'));
        self::assertSame('1990-06-05', $birthDate->getValue());
    }
}
