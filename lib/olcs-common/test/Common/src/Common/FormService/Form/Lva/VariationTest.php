<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Laminas\Form\ElementInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\FormService\Form\Lva\Variation;
use LmcRbacMvc\Service\AuthorizationService;
use Laminas\Form\FieldsetInterface;

final class VariationTest extends MockeryTestCase
{
    private Variation $sut;

    #[\Override]
    protected function setUp(): void
    {
        $authService = m::mock(AuthorizationService::class);
        $formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);
        $this->sut = new Variation($formHelper, $authService);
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
