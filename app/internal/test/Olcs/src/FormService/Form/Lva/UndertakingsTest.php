<?php

declare(strict_types=1);

/**
 * Undertakings (Declarations) Form Service Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */

namespace OlcsTest\FormService\Form\Lva;

use Laminas\Form\ElementInterface;
use Mockery as m;
use Olcs\FormService\Form\Lva\Undertakings;
use Laminas\Form\FieldsetInterface;

/**
 * Undertakings (Declarations) Form Service Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */
final class UndertakingsTest extends AbstractLvaFormServiceTestCase
{
    protected $classToTest = Undertakings::class;

    #[\Override]
    public function testGetForm(): void
    {
        // Mocks
        $mockForm = m::mock(\Common\Form\Form::class);

        $this->formHelper->expects('createForm')->with(\Lva\ApplicationUndertakings::class)
            ->andReturn($mockForm);

        $mockForm
            ->shouldReceive('get')
            ->with('form-actions')
            ->once()
            ->andReturn(
                m::mock(FieldsetInterface::class)
                    ->shouldReceive('get')
                    ->with('save')
                    ->once()
                    ->andReturn(
                        m::mock(ElementInterface::class)
                            ->shouldReceive('setLabel')
                            ->with('internal.save.button')
                            ->once()
                            ->andReturnNull()
                            ->getMock()
                    )
                    ->getMock()
            )
            ->getMock();

        $this->formHelper
            ->shouldReceive('remove')
            ->with($mockForm, 'interim')
            ->once()
            ->andReturnNull();

        $form = $this->sut->getForm();

        $this->assertSame($mockForm, $form);
    }
}
