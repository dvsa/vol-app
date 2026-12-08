<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva\ConditionsUndertakings;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\FormService\Form\Lva\ConditionsUndertakings\ApplicationConditionsUndertakings as Sut;
use Laminas\Form\Form;
use LmcRbacMvc\Service\AuthorizationService;
use Laminas\Form\FieldsetInterface;
use Common\Service\Helper\FormHelperService;

/**
 * Application Conditions Undertakings Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ApplicationConditionsUndertakingsTest extends MockeryTestCase
{
    private Sut $sut;

    private FormHelperService&m\MockInterface $formHelper;

    #[\Override]
    protected function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);
        $fsm = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();
        $authService = m::mock(AuthorizationService::class);

        $this->sut = new Sut($this->formHelper, $authService);
    }

    public function testGetForm(): void
    {
        $formActions = m::mock(FieldsetInterface::class);
        $formActions->expects('has')->with('save')->andReturn(true);
        $formActions->shouldReceive('remove')->once()->with('save')->andReturnNull();
        $formActions->expects('has')->with('cancel')->andReturn(true);
        $formActions->shouldReceive('remove')->once()->with('cancel')->andReturnNull();

        $form = m::mock(\Common\Form\Form::class);
        $form->shouldReceive('has')->with('form-actions')->twice()->andReturn(true);
        $form->shouldReceive('get')->with('form-actions')->twice()->andReturn($formActions);

        $this->formHelper->shouldReceive('createForm')->once()
            ->with('Lva\ConditionsUndertakings')
            ->andReturn($form);

        $this->sut->getForm();
    }
}
