<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Laminas\Form\ElementInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\FormService\Form\Lva\Licence;
use Laminas\Form\FieldsetInterface;

final class LicenceTest extends MockeryTestCase
{
    private Licence $sut;

    #[\Override]
    protected function setUp(): void
    {
        $formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);
        $authService = m::mock(\LmcRbacMvc\Service\AuthorizationService::class);
        $this->sut = new Licence($formHelper, $authService);
    }

    public function testAlterForm(): void
    {
        $form = m::mock(\Laminas\Form\Form::class);

        $form->shouldReceive('has')
            ->with('form-actions')->twice()
            ->andReturn(true)
            ->shouldReceive('get')
            ->with('form-actions')->twice()
            ->andReturn(
                m::mock(FieldsetInterface::class)
                    ->expects('has')
                    ->with('saveAndContinue')
                    ->andReturn(true)
                    ->shouldReceive('has')
                    ->with('save')->once()
                    ->andReturn(true)
                    ->shouldReceive('get')
                    ->with('save')->once()
                    ->andReturn(
                        m::mock(ElementInterface::class)
                            ->shouldReceive('setAttribute')
                            ->once()
                            ->with('class', 'govuk-button')
                            ->andReturnNull()
                            ->getMock()
                    )
                    ->shouldReceive('remove')
                    ->once()
                    ->with('saveAndContinue')
                    ->andReturnNull()
                    ->getMock()
            );

        $this->assertNull($this->sut->alterForm($form));
    }
}
