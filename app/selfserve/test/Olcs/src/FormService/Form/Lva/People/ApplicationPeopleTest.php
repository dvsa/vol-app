<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva\People;

use Laminas\Form\ElementInterface;
use Mockery as m;
use Common\Form\Form;
use Common\FormService\FormServiceManager;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\Service\Helper\FormHelperService;
use OlcsTest\FormService\Form\Lva\Traits\ButtonsAlterations;
use Olcs\FormService\Form\Lva\People\ApplicationPeople as Sut;
use Common\Form\Elements\Validators\TableRequiredValidator;
use LmcRbacMvc\Service\AuthorizationService;

/**
 * Application People Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ApplicationPeopleTest extends MockeryTestCase
{
    use ButtonsAlterations;

    /**
     * @var Sut
     */
    protected $sut;

    /**
     * @var FormHelperService|m\Mock
     */
    protected $formHelper;

    #[\Override]
    public function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);
        $fsm = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();

        $this->sut = new Sut($this->formHelper, m::mock(AuthorizationService::class));
    }

    public function testGetFormAndCanModify(): void
    {
        $formActions = m::mock(Form::class);
        $formActions->expects('has')->with('cancel')->andReturn(true);
        $formActions->shouldReceive('remove')->once()->with('cancel')->andReturnNull();

        $form = m::mock(Form::class);
        $form->expects('has')->with('form-actions')->andReturn(true);
        $form->shouldReceive('get')->with('form-actions')->times(5)->andReturn($formActions);

        $this->formHelper->shouldReceive('createForm')->once()
            ->with('Lva\People')
            ->andReturn($form);

        $this->mockAlterButtons($form, $this->formHelper, $formActions);

        $this->sut->getForm(['canModify' => true, 'isPartnership' => false]);
    }

    public function testGetFormAndCannotModify(): void
    {
        $formActions = m::mock(Form::class);
        $formActions->expects('has')->with('cancel')->andReturn(true);

        $formActions->shouldReceive('remove')->once()->with('cancel')->andReturnNull();

        $formActions->shouldReceive('get')
            ->with('save')
            ->andReturn(
                m::mock(ElementInterface::class)
                    ->shouldReceive('setLabel')
                    ->with('lva.external.return.link')
                    ->once()
                    ->andReturnNull()
                    ->shouldReceive('removeAttribute')
                    ->with('class')
                    ->once()
                    ->andReturnNull()
                    ->shouldReceive('setAttribute')
                    ->with('class', 'govuk-button govuk-button--secondary')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->times(3)
            ->getMock();

        $form = m::mock(Form::class);
        $form->expects('has')->with('form-actions')->andReturn(true);
        $form->shouldReceive('get')->with('form-actions')->times(4)->andReturn($formActions);

        $this->formHelper->shouldReceive('createForm')->once()
            ->with('Lva\People')
            ->andReturn($form);

        $this->sut->getForm(['canModify' => false, 'isPartnership' => false]);
    }

    public function testGetFormPartnership(): void
    {
        $formActions = m::mock(Form::class);
        $formActions->expects('has')->with('cancel')->andReturn(true);

        $formActions->shouldReceive('remove')->once()->with('cancel')->andReturnNull();

        $formActions->shouldReceive('get')
            ->with('save')
            ->andReturn(
                m::mock(ElementInterface::class)
                    ->shouldReceive('setLabel')
                    ->with('lva.external.return.link')
                    ->once()
                    ->andReturnNull()
                    ->shouldReceive('removeAttribute')
                    ->with('class')
                    ->once()
                    ->andReturnNull()
                    ->shouldReceive('setAttribute')
                    ->with('class', 'govuk-button govuk-button--secondary')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->times(3)
            ->getMock();

        $form = m::mock(Form::class);
        $form->expects('has')->with('form-actions')->andReturn(true);
        $form->shouldReceive('get')->with('form-actions')->times(4)->andReturn($formActions);

        $this->formHelper->shouldReceive('createForm')->once()
            ->with('Lva\People')
            ->andReturn($form)
            ->once()
            ->shouldReceive('removeValidator')
            ->with($form, 'table->rows', TableRequiredValidator::class)
            ->once()
            ->andReturnNull()
            ->shouldReceive('attachValidator')
            ->with($form, 'table->rows', m::type(TableRequiredValidator::class))
            ->once()
            ->andReturnNull()
            ->getMock();

        $this->sut->getForm(['canModify' => false, 'isPartnership' => true]);
    }
}
