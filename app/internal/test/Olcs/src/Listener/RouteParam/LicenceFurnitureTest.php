<?php

declare(strict_types=1);

namespace OlcsTest\Listener\RouteParam;

use Common\Exception\ResourceNotFoundException;
use Common\Service\Cqrs\Command\CommandSender;
use Common\Service\Cqrs\Query\QuerySender;
use Psr\Container\ContainerInterface;
use Laminas\EventManager\Event;
use Laminas\EventManager\EventManagerInterface;
use Laminas\View\HelperPluginManager;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Olcs\Event\RouteParam;
use Olcs\Listener\RouteParam\LicenceFurniture;
use Mockery as m;
use Olcs\Listener\RouteParams;
use Common\RefData;
use Laminas\View\Model\ViewModel;

final class LicenceFurnitureTest extends TestCase
{
    /**
     * @var LicenceFurniture
     */
    protected $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = new LicenceFurniture();
    }

    public function testAttach(): void
    {
        $mockEventManager = m::mock(\Laminas\EventManager\EventManagerInterface::class);
        $mockEventManager->expects('attach')
            ->with(
                RouteParams::EVENT_PARAM . 'licence',
                m::on(function ($listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onLicenceFurniture';
                }),
                1
            )
            ->andReturnNull();

        $this->sut->attach($mockEventManager);
    }

    protected function onLicenceSetup(mixed $licenceData): void
    {
        $mockQuerySender = m::mock(QuerySender::class);
        $this->sut->setQuerySender($mockQuerySender);

        $mockResult = m::mock();

        $mockViewHelperManager = m::mock(HelperPluginManager::class);
        $this->sut->setViewHelperManager($mockViewHelperManager);

        $mockQuerySender->shouldReceive('send')->once()->andReturn($mockResult);

        if ($licenceData === false) {
            $mockResult->shouldReceive('isOk')->with()->once()->andReturn(false);
        } else {
            $mockResult->shouldReceive('isOk')->with()->once()->andReturn(true);
            $mockResult->shouldReceive('getResult')->with()->once()->andReturn($licenceData);
        }
    }

    public function testOnLicenceQueryError(): void
    {
        $this->onLicenceSetup(false);
        $routeParam = new RouteParam();
        $routeParam->setValue(32);

        $event = new Event(null, $routeParam);

        $this->expectException(ResourceNotFoundException::class);

        $this->sut->onLicenceFurniture($event);
    }

    public function testOnLicence(): void
    {
        $licenceId = 4;
        $isMlh = true;
        $licence = [
            'id' => $licenceId,
            'organisation' => [
                'name' => 'Foo ltd'
            ],
            'licNo' => 'AB12345',
            'status' => [
                'id' => RefData::LICENCE_STATUS_VALID
            ],
            'isMlh' => $isMlh
        ];

        $this->onLicenceSetup($licence);

        $mockPlaceholder = m::mock()
            ->shouldReceive('getContainer')->once()
            ->with('status')
            ->andReturn(
                m::mock()->shouldReceive('set')->with(['id' => RefData::LICENCE_STATUS_VALID])->once()
                    ->andReturnNull()->getMock()
            )
            ->shouldReceive('getContainer')->once()
            ->with('horizontalNavigationId')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()->with('licence')->andReturnNull()->getMock()
            )
            ->shouldReceive('getContainer')->once()->with('isMlh')
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with($isMlh)
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')->once()
            ->with('right')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()
                    ->with(m::type(ViewModel::class))
                    ->andReturnUsing(
                        function ($view) {
                            $this->assertEquals('sections/licence/partials/right', $view->getTemplate());
                        }
                    )
                    ->getMock()
            )
            ->shouldReceive('getContainer')->once()
            ->with('pageTitle')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()
                    ->with('AB12345')
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')->once()
            ->with('pageSubtitle')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()
                    ->with('Foo ltd')
                    ->andReturnNull()
                    ->getMock()
            )
            ->getMock();

        $mockViewHelperManager = m::mock(HelperPluginManager::class)
            ->shouldReceive('get')->once()->with('placeholder')->andReturn($mockPlaceholder)
            ->getMock();

        $this->sut->setViewHelperManager($mockViewHelperManager);

        $routeParam = new RouteParam();
        $routeParam->setValue($licenceId);

        $event = new Event(null, $routeParam);

        $this->sut->onLicenceFurniture($event);
    }

    public function testInvoke(): void
    {
        $mockViewHelperManager = m::mock(HelperPluginManager::class);
        $mockQuerySender = m::mock(QuerySender::class);
        $mockCommandSender = m::mock(CommandSender::class);
        $mockEventManager = m::mock(EventManagerInterface::class);
        $mockEventManager->shouldReceive('attach')->once()->andReturnNull();

        $mockSl = m::mock(ContainerInterface::class);
        $mockSl->expects('get')->with('ViewHelperManager')->andReturn($mockViewHelperManager);
        $mockSl->expects('get')->with('QuerySender')->andReturn($mockQuerySender);
        $mockSl->expects('get')->with('CommandSender')->andReturn($mockCommandSender);
        $mockSl->expects('get')->with('EventManager')->andReturn($mockEventManager);

        $sut = new LicenceFurniture();
        $service = $sut->__invoke($mockSl, LicenceFurniture::class);

        $this->assertSame($sut, $service);
        $this->assertSame($mockViewHelperManager, $sut->getViewHelperManager());
        $this->assertSame($mockQuerySender, $sut->getQuerySender());
        $this->assertSame($mockCommandSender, $sut->getCommandSender());
    }
}
