<?php

declare(strict_types=1);

namespace OlcsTest\Listener\RouteParam;

use Common\Exception\ResourceNotFoundException;
use Common\RefData;
use Common\Service\Cqrs\Command\CommandSender;
use Common\Service\Cqrs\Query\QuerySender;
use Laminas\EventManager\EventManagerInterface;
use Psr\Container\ContainerInterface;
use Laminas\EventManager\Event;
use Olcs\Event\RouteParam;
use Olcs\Listener\RouteParam\BusRegFurniture;
use Olcs\Listener\RouteParams;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery as m;
use Laminas\View\Model\ViewModel;
use Common\Service\Cqrs\Response;
use Laminas\View\Helper\Placeholder;

final class BusRegFurnitureTest extends MockeryTestCase
{
    /**
     * @var BusRegFurniture
     */
    protected $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = new BusRegFurniture();
    }

    public function setupMockBusReg(mixed $data): void
    {
        $mockResult = m::mock(Response::class);
        $mockResult->shouldReceive('isOk')->with()->once()->andReturn(true);
        $mockResult->shouldReceive('getResult')->with()->once()->andReturn($data);

        $mockQuerySender = m::mock(QuerySender::class);
        $mockQuerySender->shouldReceive('send')->once()->andReturn($mockResult);
        $this->sut->setQuerySender($mockQuerySender);
    }

    public function testAttach(): void
    {
        $mockEventManager = m::mock(EventManagerInterface::class);
        $mockEventManager->expects('attach')
            ->with(
                RouteParams::EVENT_PARAM . 'busRegId',
                m::on(function ($listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onBusRegFurniture';
                }),
                1
            )
            ->andReturnNull();

        $this->sut->attach($mockEventManager);
    }

    public function testOnBusRegFurniture(): void
    {
        $id = 69;

        $status = [
            'id' => RefData::BUSREG_STATUS_REGISTERED,
            'description' => 'description',
        ];

        $busReg = [
            'id' => $id,
            'status' => $status,
            'regNo' => 'reg no',
            'routeNo' => 'route no',
            'variationNo' => 3,
            'isShortNotice' => 'N',
            'licence' => [
                'id' => 101,
                'licNo' => '111',
                'organisation' => [
                    'name' => 'org name'
                ]
            ],
        ];

        $routeParam = new RouteParam();
        $routeParam->setValue($id);

        $event = new Event(null, $routeParam);

        $this->setupMockBusReg($busReg);

        $mockPlaceholder = m::mock(Placeholder::class)
            ->shouldReceive('getContainer')
            ->once()
            ->with('status')
            ->andReturn(
                m::mock()
                ->shouldReceive('set')
                ->once()
                ->with($status)
                ->andReturnNull()
                ->getMock()
            )
            ->shouldReceive('getContainer')
            ->once()
            ->with('pageTitle')
            ->andReturn(
                m::mock()
                ->shouldReceive('set')->with('<a class="govuk-link" href="">111</a>/route no')
                ->once()
                ->andReturnNull()
                ->getMock()
            )
            ->shouldReceive('getContainer')
            ->once()
            ->with('pageSubtitle')
            ->andReturn(
                m::mock()
                ->shouldReceive('set')
                ->once()
                ->with('org name, Variation 3')
                ->andReturnNull()
                ->getMock()
            )
            ->shouldReceive('getContainer')
            ->once()
            ->with('horizontalNavigationId')
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with('licence_bus')
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->once()
            ->with('right')
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with(m::type(ViewModel::class))
                    ->andReturnUsing(
                        function ($right) {
                            $this->assertSame('sections/bus/partials/right', $right->getTemplate());
                        }
                    )
                    ->getMock()
            )
            ->getMock();

        $mockViewHelperManager = m::mock(\Laminas\View\HelperPluginManager::class)
            ->shouldReceive('get')
            ->once()
            ->with('placeholder')
            ->andReturn($mockPlaceholder)
            ->shouldReceive('get')
            ->once()
            ->with('Url')
            ->andReturn(
                m::mock()
                ->shouldReceive('__invoke')
                ->once()
                ->with('licence/bus', ['licence' => 101], [], true)
                ->andReturnNull()
                ->getMock()
            )
            ->getMock();

        $this->sut->setViewHelperManager($mockViewHelperManager);

        $this->sut->onBusRegFurniture($event);
    }

    public function testInvoke(): void
    {
        $mockViewHelperManager = m::mock(\Laminas\View\HelperPluginManager::class);
        $mockQuerySender = m::mock(QuerySender::class);
        $mockCommandSender = m::mock(CommandSender::class);

        $mockSl = m::mock(ContainerInterface::class);
        $mockSl->expects('get')->with('ViewHelperManager')->andReturn($mockViewHelperManager);
        $mockSl->expects('get')->with('QuerySender')->andReturn($mockQuerySender);
        $mockSl->expects('get')->with('CommandSender')->andReturn($mockCommandSender);

        $service = $this->sut->__invoke($mockSl, BusRegFurniture::class);

        $this->assertSame($this->sut, $service);
        $this->assertSame($mockViewHelperManager, $this->sut->getViewHelperManager());
        $this->assertSame($mockQuerySender, $this->sut->getQuerySender());
        $this->assertSame($mockCommandSender, $this->sut->getCommandSender());
    }

    public function testOnBusRegFurnitureNotFound(): void
    {
        $this->expectException(ResourceNotFoundException::class);

        $id = 69;

        $routeParam = new RouteParam();
        $routeParam->setValue($id);

        $event = new Event(null, $routeParam);

        $mockQuerySender = m::mock(QuerySender::class);

        $mockResult = m::mock();
        $mockResult->shouldReceive('isOk')->with()->once()->andReturn(false);

        $mockQuerySender ->shouldReceive('send')->once()->andReturn($mockResult);

        $this->sut->setQuerySender($mockQuerySender);

        $this->sut->onBusRegFurniture($event);
    }
}
