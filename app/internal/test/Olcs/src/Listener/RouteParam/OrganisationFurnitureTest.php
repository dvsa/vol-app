<?php

declare(strict_types=1);

namespace OlcsTest\Listener\RouteParam;

use Common\Service\Cqrs\Command\CommandSender;
use Common\Service\Cqrs\Query\QuerySender;
use Laminas\EventManager\EventManagerInterface;
use Psr\Container\ContainerInterface;
use Laminas\EventManager\Event;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Event\RouteParam;
use Mockery as m;
use Olcs\Listener\RouteParam\OrganisationFurniture;
use Olcs\Listener\RouteParams;
use Laminas\View\Model\ViewModel;
use Common\Service\Cqrs\Response;
use Laminas\View\Helper\Placeholder;

final class OrganisationFurnitureTest extends MockeryTestCase
{
    /**
     * @var OrganisationFurniture
     */
    protected $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = new OrganisationFurniture();
    }

    public function setupOrganisation(mixed $orgData): void
    {
        $mockQuerySender = m::mock(QuerySender::class);
        $this->sut->setQuerySender($mockQuerySender);

        $mockResponse = m::mock(Response::class);
        $mockQuerySender->shouldReceive('send')->once()->andReturn($mockResponse);
        $mockResponse->shouldReceive('isOk')->with()->once()->andReturn(true);
        $mockResponse->shouldReceive('getResult')->with()->once()->andReturn($orgData);
    }

    public function testAttach(): void
    {
        $mockEventManager = m::mock(EventManagerInterface::class);
        $mockEventManager->expects('attach')
            ->with(
                RouteParams::EVENT_PARAM . 'organisation',
                m::on(function ($listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onOrganisation';
                }),
                1
            )
            ->andReturnNull();

        $this->sut->attach($mockEventManager);
    }

    public function testOnOrganisationNotFound(): void
    {
        $id = 1;

        $mockQuerySender = m::mock(QuerySender::class);
        $this->sut->setQuerySender($mockQuerySender);

        $mockResponse = m::mock(Response::class);
        $mockQuerySender->shouldReceive('send')->once()->andReturn($mockResponse);
        $mockResponse->shouldReceive('isOk')->with()->once()->andReturn(false);

        $routeParam = new RouteParam();
        $routeParam->setValue($id);

        $event = new Event(null, $routeParam);

        $this->expectException(\Common\Exception\ResourceNotFoundException::class);

        $this->sut->onOrganisation($event);
    }

    public function testOnOrganisationLicensed(): void
    {
        $id = 1;
        $isMlh = true;
        $orgData = [
            'name' => 'org name',
            'isIrfo' => 'N',
            'isDisqualified' => true,
            'isUnlicensed' => false,
            'organisationIsMlh' => $isMlh
        ];

        $mockPlaceholder = m::mock(Placeholder::class)
            ->shouldReceive('getContainer')->once()
            ->with('horizontalNavigationId')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()->with('operator')->andReturnNull()->getMock()
            )
            ->shouldReceive('getContainer')->once()
            ->with('right')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()
                    ->with(m::type(ViewModel::class))
                    ->andReturnUsing(
                        function ($view) {
                            $this->assertSame('sections/operator/partials/right', $view->getTemplate());
                        }
                    )
                    ->getMock()
            )
            ->shouldReceive('getContainer')->once()->with('organisationIsMlh')
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with($isMlh)
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')->once()->with('isMlh')
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with('')
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')->once()
            ->with('pageTitle')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()
                    ->with('org name')
                    ->andReturnNull()
                    ->getMock()
            )
            ->getMock();

        $mockViewHelperManager = m::mock(\Laminas\View\HelperPluginManager::class)
            ->shouldReceive('get')->once()->with('placeholder')->andReturn($mockPlaceholder)
            ->getMock();

        $this->sut->setViewHelperManager($mockViewHelperManager);

        $this->setupOrganisation($orgData);

        $routeParam = new RouteParam();
        $routeParam->setValue($id);

        $event = new Event(null, $routeParam);

        $this->sut->onOrganisation($event);
    }

    public function testOnOrganisationUnlicensed(): void
    {
        $id = 1;
        $isMlh = true;
        $orgData = [
            'name' => 'org name',
            'isIrfo' => 'N',
            'isDisqualified' => true,
            'isUnlicensed' => true,
            'licence' => [
                'licNo' => 'AB123456'
            ],
            'organisationIsMlh' => $isMlh
        ];

        $mockPlaceholder = m::mock(Placeholder::class)
            ->shouldReceive('getContainer')->once()
            ->with('horizontalNavigationId')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()->with('operator')->andReturnNull()->getMock()
            )
            ->shouldReceive('getContainer')->once()
            ->with('pageTitle')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()
                    ->with('org name')
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')
            ->with('right')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()
                    ->with(m::type(ViewModel::class))
                    ->andReturnUsing(
                        function ($view) {
                            $this->assertSame('sections/operator/partials/right', $view->getTemplate());
                        }
                    )
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getContainer')->once()->with('organisationIsMlh')
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with($isMlh)
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')->once()->with('isMlh')
            ->andReturn(
                m::mock()
                    ->shouldReceive('set')
                    ->once()
                    ->with('')
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')->once()
            ->with('pageSubtitle')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()
                    ->with('AB123456')
                    ->andReturnNull()
                    ->getMock()
            )
            ->getMock();

        $mockViewHelperManager = m::mock(\Laminas\View\HelperPluginManager::class)
            ->shouldReceive('get')->once()->with('placeholder')->andReturn($mockPlaceholder)
            ->getMock();

        $this->sut->setViewHelperManager($mockViewHelperManager);

        $this->setupOrganisation($orgData);

        $routeParam = new RouteParam();
        $routeParam->setValue($id);

        $event = new Event(null, $routeParam);

        $this->sut->onOrganisation($event);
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

        $service = $this->sut->__invoke($mockSl, OrganisationFurniture::class);

        $this->assertSame($this->sut, $service);
        $this->assertSame($mockViewHelperManager, $this->sut->getViewHelperManager());
        $this->assertSame($mockQuerySender, $this->sut->getQuerySender());
        $this->assertSame($mockCommandSender, $this->sut->getCommandSender());
    }
}
