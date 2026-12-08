<?php

declare(strict_types=1);

namespace CommonTest\Common\Controller\Lva\Traits;

use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\FormHelperService;
use CommonTest\Bootstrap;
use Laminas\Http\Response;
use Laminas\View\Model\ViewModel;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Http\Request;
use CommonTest\Common\Controller\Lva\Traits\Stubs\CrudTableTraitStub;

/**
 * CRUD Table Trait Test
 */
#[\PHPUnit\Framework\Attributes\CoversTrait(\Common\Controller\Lva\Traits\CrudTableTrait::class)]
final class CrudTableTraitTest extends MockeryTestCase
{
    public FlashMessengerHelperService&m\MockInterface $mockFlashMessengerHelper;
    public FormHelperService&m\MockInterface $mockFormHelper;
    private CrudTableTraitStub&m\MockInterface $sut;

    private Response|m\MockInterface $response;

    #[\Override]
    protected function setUp(): void
    {
        $this->mockFlashMessengerHelper = m::mock(FlashMessengerHelperService::class);
        $this->mockFormHelper = m::mock(FormHelperService::class);

        $this->response = m::mock(Response::class);

        $this->sut = m::mock(Stubs\CrudTableTraitStub::class, [$this->mockFlashMessengerHelper, $this->mockFormHelper])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
    }

    public function testHandlePostSaveWithAddAnother(): void
    {
        $prefix = 'unit_Prdx';
        $options = ['unit_options'];

        $redirectMock = m::mock()
            ->expects('toRoute')
            ->with(
                null,
                [
                    'application' => 123,
                    'action' => 'unit_Prdx-add'
                ],
                $options
            )
            ->andReturn('redirect')
            ->getMock();

        $this->sut->shouldAllowMockingMethod('getIdentifierIndex')->expects('getIdentifierIndex')->withNoArgs()
            ->andReturn('application')
            ->getMock()->shouldAllowMockingMethod('getIdentifier')->shouldReceive('getIdentifier')->withNoArgs()->once()
            ->andReturn(123)
            ->getMock()->shouldAllowMockingMethod('isButtonPressed')->shouldReceive('isButtonPressed')
            ->with('addAnother')->once()
            ->andReturn(true)
            ->getMock()->shouldAllowMockingMethod('redirect')->shouldReceive('redirect')->withNoArgs()->once()
            ->andReturn($redirectMock)
            ->getMock()->shouldAllowMockingMethod('params')->shouldReceive('params')
            ->with('action')->once()
            ->andReturn('add');

        $this->mockFlashMessengerHelper
            ->expects('addSuccessMessage')
            ->with('section.add.fake-section')
            ->andReturnNull();

        $this->assertSame(
            'redirect',
            $this->sut->callHandlePostSave($prefix, $options)
        );
    }

    public function testHandlePostSave(): void
    {
        $prefix = 'unit_Prdx';
        $options = ['unit_options'];

        $route = 'unit_Route';

        $redirectMock = m::mock()
            ->expects('toRouteAjax')
            ->with($route, ['application' => 123], $options)
            ->andReturn('redirect')
            ->getMock();

        $this->sut->shouldReceive('getBaseRoute')->withNoArgs()->once()->andReturn($route);

        $this->sut->shouldAllowMockingMethod('getIdentifierIndex')->expects('getIdentifierIndex')->withNoArgs()
            ->andReturn('application')
            ->getMock()->shouldAllowMockingMethod('getIdentifier')->shouldReceive('getIdentifier')->withNoArgs()->once()
            ->andReturn(123)
            ->getMock()->shouldAllowMockingMethod('isButtonPressed')->shouldReceive('isButtonPressed')
            ->with('addAnother')->once()
            ->andReturn(false)
            ->getMock()->shouldAllowMockingMethod('redirect')->shouldReceive('redirect')->withNoArgs()->once()
            ->andReturn($redirectMock)
            ->getMock()->shouldAllowMockingMethod('params')->shouldReceive('params')
            ->with('action')->once()
            ->andReturn('add');

        $this->mockFlashMessengerHelper
            ->expects('addSuccessMessage')
            ->with('section.add.fake-section')
            ->andReturnNull();

        $this->assertSame(
            'redirect',
            $this->sut->callHandlePostSave($prefix, $options)
        );
    }

    public function testDeleteAction(): void
    {
        $request = m::mock(Request::class)
            ->expects('isPost')->withNoArgs()
            ->andReturn(false)
            ->getMock();

        $form = m::mock();

        $this->sut
            ->shouldReceive('getRequest')->withNoArgs()->once()->andReturn($request)
            ->getMock()->shouldAllowMockingMethod('render')->shouldReceive('render')
            ->with('delete', $form, ['sectionText' => 'delete.confirmation.text'])->once()
            ->andReturn($this->response);

        $this->mockFormHelper
            ->expects('createFormWithRequest')
            ->with('GenericDeleteConfirmation', $request)
            ->andReturn($form);

        $this->assertSame(
            $this->response,
            $this->sut->deleteAction()
        );
    }

    public function testDeleteActionWithPost(): void
    {
        $route = 'unit_Route';
        $queryParams = ['unit_queryParams'];

        $this->mockFlashMessengerHelper->expects('addSuccessMessage')->with('section.delete.fake-section')
            ->andReturnNull();

        $redirectMock = m::mock()
            ->expects('toRouteAjax')
            ->with(
                $route,
                [
                    'application' => 123
                ],
                [
                    'query' => $queryParams,
                ]
            )
            ->andReturn($this->response)
            ->getMock();

        $mockRequest = m::mock(\Laminas\Http\Request::class);
        $mockRequest->expects('isPost')->withNoArgs()->andReturn(true);
        $query = m::mock();
        $mockRequest->expects('getQuery')->withNoArgs()->andReturn($query);
        $query->expects('toArray')->withNoArgs()->andReturn($queryParams);

        $this->sut
            ->shouldReceive('getBaseRoute')->withNoArgs()->once()->andReturn($route)
            ->shouldReceive('getRequest')->withNoArgs()->once()->andReturn($mockRequest)
            ->getMock()->shouldAllowMockingMethod('getIdentifierIndex')->shouldReceive('getIdentifierIndex')->withNoArgs()->once()
            ->andReturn('application')
            ->getMock()->shouldAllowMockingMethod('getIdentifier')->shouldReceive('getIdentifier')->withNoArgs()->once()
            ->andReturn(123)
            ->getMock()->shouldAllowMockingMethod('params')->shouldReceive('params')
            ->with('action')->once()
            ->andReturn('delete')
            ->shouldReceive('delete')->withNoArgs()->once()->andReturnNull()
            ->getMock()->shouldAllowMockingMethod('redirect')->shouldReceive('redirect')->withNoArgs()->once()
            ->andReturn($redirectMock);

        $this->assertSame(
            $this->response,
            $this->sut->deleteAction()
        );
    }

    public function testDeleteActionWithPostReturnsViewModel(): void
    {
        $viewModel = new ViewModel();

        $mockRequest = m::mock(\Laminas\Http\Request::class);
        $mockRequest->shouldReceive('isPost')->once()->withNoArgs()->andReturn(true);

        $this->sut
            ->shouldReceive('getRequest')->once()->withNoArgs()->andReturn($mockRequest)
            ->shouldReceive('delete')->once()->withNoArgs()->andReturn($viewModel)
            ->getMock()->shouldAllowMockingMethod('redirect')->shouldReceive('redirect')->never();

        $this->assertSame(
            $viewModel,
            $this->sut->deleteAction()
        );
    }
}
