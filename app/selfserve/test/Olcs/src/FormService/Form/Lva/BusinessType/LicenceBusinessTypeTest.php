<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva\BusinessType;

use Common\Form\Elements\InputFilters\Lva\BackToLicenceActionLink;
use Common\Service\Helper\FormHelperService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\BusinessType\LicenceBusinessType;
use Laminas\Form\Form;
use Laminas\Form\Element;
use LmcRbacMvc\Service\AuthorizationService;
use Laminas\Form\FieldsetInterface;
use Common\FormService\FormServiceManager;
use Common\Service\Helper\GuidanceHelperService;

final class LicenceBusinessTypeTest extends MockeryTestCase
{
    private LicenceBusinessType $sut;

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
        $this->sut = new LicenceBusinessType($this->fh, $authService, $this->guidanceHelper, $this->fsm);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetForm')]
    public function testGetForm(bool $hasInforceLicences, bool $hasOrganisationSubmittedLicenceApplication): void
    {
        $mockElement = m::mock(Element::class);

        $formActions = m::mock(FieldsetInterface::class);
        $formActions->expects('has')->with('save')->andReturn(true);
        $formActions->expects('has')->with('saveAndContinue')->andReturn(true);
        $formActions->expects('has')->with('cancel')->andReturn(true);

        $formActions->shouldReceive('remove')->once()->with('save')->andReturnNull();
        $formActions->shouldReceive('remove')->once()->with('saveAndContinue')->andReturnNull();
        $formActions->shouldReceive('remove')->once()->with('cancel')->andReturnNull();

        $formActions->shouldReceive('add')->once()->with(m::type(BackToLicenceActionLink::class))->andReturnNull();

        $mockForm = m::mock(Form::class);
        $mockForm->expects('get')->with('data')
            ->andReturn(
                m::mock(FieldsetInterface::class)->expects('get')
                    ->with('type')
                    ->andReturn($mockElement)
                    ->getMock()
            );

        $mockForm->shouldReceive('has')->with('form-actions')->times(3)->andReturn(true);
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
            ->andReturnNull()
            ->shouldReceive('remove')
            ->with($mockForm, 'form-actions')
            ->once()
            ->andReturnNull()
            ->getMock();

        $mockLicence = m::mock(Form::class);
        $mockLicence->shouldAllowMockingMethod('alterForm')->shouldReceive('alterForm')
            ->once()
            ->with($mockForm)
            ->andReturnNull();

        $this->guidanceHelper
                    ->shouldReceive('append')
                    ->with('business-type.locked.message')
                    ->once()
                    ->andReturnNull();

        $this->fsm->setService('lva-licence', $mockLicence);

        $form = $this->sut->getForm($hasInforceLicences, $hasOrganisationSubmittedLicenceApplication);

        $this->assertSame($mockForm, $form);
    }

    /**
     * @return \Iterator<(int | string), array<bool>>
     *
     * @psalm-return list{list{true, true}, list{true, false}, list{false, true}, list{false, false}}
     */
    public static function dpGetForm(): \Iterator
    {
        yield [
            true, true
        ];
        yield [
            true, false
        ];
        yield [
            false, true
        ];
        yield [
            false, false
        ];
    }
}
