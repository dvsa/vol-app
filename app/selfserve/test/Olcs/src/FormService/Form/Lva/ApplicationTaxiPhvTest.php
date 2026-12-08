<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Laminas\Form\Form;
use Olcs\FormService\Form\Lva\ApplicationTaxiPhv;
use Common\Service\Helper\FormHelperService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use OlcsTest\FormService\Form\Lva\Traits\ButtonsAlterations;
use LmcRbacMvc\Service\AuthorizationService;
use Laminas\Form\FieldsetInterface;

/**
 * Application Taxi Phv Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ApplicationTaxiPhvTest extends MockeryTestCase
{
    use ButtonsAlterations;

    /**
     * @var ApplicationTaxiPhv
     */
    private $sut;

    /**
     * @var FormHelperService
     */
    private $formHelper;

    #[\Override]
    public function setUp(): void
    {
        $this->formHelper = m::mock(FormHelperService::class);
        $this->sut = new ApplicationTaxiPhv($this->formHelper, m::mock(AuthorizationService::class));
    }

    public function testGetForm(): void
    {
        $formActions = m::mock(FieldsetInterface::class);
        $formActions->expects('has')->with('cancel')->andReturn(true);

        $formActions->expects('remove')->with('cancel')->andReturnNull();

        $form = m::mock(Form::class);
        $this->mockAlterButtons($form, $this->formHelper, $formActions);
        $form->expects('has')->with('form-actions')->andReturn(true);

        $this->formHelper->shouldReceive('createForm')->once()->with('Lva\TaxiPhv')
            ->andReturn($form);

        $this->sut->getForm();
    }
}
