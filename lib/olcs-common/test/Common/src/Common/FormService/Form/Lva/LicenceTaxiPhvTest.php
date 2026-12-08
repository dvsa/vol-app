<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Common\FormService\Form\Lva\LicenceTaxiPhv;
use Common\Service\Helper\FormHelperService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use LmcRbacMvc\Service\AuthorizationService;
use Laminas\Form\FieldsetInterface;

/**
 * Licence Taxi Phv Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class LicenceTaxiPhvTest extends MockeryTestCase
{
    /**
     * @var LicenceTaxiPhv
     */
    private $sut;

    /**
     * @var FormHelperService
     */
    private $formHelper;

    #[\Override]
    protected function setUp(): void
    {
        $this->formHelper = m::mock(FormHelperService::class);
        $authService = m::mock(AuthorizationService::class);

        $this->sut = new LicenceTaxiPhv($this->formHelper, $authService);
    }

    public function testGetForm(): void
    {
        $formActions = m::mock(FieldsetInterface::class);
        $formActions->expects('has')->with('save')->andReturn(true);
        $formActions->expects('has')->with('saveAndContinue')->andReturn(true);
        $formActions->shouldReceive('has')->with('cancel')->twice()->andReturn(true);

        $formActions->expects('remove')->with('save')->andReturnNull();
        $formActions->expects('remove')->with('saveAndContinue')->andReturnNull();
        $formActions->shouldReceive('remove')->with('cancel')->twice()->andReturnNull();

        $form = m::mock(\Common\Form\Form::class);
        $form->shouldReceive('has')->with('form-actions')->times(4)->andReturn(true);
        $form->shouldReceive('get')->with('form-actions')->times(4)->andReturn($formActions);

        $this->formHelper->shouldReceive('createForm')->once()->with('Lva\TaxiPhv')
            ->andReturn($form);

        $this->sut->getForm();
    }
}
