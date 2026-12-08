<?php

declare(strict_types=1);

namespace OlcsTest\Listener\RouteParam;

use Common\Exception\ResourceNotFoundException;
use Common\Service\Cqrs\Command\CommandSender;
use Common\Service\Cqrs\Query\QuerySender;
use Laminas\EventManager\EventManagerInterface;
use Psr\Container\ContainerInterface;
use Laminas\EventManager\Event;
use Olcs\Event\RouteParam;
use Olcs\Listener\RouteParam\CasesFurniture;
use Olcs\Listener\RouteParams;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery as m;
use Laminas\View\Helper\Url;
use Laminas\View\Model\ViewModel;
use Common\Service\Cqrs\Response;

final class CasesFurnitureTest extends MockeryTestCase
{
    /**
     * @var CasesFurniture
     */
    protected $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = new CasesFurniture();
    }

    public function setupMockCase(mixed $id, mixed $data): void
    {
        $mockQuerySender  = m::mock(QuerySender::class);

        $mockResult = m::mock(Response::class);
        $mockResult->shouldReceive('isOk')->with()->once()->andReturn(true);
        $mockResult->shouldReceive('getResult')->with()->once()->andReturn($data);

        $mockQuerySender->shouldReceive('send')->once()->andReturn($mockResult);

        $this->sut->setQuerySender($mockQuerySender);
    }

    public function testAttach(): void
    {
        $mockEventManager = m::mock(EventManagerInterface::class);
        $mockEventManager->expects('attach')
            ->with(
                RouteParams::EVENT_PARAM . 'case',
                m::on(function ($listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onCase';
                }),
                1
            )
            ->andReturnNull();

        $this->sut->attach($mockEventManager);
    }

    public function testOnCase(): void
    {
        $id = 69;
        $case = [
            'id' => $id,
            'application' => [
                'id' => 100,
            ],
            'licence' => [
                'id' => 101,
                'licNo' => 'AB12345'
            ],
            'transportManager' => [
                'id' => 102,
                'homeCd' => [
                    'person' => [
                        'forename' => 'Bob',
                        'familyName' => 'Smith'
                    ]
                ]
            ],
            'tmDecisions' => [
                ['id' => 200]
            ]
        ];

        $routeParam = new RouteParam();
        $routeParam->setValue($id);

        $event = new Event(null, $routeParam);

        $this->setupMockCase($id, $case);

        $mockPlaceholder = m::mock()
            ->shouldReceive('getContainer')->once()
            ->with('status')
            ->andReturn(
                m::mock()->shouldReceive('set')->with(['colour' => 'Orange', 'value' => 'Open'])->once()
                    ->andReturnNull()->getMock()
            )
            ->shouldReceive('getContainer')->once()
            ->with('horizontalNavigationId')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()->with('case')->andReturnNull()->getMock()
            )
            ->shouldReceive('getContainer')->once()
            ->with('right')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()
                    ->with(m::type(ViewModel::class))
                    ->andReturnUsing(
                        function ($view) {
                            $this->assertSame('sections/cases/partials/right', $view->getTemplate());
                        }
                    )
                    ->getMock()
            )
            ->shouldReceive('getContainer')->once()
            ->with('pageTitle')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()
                    ->with('<a class="govuk-link" href="tm">Bob Smith</a> / <a class="govuk-link" href="lic">AB12345</a> / <a class="govuk-link" href="app">100</a> / Case 69')
                    ->andReturnNull()
                    ->getMock()
            )
            ->getMock();

        $mockViewHelperManager = m::mock(\Laminas\View\HelperPluginManager::class)
            ->shouldReceive('get')->once()->with('placeholder')->andReturn($mockPlaceholder)
            ->shouldReceive('get')->once()->with('url')->andReturn(
                m::mock(Url::class)
                    ->shouldReceive('__invoke')
                    ->once()
                    ->with('lva-application/case', ['application' => 100], [], true)
                    ->andReturn('app')
                    ->shouldReceive('__invoke')
                    ->once()
                    ->with('licence/cases', ['licence' => 101], [], true)
                    ->andReturn('lic')
                    ->shouldReceive('__invoke')
                    ->once()
                    ->with('transport-manager/details', ['transportManager' => 102], [], true)
                    ->andReturn('tm')
                    ->getMock()
            )
            ->getMock();

        $this->sut->setViewHelperManager($mockViewHelperManager);

        $this->sut->onCase($event);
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

        $service = $this->sut->__invoke($mockSl, CasesFurniture::class);

        $this->assertSame($this->sut, $service);
        $this->assertSame($mockViewHelperManager, $this->sut->getViewHelperManager());
        $this->assertSame($mockQuerySender, $this->sut->getQuerySender());
        $this->assertSame($mockCommandSender, $this->sut->getCommandSender());
    }

    public function testOnCaseNotFound(): void
    {
        $this->expectException(ResourceNotFoundException::class);

        $id = 69;

        $routeParam = new RouteParam();
        $routeParam->setValue($id);

        $event = new Event(null, $routeParam);

        $mockQuerySender  = m::mock(QuerySender::class);

        $mockResult = m::mock(Response::class);
        $mockResult->shouldReceive('isOk')->with()->once()->andReturn(false);

        $mockQuerySender->shouldReceive('send')->once()->andReturn($mockResult);

        $this->sut->setQuerySender($mockQuerySender);

        $this->sut->onCase($event);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('getStatusArrayProvider')]
    public function testGetStatusArray(mixed $case, mixed $expected): void
    {
        $method = new \ReflectionMethod($this->sut, 'getStatusArray');

        $this->assertSame($expected, $method->invoke($this->sut, $case));
    }

    public static function getStatusArrayProvider(): \Iterator
    {
        // open
        yield [
            [
                'closedDate' => null
            ],
            [
                'colour' => 'Orange',
                'value' => 'Open',
            ],
        ];
        // closed
        yield [
            [
                'closedDate' => '2015-01-02'
            ],
            [
                'colour' => 'Grey',
                'value' => 'Closed',
            ],
        ];
    }
}
