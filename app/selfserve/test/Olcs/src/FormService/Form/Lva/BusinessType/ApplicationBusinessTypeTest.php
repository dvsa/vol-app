<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva\BusinessType;

use Common\Service\Helper\FormHelperService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\BusinessType\ApplicationBusinessType;
use Laminas\Form\Form;
use Laminas\Form\Element;
use OlcsTest\FormService\Form\Lva\Traits\ButtonsAlterations;
use LmcRbacMvc\Service\AuthorizationService;
use Laminas\Form\FieldsetInterface;
use Common\FormService\FormServiceManager;
use Common\Service\Helper\GuidanceHelperService;

final class ApplicationBusinessTypeTest extends MockeryTestCase
{
    use ButtonsAlterations;

    private ApplicationBusinessType $sut;

    private FormServiceManager&m\MockInterface $fsm;

    private FormHelperService&m\MockInterface $fh;

    private GuidanceHelperService&m\MockInterface $guidanceHelper;

    #[\Override]
    public function setUp(): void
    {
        $this->fsm = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();
        $this->fh = m::mock(FormHelperService::class)->makePartial();
        $authService = m::mock(AuthorizationService::class);
        $this->guidanceHelper = m::mock(\Common\Service\Helper\GuidanceHelperService::class);

        $this->sut = new ApplicationBusinessType($this->fh, $authService, $this->guidanceHelper, $this->fsm);
    }

    public function testGetFormWithoutInforceLicencesOrWithNoSubmittedLicenceApplication(): void
    {
        $inForceLicences = false;
        $hasOrganisationSubmittedLicenceApplication = false;

        $mockForm = m::mock(Form::class);
        $this->mockAlterButtons($mockForm, $this->fh);

        $this->fh->shouldReceive('createForm')
            ->once()
            ->with('Lva\BusinessType')
            ->andReturn($mockForm);

        $mockApplication = m::mock(Form::class);
        $mockApplication->shouldAllowMockingMethod('alterForm')->shouldReceive('alterForm')
            ->once()
            ->with($mockForm)
            ->andReturnNull();

        $this->fsm->setService('lva-application', $mockApplication);

        $form = $this->sut->getForm($inForceLicences, $hasOrganisationSubmittedLicenceApplication);

        $this->assertSame($mockForm, $form);
    }

    public function testGetFormWithInforceLicences(): void
    {
        $inForceLicences = true;
        $hasOrganisationSubmittedLicenceApplication = false;

        $mockElement = m::mock(Element::class);

        $formActions = m::mock(FieldsetInterface::class);
        $formActions->expects('has')->with('cancel')->andReturn(true);

        $formActions->shouldReceive('remove')->once()->with('cancel')->andReturnNull();

        $formActions->shouldReceive('get')
            ->with('save')
            ->andReturn(
                m::mock(Element::class)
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

        $mockForm = m::mock(Form::class);
        $mockForm->expects('get')->with('data')
            ->andReturn(
                m::mock(FieldsetInterface::class)->expects('get')
                    ->with('type')
                    ->andReturn($mockElement)
                    ->getMock()
            );

        $mockForm->expects('has')->with('form-actions')->andReturn(true);
        $mockForm->shouldReceive('get')->with('form-actions')->times(4)->andReturn($formActions);

        $this->fh->shouldReceive('createForm')
            ->once()
            ->with('Lva\BusinessType')
            ->andReturn($mockForm)
            ->shouldReceive('lockElement')
            ->once()
            ->with($mockElement, 'business-type.locked')
            ->andReturnNull()
            ->shouldReceive('disableElement')
            ->once()
            ->with($mockForm, 'data->type')
            ->andReturnNull();

        $mockApplication = m::mock(Form::class);
        $mockApplication->shouldAllowMockingMethod('alterForm')->shouldReceive('alterForm')
            ->once()
            ->with($mockForm)
            ->andReturnNull();

        $this->fsm->setService('lva-application', $mockApplication);

        $this->guidanceHelper
            ->shouldReceive('append')
            ->with('business-type.locked.message')
            ->once()
            ->andReturnNull();

        $form = $this->sut->getForm($inForceLicences, $hasOrganisationSubmittedLicenceApplication);

        $this->assertSame($mockForm, $form);
    }

    public function testGetFormWithSubmittedLicenceApplication(): void
    {
        $inForceLicences = false;
        $hasOrganisationSubmittedLicenceApplication = true;

        $mockElement = m::mock(Element::class);

        $formActions = m::mock(FieldsetInterface::class);
        $formActions->expects('has')->with('cancel')->andReturn(true);

        $formActions->shouldReceive('remove')->once()->with('cancel')->andReturnNull();

        $formActions->shouldReceive('get')
            ->with('save')
            ->andReturn(
                m::mock(Element::class)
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

        $mockForm = m::mock(Form::class);
        $mockForm->expects('get')->with('data')
            ->andReturn(
                m::mock(FieldsetInterface::class)->expects('get')
                    ->with('type')
                    ->andReturn($mockElement)
                    ->getMock()
            );

        $mockForm->expects('has')->with('form-actions')->andReturn(true);
        $mockForm->shouldReceive('get')->with('form-actions')->times(4)->andReturn($formActions);

        $this->fh->shouldReceive('createForm')
            ->once()
            ->with('Lva\BusinessType')
            ->andReturn($mockForm)
            ->shouldReceive('lockElement')
            ->once()
            ->with($mockElement, 'business-type.locked')
            ->andReturnNull()
            ->shouldReceive('disableElement')
            ->once()
            ->with($mockForm, 'data->type')
            ->andReturnNull();

        $mockApplication = m::mock(Form::class);
        $mockApplication->shouldAllowMockingMethod('alterForm')->shouldReceive('alterForm')
            ->once()
            ->with($mockForm)
            ->andReturnNull();

        $this->fsm->setService('lva-application', $mockApplication);

        $this->guidanceHelper
                    ->shouldReceive('append')
                    ->with('business-type.locked.message')
                    ->once()
                    ->andReturnNull()
                    ->getMock();

        $form = $this->sut->getForm($inForceLicences, $hasOrganisationSubmittedLicenceApplication);

        $this->assertSame($mockForm, $form);
    }
}
