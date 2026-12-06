<?php

declare(strict_types=1);

namespace CommonTest\Service\Qa\Custom\Ecmt;

use Common\Service\Qa\Custom\Ecmt\RestrictedCountriesFieldsetPopulator;
use Common\Service\Qa\Custom\Ecmt\YesNoRadio;
use Common\Service\Qa\Custom\Ecmt\YesNoRadioFactory;
use Common\Service\Qa\Custom\Ecmt\RestrictedCountriesMultiCheckbox;
use Common\Service\Qa\Custom\Ecmt\RestrictedCountriesMultiCheckboxFactory;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Form\Fieldset;
use Laminas\Form\Form;

/**
 * RestrictedCountriesFieldsetPopulatorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class RestrictedCountriesFieldsetPopulatorTest extends MockeryTestCase
{
    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestPopulate')]
    public function testPopulate($options, $expectedValueOptions, $expectedSetValue): void
    {
        $fieldsetName = 'fieldset12';
        $yesNoRadioName = 'restrictedCountries';
        $multiCheckboxName = 'yesContent';

        $form = m::mock(Form::class);

        $yesNoRadio = m::mock(YesNoRadio::class);
        $yesNoRadio->shouldReceive('setStandardValueOptions')
            ->withNoArgs()
            ->once()
            ->andReturnNull();
        $yesNoRadio->shouldReceive('setValue')
            ->with($expectedSetValue)
            ->once()
            ->andReturnNull();

        $restrictedCountriesMultiCheckbox = m::mock(RestrictedCountriesMultiCheckbox::class);
        $restrictedCountriesMultiCheckbox->shouldReceive('setValueOptions')
            ->with($expectedValueOptions)
            ->once()
            ->andReturnNull();

        $fieldset = m::mock(Fieldset::class);
        $fieldset->shouldReceive('setOption')
            ->with('radio-element', 'restrictedCountries')
            ->once()
            ->andReturnNull();
        $fieldset->shouldReceive('add')
            ->with($yesNoRadio)
            ->once()
            ->ordered()
            ->andReturnNull();
        $fieldset->shouldReceive('add')
            ->with($restrictedCountriesMultiCheckbox)
            ->once()
            ->ordered()
            ->andReturnNull();

        $fieldset->shouldReceive('setLabel')
            ->with('question.key')
            ->once()
            ->andReturnNull();
        $fieldset->shouldReceive('setLabelAttributes')
            ->with(['class' => 'govuk-visually-hidden'])
            ->once()
            ->andReturnNull();

        $yesNoRadioFactory = m::mock(YesNoRadioFactory::class);
        $yesNoRadioFactory->shouldReceive('create')
            ->with($yesNoRadioName)
            ->once()
            ->andReturn($yesNoRadio);

        $restrictedCountriesMultiCheckboxFactory = m::mock(RestrictedCountriesMultiCheckboxFactory::class);
        $restrictedCountriesMultiCheckboxFactory->shouldReceive('create')
            ->with($multiCheckboxName)
            ->once()
            ->andReturn($restrictedCountriesMultiCheckbox);

        $yesNoRadio->shouldReceive('setOption')
            ->with('yesContentElement', $restrictedCountriesMultiCheckbox)
            ->once()
            ->andReturnNull();

        $restrictedCountriesFieldsetPopulator = new RestrictedCountriesFieldsetPopulator(
            $yesNoRadioFactory,
            $restrictedCountriesMultiCheckboxFactory
        );

        $restrictedCountriesFieldsetPopulator->populate($form, $fieldset, $options);
    }

    /**
     * @return \Iterator<(int | string), array<(array<(array<(array<(bool | string)> | bool | string)> | bool | string | null)> | string | null)>>
     *
     * @psalm-return list{array{options: array{yesNo: null, questionKey: 'question.key', countries: array<never, never>}, expectedValueOptions: array<never, never>, expectedSetValue: null}, array{options: array{yesNo: false, questionKey: 'question.key', countries: array<never, never>}, expectedValueOptions: array<never, never>, expectedSetValue: 'N'}, array{options: array{yesNo: true, questionKey: 'question.key', countries: list{array{code: 'GR', labelTranslationKey: 'Greece', checked: true}, array{code: 'HU', labelTranslationKey: 'Hungary', checked: false}, array{code: 'IT', labelTranslationKey: 'Italy', checked: true}}}, expectedValueOptions: list{array{value: 'GR', label: 'Greece', selected: true, attributes: array{id: 'RestrictedCountriesList'}}, array{value: 'HU', label: 'Hungary', selected: false}, array{value: 'IT', label: 'Italy', selected: true}}, expectedSetValue: 'Y'}}
     */
    public static function dpTestPopulate(): \Iterator
    {
        yield [
            'options' => [
                'yesNo' => null,
                'questionKey' => 'question.key',
                'countries' => [],
            ],
            'expectedValueOptions' => [],
            'expectedSetValue' => null,
        ];
        yield [
            'options' => [
                'yesNo' => false,
                'questionKey' => 'question.key',
                'countries' => [],
            ],
            'expectedValueOptions' => [],
            'expectedSetValue' => 'N',
        ];
        yield [
            'options' => [
                'yesNo' => true,
                'questionKey' => 'question.key',
                'countries' => [
                    [
                        'code' => 'GR',
                        'labelTranslationKey' => 'Greece',
                        'checked' => true
                    ],
                    [
                        'code' => 'HU',
                        'labelTranslationKey' => 'Hungary',
                        'checked' => false
                    ],
                    [
                        'code' => 'IT',
                        'labelTranslationKey' => 'Italy',
                        'checked' => true
                    ],
                ],
            ],
            'expectedValueOptions' => [
                [
                    'value' => 'GR',
                    'label' => 'Greece',
                    'selected' => true,
                    'attributes' => [
                        'id' => 'RestrictedCountriesList',
                    ],
                ],
                [
                    'value' => 'HU',
                    'label' => 'Hungary',
                    'selected' => false
                ],
                [
                    'value' => 'IT',
                    'label' => 'Italy',
                    'selected' => true
                ],
            ],
            'expectedSetValue' => 'Y',
        ];
    }
}
