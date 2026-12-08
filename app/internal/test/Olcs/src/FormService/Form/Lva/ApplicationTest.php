<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\Application;
use Laminas\Form\Fieldset;
use Laminas\Form\Form;
use LmcRbacMvc\Service\AuthorizationService;
use Laminas\Form\ElementInterface;

/**
 * Application Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */
final class ApplicationTest extends MockeryTestCase
{
    private Application $sut;

    #[\Override]
    public function setUp(): void
    {
        $formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);
        $this->sut = new Application($formHelper, m::mock(AuthorizationService::class));
    }

    public function testAlterForm(): void
    {
        $form = m::mock(Form::class);
        $formActions = m::mock(Fieldset::class);

        $form->expects('has')->with('form-actions')->andReturn(true);
        $form->shouldReceive('get')->with('form-actions')->twice()->andReturn($formActions);

        $formActions->expects('has')->with('save')->andReturn(true);
        $get = m::mock(ElementInterface::class);
        $formActions->expects('get')->with('save')->andReturn($get);
        $get->shouldReceive('setLabel')->once()->with('internal.save.button')->andReturnNull();

        $this->sut->alterForm($form);
    }
}
