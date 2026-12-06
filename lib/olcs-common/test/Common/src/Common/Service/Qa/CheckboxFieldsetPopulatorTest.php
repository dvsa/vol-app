<?php

declare(strict_types=1);

namespace CommonTest\Service\Qa;

use Common\Form\Elements\InputFilters\SingleCheckbox;
use Common\Service\Qa\CheckboxFactory;
use Common\Service\Qa\CheckboxFieldsetPopulator;
use Common\Service\Qa\TranslateableTextHandler;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Form\Fieldset;
use Laminas\Form\Form;

/**
 * CheckboxFieldsetPopulatorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class CheckboxFieldsetPopulatorTest extends MockeryTestCase
{
    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestPopulate')]
    public function testPopulate($checked): void
    {
        $notCheckedMessageOptions = [
            'key' => 'notCheckedMessageKey',
            'parameters' => [
                'notCheckedMessageParam1',
                'notCheckedMessageParam2'
            ],
        ];

        $translatedNotCheckedMessage = 'translatedNotCheckedMessage';

        $labelOptions = [
            'key' => 'labelKey',
            'parameters' => [
                'labelParam1',
                'labelParam2'
            ],
        ];

        $translatedLabel = 'translatedLabel';

        $options = [
            'checked' => $checked,
            'label' => $labelOptions,
            'notCheckedMessage' => $notCheckedMessageOptions,
        ];

        $expectedCheckboxAttributes = [
            'class' => 'input--qasinglecheckbox',
            'id' => 'qaElement',
        ];

        $expectedCheckboxOptions = [
            'not_checked_message' => $translatedNotCheckedMessage,
            'must_be_value' => '1',
            'checked_value' => '1',
        ];

        $checkbox = m::mock(SingleCheckbox::class);
        $checkbox->shouldReceive('setAttributes')
            ->with($expectedCheckboxAttributes)
            ->once()
            ->andReturnNull();
        $checkbox->shouldReceive('setLabel')
            ->with($translatedLabel)
            ->once()
            ->andReturnNull();
        $checkbox->shouldReceive('setLabelAttributes')
            ->with(['class' => 'form-control form-control--checkbox form-control--advanced'])
            ->once()
            ->andReturnNull();
        $checkbox->shouldReceive('setOptions')
            ->with($expectedCheckboxOptions)
            ->once()
            ->andReturnNull();
        $checkbox->shouldReceive('setChecked')
            ->with($checked)
            ->once()
            ->andReturnNull();

        $checkboxFactory = m::mock(CheckboxFactory::class);
        $checkboxFactory->shouldReceive('create')->with('qaElement')
            ->once()
            ->andReturn($checkbox);

        $translateableTextHandler = m::mock(TranslateableTextHandler::class);
        $translateableTextHandler->expects('translate')
            ->with($labelOptions)
            ->andReturn($translatedLabel);
        $translateableTextHandler->expects('translate')
            ->with($notCheckedMessageOptions)
            ->andReturn($translatedNotCheckedMessage);

        $fieldset = m::mock(Fieldset::class);
        $fieldset->shouldReceive('add')
            ->with($checkbox)
            ->once()
            ->andReturnNull();

        $form = m::mock(Form::class);

        $sut = new CheckboxFieldsetPopulator($checkboxFactory, $translateableTextHandler);
        $sut->populate($form, $fieldset, $options);
    }

    /**
     * @return \Iterator<(int | string), array<bool>>
     *
     * @psalm-return list{list{true}, list{false}}
     */
    public static function dpTestPopulate(): \Iterator
    {
        yield [true];
        yield [false];
    }
}
