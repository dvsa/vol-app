<?php

declare(strict_types=1);

namespace CommonTest\Service\Qa\Custom\Bilateral;

use Common\Service\Qa\Custom\Bilateral\YesNoRadioOptionsApplier;
use Common\Service\Qa\Custom\Bilateral\Radio;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

final class YesNoRadioOptionsApplierTest extends MockeryTestCase
{
    public const array STANDARD_ATTRIBUTES = [
        'id' => 'yesNoRadio',
        'radios_wrapper_attributes' => [
            'id' => 'yesNoRadio',
            'class' => 'govuk-radios--conditional',
            'data-module' => 'radios',
        ]
    ];

    public const array VALUE_OPTIONS = [
        'yes' => [
            'label' => 'Yes',
            'value' => 'Y',
        ],
        'no' => [
            'label' => 'No',
            'value' => 'N',
        ]
    ];

    public const string NOT_SELECTED_MESSAGE = 'not.selected.message';

    public const string RADIO_VALUE = 'radioValue';

    public function testApplyTo(): void
    {
        $radio = m::mock(Radio::class);

        $radio->shouldReceive('setValue')
            ->with(self::RADIO_VALUE)
            ->once()
            ->andReturnNull();

        $radio->shouldReceive('setValueOptions')
            ->with(self::VALUE_OPTIONS)
            ->once()
            ->andReturnNull();

        $radio->shouldReceive('setAttributes')
            ->with(self::STANDARD_ATTRIBUTES)
            ->once()
            ->andReturnNull();

        $radio->shouldReceive('setOption')
            ->with('not_selected_message', self::NOT_SELECTED_MESSAGE)
            ->once()
            ->andReturnNull();

        $yesNoRadioOptionsApplier = new YesNoRadioOptionsApplier();
        $yesNoRadioOptionsApplier->applyTo($radio, self::VALUE_OPTIONS, self::RADIO_VALUE, self::NOT_SELECTED_MESSAGE);
    }
}
