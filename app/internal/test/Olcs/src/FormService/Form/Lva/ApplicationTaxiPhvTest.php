<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Common\Form\Form;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\ApplicationTaxiPhv;
use Laminas\Form\FieldsetInterface;

final class ApplicationTaxiPhvTest extends MockeryTestCase
{
    /** @var  ApplicationTaxiPhv */
    protected $sut;

    /** @var  m\MockInterface|\Common\Service\Helper\FormHelperService */
    protected $formHelper;

    #[\Override]
    public function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);
        $fsm = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();

        $this->sut = new ApplicationTaxiPhv($this->formHelper, m::mock(\LmcRbacMvc\Service\AuthorizationService::class));
    }

    public function testGetForm(): void
    {
        $formActions = m::mock(FieldsetInterface::class);
        $formActions->shouldReceive('has')->with('cancel')->andReturn(true)->once();
        $formActions->shouldReceive('remove')->once()->with('cancel')->once()->andReturnNull();
        $formActions->shouldReceive('has')->with('save')->andReturn(true)->once();
        $formActions->shouldReceive('remove')->with('save')->once()->andReturnNull();

        $form = m::mock(Form::class);
        $form->shouldReceive('has')->with('form-actions')->andReturn(true)->twice();
        $form->shouldReceive('get')->with('form-actions')->andReturn($formActions)->twice();

        $this->formHelper->shouldReceive('createForm')->once()
            ->with('Lva\TaxiPhv')
            ->andReturn($form);

        $this->sut->getForm();
    }
}
