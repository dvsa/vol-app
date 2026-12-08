<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Laminas\Form\ElementInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\Variation;
use Laminas\Form\Fieldset;
use Laminas\Form\Form;
use LmcRbacMvc\Service\AuthorizationService;

/**
 * Variation Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */
final class VariationTest extends MockeryTestCase
{
    private Variation $sut;

    #[\Override]
    public function setUp(): void
    {
        $formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);

        $this->sut = new Variation($formHelper, m::mock(AuthorizationService::class));
    }

    public function testAlterForm(): void
    {
        $form = m::mock(Form::class);
        $formActions = m::mock(Fieldset::class);

        $form->shouldReceive('has')->with('form-actions')->times(3)->andReturn(true);
        $form->shouldReceive('get')->with('form-actions')->times(4)->andReturn($formActions);

        $mockSave = m::mock(ElementInterface::class);
        $mockSave->shouldReceive('setLabel')->once()->with('internal.save.button')->andReturnNull();
        $mockSave->shouldReceive('setAttribute')->once()->with('class', 'govuk-button')->andReturnNull();

        $formActions->shouldReceive('has')->with('save')->twice()->andReturn(true);
        $formActions->shouldReceive('get')->with('save')->twice()->andReturn($mockSave);
        $formActions->expects('has')->with('saveAndContinue')->andReturn(true);
        $formActions->shouldReceive('remove')->once()->with('saveAndContinue')->andReturnNull();

        $this->sut->alterForm($form);
    }
}
