<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Common\Service\Helper\FormHelperService;
use Common\Service\Table\TableBuilder;
use Laminas\Form\ElementInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\LicenceTrailers;
use Laminas\Form\Form;
use Laminas\Http\Request;
use OlcsTest\FormService\Form\Lva\Traits\ButtonsAlterations;
use Laminas\Form\FieldsetInterface;

final class LicenceTrailersTest extends MockeryTestCase
{
    use ButtonsAlterations;

    private LicenceTrailers $sut;

    private FormHelperService&m\MockInterface $fh;

    #[\Override]
    public function setUp(): void
    {
        $this->fh = m::mock(FormHelperService::class)->makePartial();
        $this->sut = new LicenceTrailers($this->fh);
    }

    public function testAlterForm(): void
    {
        $mockRequest = m::mock(Request::class);
        $mockTable = m::mock(TableBuilder::class);

        $mockForm = m::mock(Form::class)
            ->shouldReceive('get')
            ->with('table')
            ->andReturn(
                m::mock(FieldsetInterface::class)
                ->shouldReceive('get')
                ->with('table')
                ->andReturn(
                    m::mock(ElementInterface::class)
                    ->shouldAllowMockingMethod('setTable')->shouldReceive('setTable')
                    ->with($mockTable)
                    ->once()
                    ->andReturnNull()
                    ->getMock()
                )
                ->once()
                ->getMock()
            )
            ->once()
            ->shouldReceive('get')
            ->with('form-actions')->once()
            ->andReturn(
                m::mock(FieldsetInterface::class)
                ->shouldReceive('get')
                ->with('save')
                ->andReturn(
                    m::mock(ElementInterface::class)
                    ->shouldReceive('setAttribute')
                    ->with('class', 'govuk-button')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
                )
                ->once()
                ->getMock()
            )
            ->getMock();

        $this->fh->shouldReceive('createFormWithRequest')
            ->once()
            ->with('Lva\Trailers', $mockRequest)
            ->andReturn($mockForm)
            ->shouldReceive('remove')
            ->with($mockForm, 'form-actions->saveAndContinue')
            ->once()
            ->andReturnNull()
            ->shouldReceive('remove')
            ->with($mockForm, 'form-actions->cancel')
            ->once()
            ->andReturnNull()
            ->getMock();

        $form = $this->sut->getForm($mockRequest, $mockTable);

        $this->assertSame($mockForm, $form);
    }
}
