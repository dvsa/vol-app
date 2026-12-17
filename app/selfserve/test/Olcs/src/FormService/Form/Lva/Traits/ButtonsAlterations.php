<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva\Traits;

use Laminas\Form\ElementInterface;
use Mockery as m;
use Laminas\Form\FieldsetInterface;
use Laminas\Form\Element;

/**
 * Buttons alterations
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
trait ButtonsAlterations
{
    protected function mockAlterButtons(m\MockInterface $form, m\MockInterface $formHelper, ?m\MockInterface $formActions = null): void
    {
        if ($formActions === null) {
            $formActions = m::mock(FieldsetInterface::class);
        }
        $formActions
            ->shouldAllowMockingMethod('get')->shouldReceive('get')
            ->with('saveAndContinue')
            ->andReturn(
                m::mock(ElementInterface::class)
                    ->shouldReceive('setLabel')
                    ->with('lva.external.save_and_continue.button')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->getMock()->shouldAllowMockingMethod('get')->shouldReceive('get')
            ->with('save')->times(3)
            ->andReturn(
                m::mock(Element::class)
                    ->shouldReceive('setLabel')
                    ->with('lva.external.save_and_return.link')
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
            ->getMock();

        $form->shouldReceive('get')
            ->with('form-actions')
            ->andReturn($formActions)
            ->getMock();

        $formHelper->shouldReceive('remove')
            ->with($form, 'form-actions->cancel')
            ->once()
            ->andReturnNull()
            ->getMock();
    }
}
