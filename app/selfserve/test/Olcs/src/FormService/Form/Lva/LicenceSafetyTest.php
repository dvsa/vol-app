<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Laminas\Form\Form;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\LicenceSafety;
use Common\FormService\FormServiceManager;
use Common\Service\Helper\FormHelperService;

/**
 * Licence Safety Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class LicenceSafetyTest extends MockeryTestCase
{
    private LicenceSafety $sut;

    private FormServiceManager&m\MockInterface $fsm;

    private FormHelperService&m\MockInterface $formHelper;

    #[\Override]
    public function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class)->makePartial();
        $this->fsm = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();

        $this->sut = new LicenceSafety($this->formHelper);
    }

    public function testGetForm(): void
    {
        $mockLicenceVehicles = m::mock(Form::class);
        $this->fsm->setService('lva-licence-vehicles_psv', $mockLicenceVehicles);

        $formActions = m::mock();
        $formActions->shouldReceive('get')
            ->with('save')
            ->andReturn(
                m::mock()
                ->shouldReceive('setAttribute')
                ->with('class', 'govuk-button')
                ->once()
                ->andReturnNull()
                ->getMock()
            )
            ->once()
            ->getMock();

        $mockForm = m::mock();
        $mockForm->expects('get')->with('form-actions')->andReturn($formActions);

        $this->formHelper->expects('createForm')
            ->with('Lva\Safety')
            ->andReturn($mockForm)
            ->shouldReceive('remove')
            ->with($mockForm, 'form-actions->cancel')
            ->once()
            ->andReturnNull()
            ->getMock();

        $this->sut->getForm();
    }
}
