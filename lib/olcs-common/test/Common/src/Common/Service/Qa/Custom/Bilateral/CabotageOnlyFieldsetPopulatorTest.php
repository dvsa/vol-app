<?php

declare(strict_types=1);

namespace CommonTest\Service\Qa\Custom\Bilateral;

use Common\Service\Helper\TranslationHelperService;
use Common\Service\Qa\Custom\Bilateral\CabotageOnlyFieldsetPopulator;
use Common\Service\Qa\Custom\Bilateral\StandardYesNoValueOptionsGenerator;
use Common\Service\Qa\Custom\Bilateral\YesNoWithMarkupForNoPopulator;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Form\Fieldset;
use Laminas\Form\Form;

/**
 * CabotageOnlyFieldsetPopulatorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class CabotageOnlyFieldsetPopulatorTest extends MockeryTestCase
{
    public function testPopulate(): void
    {
        $cabotageOnlyNoBlurb = 'Cabotage only no blurb %s';

        $yesNo = 'yesNo';

        $countryName = 'Norway';
        $countryNameTranslated = 'NorwayTranslated';

        $options = [
            'yesNo' => $yesNo,
            'countryName' => $countryName
        ];

        $fieldset = m::mock(Fieldset::class);
        $fieldset->shouldReceive('setLabel')
            ->with('qanda.bilaterals.cabotage.question')
            ->once()
            ->andReturnNull();
        $fieldset->shouldReceive('setLabelAttributes')
            ->with(['class' => 'govuk-visually-hidden'])
            ->once()
            ->andReturnNull();

        $form = m::mock(Form::class);

        $translator = m::mock(TranslationHelperService::class);
        $translator->expects('translate')
            ->with('qanda.bilaterals.cabotage-only.no-blurb')
            ->andReturn($cabotageOnlyNoBlurb);
        $translator->expects('translate')
            ->with($countryName)
            ->andReturn($countryNameTranslated);

        $standardYesNoValueOptions = [
            'key1' => 'value1',
            'key2' => 'value2'
        ];

        $standardYesNoValueOptionsGenerator = m::mock(StandardYesNoValueOptionsGenerator::class);
        $standardYesNoValueOptionsGenerator->expects('generate')
            ->withNoArgs()
            ->andReturn($standardYesNoValueOptions);

        $yesNoWithMarkupForNoPopulator = m::mock(YesNoWithMarkupForNoPopulator::class);
        $yesNoWithMarkupForNoPopulator->shouldReceive('populate')
            ->with(
                $fieldset,
                $standardYesNoValueOptions,
                'Cabotage only no blurb NorwayTranslated',
                $yesNo,
                'qanda.bilaterals.cabotage.not-selected-message'
            )
            ->once()
            ->andReturnNull();

        $cabotageOnlyFieldsetPopulator = new CabotageOnlyFieldsetPopulator(
            $translator,
            $yesNoWithMarkupForNoPopulator,
            $standardYesNoValueOptionsGenerator
        );

        $cabotageOnlyFieldsetPopulator->populate($form, $fieldset, $options);
    }
}
