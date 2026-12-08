<?php

declare(strict_types=1);

namespace OlcsTest\Listener\RouteParam;

use Common\Exception\ResourceNotFoundException;
use Common\RefData;
use Common\Service\Cqrs\Command\CommandSender;
use Common\Service\Cqrs\Query\QuerySender;
use Dvsa\Olcs\Transfer\Query\Tm\TransportManager as TransportManagerQry;
use Psr\Container\ContainerInterface;
use Laminas\EventManager\Event;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Olcs\Event\RouteParam;
use Olcs\Listener\RouteParam\TransportManagerFurniture;
use Mockery as m;
use Laminas\EventManager\EventManagerInterface;
use Laminas\View\HelperPluginManager;
use Laminas\View\Model\ViewModel;
use Common\Service\Cqrs\Response;

final class TransportManagerFurnitureTest extends TestCase
{
    private TransportManagerFurniture $sut;

    private HelperPluginManager&m\MockInterface $mockViewHelperManager;
    private QuerySender&m\MockInterface $mockQuerySender;

    #[\Override]
    public function setUp(): void
    {
        $this->mockViewHelperManager = m::mock(HelperPluginManager::class);
        $this->mockQuerySender = m::mock(QuerySender::class);
        $mockCommandSender = m::mock(CommandSender::class);

        $this->sut = new TransportManagerFurniture();

        $sl = m::mock(ContainerInterface::class);

        $sl->expects('get')->with('ViewHelperManager')->andReturn($this->mockViewHelperManager);
        $sl->expects('get')->with('QuerySender')->andReturn($this->mockQuerySender);
        $sl->expects('get')->with('CommandSender')->andReturn($mockCommandSender);

        $this->sut->__invoke($sl, TransportManagerFurniture::class);
    }

    public function testAttach(): void
    {
        $events = m::mock(EventManagerInterface::class);
        $events->expects('attach')
            ->with(
                'route.param.transportManager',
                m::on(function ($listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onTransportManager';
                }),
                1
            )
            ->andReturnNull();

        $this->sut->attach($events);
    }

    public function testOnTransportManagerFurnitureWithError(): void
    {
        $this->expectException(ResourceNotFoundException::class);

        $routeParam = new RouteParam();
        $routeParam->setValue(111);

        $event = new Event(null, $routeParam);

        $response = m::mock(Response::class);
        $response->expects('isOk')->withNoArgs()->andReturn(false);

        $this->mockQuerySender->shouldReceive('send')->once()
            ->with(m::type(TransportManagerQry::class))
            ->andReturn($response);

        $this->sut->onTransportManager($event);
    }

    public function testOnTransportManagerFurniture(): void
    {
        $tmStatus = [
            'id' => RefData::TRANSPORT_MANAGER_STATUS_CURRENT,
            'description' => 'Current'
        ];
        $routeParam = new RouteParam();
        $routeParam->setValue(111);

        $event = new Event(null, $routeParam);

        $mockPlaceholder = m::mock();
        $mockPlaceholder->expects('getContainer')
            ->with('pageTitle')
            ->andReturn(
                m::mock()
                ->shouldReceive('set')
                ->once()
                ->with('<a class="govuk-link" href="url">Bob Smith</a>')
                ->andReturnNull()
                ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('horizontalNavigationId')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with('transport_manager')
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
            )
            ->shouldReceive('getContainer')
            ->with('status')->once()
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->with($tmStatus)
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            );

        $this->mockViewHelperManager->shouldReceive('get')
            ->with('placeholder')->times(4)->andReturn($mockPlaceholder);

        $mockUrl = m::mock();
        $mockUrl->expects('__invoke')
            ->with('transport-manager/details', ['transportManager' => 111], [], true)
            ->andReturn('url');

        $this->mockViewHelperManager->expects('get')
            ->with('url')->andReturn($mockUrl);

        $data = [
            'id' => 111,
            'homeCd' => [
                'person' => [
                    'forename' => 'Bob',
                    'familyName' => 'Smith'
                ]
            ],
            'tmStatus' => $tmStatus
        ];

        $response = m::mock();
        $response->expects('isOk')->withNoArgs()->andReturn(true);
        $response->expects('getResult')->withNoArgs()->andReturn($data);

        $this->mockQuerySender->shouldReceive('send')->once()
            ->with(m::type(TransportManagerQry::class))
            ->andReturn($response);

        $this->sut->onTransportManager($event);
    }
}
