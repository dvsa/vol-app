<?php

declare(strict_types=1);

namespace OlcsTest\Listener\RouteParam;

use Common\Exception\ResourceNotFoundException;
use Common\RefData;
use Common\Service\Cqrs\Command\CommandSender;
use Common\Service\Cqrs\Query\QuerySender;
use Dvsa\Olcs\Transfer\Query\Application\Application as ApplicationQry;
use Psr\Container\ContainerInterface;
use Laminas\EventManager\Event;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Olcs\Event\RouteParam;
use Olcs\Listener\RouteParam\ApplicationFurniture;
use Mockery as m;
use Laminas\EventManager\EventManagerInterface;
use Laminas\Router\RouteStackInterface;
use Laminas\View\HelperPluginManager;
use Laminas\View\Model\ViewModel;
use Common\Service\Cqrs\Response;

final class ApplicationFurnitureTest extends TestCase
{
    private ApplicationFurniture $sut;

    private HelperPluginManager&m\MockInterface $mockViewHelperManager;
    private QuerySender&m\MockInterface $mockQuerySender;
    private RouteStackInterface&m\MockInterface $mockRouter;

    #[\Override]
    public function setUp(): void
    {
        $this->mockViewHelperManager = m::mock(HelperPluginManager::class);
        $this->mockQuerySender = m::mock(QuerySender::class);
        $mockCommandSender = m::mock(CommandSender::class);
        $this->mockRouter = m::mock(RouteStackInterface::class);

        $this->sut = new ApplicationFurniture();

        $sl = m::mock(ContainerInterface::class);

        $sl->expects('get')->with('ViewHelperManager')->andReturn($this->mockViewHelperManager);
        $sl->expects('get')->with('QuerySender')->andReturn($this->mockQuerySender);
        $sl->expects('get')->with('Router')->andReturn($this->mockRouter);
        $sl->expects('get')->with('CommandSender')->andReturn($mockCommandSender);

        $this->sut->__invoke($sl, ApplicationFurniture::class);
    }

    public function testAttach(): void
    {
        $events = m::mock(EventManagerInterface::class);

        $events->expects('attach')
            ->with(
                'route.param.application',
                m::on(function ($listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onApplicationFurniture';
                }),
                1
            )
            ->andReturnNull();

        $this->sut->attach($events);
    }

    public function testOnApplicationFurnitureWithError(): void
    {
        $this->expectException(ResourceNotFoundException::class);

        $routeParam = new RouteParam();
        $routeParam->setValue(111);

        $event = new Event(null, $routeParam);

        $response = m::mock(Response::class);
        $response->expects('isOk')->withNoArgs()->andReturn(false);

        $this->mockQuerySender->shouldReceive('send')->once()
            ->with(m::type(ApplicationQry::class))
            ->andReturn($response);

        $this->sut->onApplicationFurniture($event);
    }

    public function testOnApplicationFurnitureValid(): void
    {
        $routeParam = new RouteParam();
        $routeParam->setValue(111);

        $event = new Event(null, $routeParam);

        $status = [
            'id' => RefData::APPLICATION_STATUS_VALID
        ];

        $isMlh = true;

        $mockPlaceholder = m::mock();
        $mockPlaceholder->expects('getContainer')
            ->with('pageTitle')
            ->andReturn(
                m::mock()
                ->shouldReceive('set')
                ->once()
                ->with('<a class="govuk-link" href="url">AB123</a> / 111')
                ->andReturnNull()
                ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('pageSubtitle')->once()
            ->andReturn(
                m::mock()
                ->shouldReceive('set')
                ->once()
                ->with('Foo ltd')
                ->andReturnNull()
                ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('status')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with($status)
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('horizontalNavigationId')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with('application')
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('isMlh')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with($isMlh)
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('right')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with(m::type(ViewModel::class))
                    ->andReturnNull()
                    ->getMock()
            );

        $this->mockViewHelperManager->expects('get')
            ->with('placeholder')->andReturn($mockPlaceholder);

        $this->mockRouter->expects('assemble')
            ->with(['licence' => 222], ['name' => 'lva-licence'])
            ->andReturn('url');

        $data = [
            'id' => 111,
            'status' => $status,
            'licence' => [
                'id' => 222,
                'licNo' => 'AB123',
                'organisation' => [
                    'name' => 'Foo ltd'
                ],
            ],
            'isVariation' => 0,
            'isMlh' => $isMlh
        ];

        $response = m::mock(Response::class);
        $response->expects('isOk')->withNoArgs()->andReturn(true);
        $response->expects('getResult')->withNoArgs()->andReturn($data);

        $this->mockQuerySender->shouldReceive('send')->once()
            ->with(m::type(ApplicationQry::class))
            ->andReturn($response);

        $this->sut->onApplicationFurniture($event);
    }

    public function testOnApplicationFurnitureIsVariationValid(): void
    {
        $routeParam = new RouteParam();
        $routeParam->setValue(111);

        $event = new Event(null, $routeParam);

        $status = [
            'id' => RefData::APPLICATION_STATUS_NOT_SUBMITTED
        ];
        $isMlh = true;

        $mockPlaceholder = m::mock();
        $mockPlaceholder->expects('getContainer')
            ->with('pageTitle')
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with('<a class="govuk-link" href="url">AB123</a> / 111')
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('pageSubtitle')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with('Foo ltd')
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('status')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with($status)
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('horizontalNavigationId')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with('application')
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('isMlh')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with($isMlh)
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('right')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with(m::type(ViewModel::class))
                    ->andReturnNull()
                    ->getMock()
            );

        $this->mockViewHelperManager->expects('get')
            ->with('placeholder')->andReturn($mockPlaceholder);

        $this->mockRouter->expects('assemble')
            ->with(['licence' => 222], ['name' => 'lva-licence'])
            ->andReturn('url');

        $data = [
            'id' => 111,
            'status' => $status,
            'licence' => [
                'id' => 222,
                'licNo' => 'AB123',
                'organisation' => [
                    'name' => 'Foo ltd'
                ],
            ],
            'isVariation' => 1,
            'isMlh' => $isMlh
        ];

        $response = m::mock(Response::class);
        $response->expects('isOk')->withNoArgs()->andReturn(true);
        $response->expects('getResult')->withNoArgs()->andReturn($data);

        $this->mockQuerySender->shouldReceive('send')->once()
            ->with(m::type(ApplicationQry::class))
            ->andReturn($response);

        $this->sut->onApplicationFurniture($event);
    }

    public function testOnApplicationFurnitureNotSubmitted(): void
    {
        $routeParam = new RouteParam();
        $routeParam->setValue(111);

        $event = new Event(null, $routeParam);

        $status = [
            'id' => RefData::APPLICATION_STATUS_NOT_SUBMITTED
        ];
        $isMlh = true;

        $mockPlaceholder = m::mock();
        $mockPlaceholder->expects('getContainer')
            ->with('pageTitle')
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with('AB123 / 111')
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('pageSubtitle')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with('Foo ltd')
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('status')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with($status)
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('isMlh')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with($isMlh)
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('horizontalNavigationId')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with('application')
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('right')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with(m::type(ViewModel::class))
                    ->andReturnNull()
                    ->getMock()
            );

        $this->mockViewHelperManager->expects('get')
            ->with('placeholder')->andReturn($mockPlaceholder);

        $data = [
            'id' => 111,
            'status' => $status,
            'licence' => [
                'id' => 222,
                'licNo' => 'AB123',
                'organisation' => [
                    'name' => 'Foo ltd'
                ],
            ],
            'isVariation' => 0,
            'isMlh' => $isMlh
        ];

        $response = m::mock(Response::class);
        $response->expects('isOk')->withNoArgs()->andReturn(true);
        $response->expects('getResult')->withNoArgs()->andReturn($data);

        $this->mockQuerySender->shouldReceive('send')->once()
            ->with(m::type(ApplicationQry::class))
            ->andReturn($response);

        $this->sut->onApplicationFurniture($event);
    }

    public function testOnApplicationFurnitureNotSubmittedNoLicNo(): void
    {
        $routeParam = new RouteParam();
        $routeParam->setValue(111);

        $event = new Event(null, $routeParam);

        $status = [
            'id' => RefData::APPLICATION_STATUS_NOT_SUBMITTED
        ];
        $isMlh = true;

        $mockPlaceholder = m::mock();
        $mockPlaceholder->expects('getContainer')
            ->with('pageTitle')
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with('111')
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('pageSubtitle')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with('Foo ltd')
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('status')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with($status)
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('horizontalNavigationId')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with('application')
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('isMlh')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with($isMlh)
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('right')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with(m::type(ViewModel::class))
                    ->andReturnNull()
                    ->getMock()
            );

        $this->mockViewHelperManager->expects('get')
            ->with('placeholder')->andReturn($mockPlaceholder);

        $data = [
            'id' => 111,
            'status' => $status,
            'licence' => [
                'id' => 222,
                'licNo' => null,
                'organisation' => [
                    'name' => 'Foo ltd'
                ],
            ],
            'isVariation' => 0,
            'isMlh' => $isMlh
        ];

        $response = m::mock(Response::class);
        $response->expects('isOk')->withNoArgs()->andReturn(true);
        $response->expects('getResult')->withNoArgs()->andReturn($data);

        $this->mockQuerySender->shouldReceive('send')->once()
            ->with(m::type(ApplicationQry::class))
            ->andReturn($response);

        $this->sut->onApplicationFurniture($event);
    }
}
