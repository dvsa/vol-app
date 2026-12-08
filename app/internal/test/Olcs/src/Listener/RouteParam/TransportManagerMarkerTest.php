<?php

declare(strict_types=1);

namespace OlcsTest\Listener\RouteParam;

use Dvsa\Olcs\Transfer\Query\AbstractQuery;
use PHPUnit\Framework\Attributes\Group;
use Psr\Container\ContainerInterface;
use Laminas\EventManager\Event;
use Laminas\EventManager\EventManagerInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Event\RouteParam;
use Olcs\Listener\RouteParam\TransportManagerMarker;
use Olcs\Listener\RouteParams;
use Olcs\Service\Marker\MarkerService;
use Laminas\ServiceManager\ServiceLocatorInterface;
use Dvsa\Olcs\Transfer\Util\Annotation\AnnotationBuilder;
use Common\Service\Cqrs\Response;

final class TransportManagerMarkerTest extends MockeryTestCase
{
    /** @var  TransportManagerMarker */
    protected $sut;
    /** @var  m\MockInterface */
    private $mockQueryService;
    /** @var  m\MockInterface */
    private $mockAnnotationBuilderService;

    /** @var m\MockInterface|MarkerService  */
    private $mockMarkerService;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = new TransportManagerMarker();

        $this->mockQueryService = m::mock();
        $this->mockAnnotationBuilderService = m::mock(AnnotationBuilder::class);

        $this->sut->setAnnotationBuilderService($this->mockAnnotationBuilderService);
        $this->sut->setQueryService($this->mockQueryService);

        /** @var MarkerService $mockMarkerService */
        $this->mockMarkerService = m::mock(MarkerService::class);
        $this->sut->setMarkerService($this->mockMarkerService);
    }

    /**
     * Test attach
     */
    #[Group('transportManagerMarker')]
    public function testAttach(): void
    {
        /** @var EventManagerInterface $mockEventManager */
        $mockEventManager = m::mock(EventManagerInterface::class);
        $mockEventManager->expects('attach')
            ->with(
                RouteParams::EVENT_PARAM . 'transportManager',
                m::on(function ($listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onTransportManagerMarker';
                }),
                1
            )
            ->andReturnNull();
        $mockEventManager->expects('attach')
            ->with(
                RouteParams::EVENT_PARAM . 'licence',
                m::on(function ($listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onLicenceTransportManagerMarker';
                }),
                1
            )
            ->andReturnNull();
        $mockEventManager->expects('attach')
            ->with(
                RouteParams::EVENT_PARAM . 'application',
                m::on(function ($listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onApplicationTransportManagerMarker';
                }),
                1
            )
            ->andReturnNull();

        $this->sut->attach($mockEventManager);
    }

    /**
     * Test create service
     */
    #[Group('transportManagerMarker')]
    public function testInvoke(): void
    {
        $mockSl = m::mock(ContainerInterface::class);

        $mockMarkerService = m::mock(MarkerService::class);
        $mockQueryService = m::mock();
        $mockAnnotationBuilderService = m::mock();
        $mockApplicationService = m::mock();

        $mockSl->shouldReceive('get')->with(MarkerService::class)->once()
            ->andReturn($mockMarkerService);
        $mockSl->shouldReceive('get')->with('TransferAnnotationBuilder')->once()
            ->andReturn($mockAnnotationBuilderService);
        $mockSl->shouldReceive('get')->with('QueryService')->once()->andReturn($mockQueryService);
        $mockSl->shouldReceive('get')->with('Application')->once()->andReturn($mockApplicationService);

        $obj = $this->sut->__invoke($mockSl, TransportManagerMarker::class);

        $this->assertSame($mockAnnotationBuilderService, $obj->getAnnotationBuilderService());
        $this->assertSame($mockMarkerService, $obj->getMarkerService());
        $this->assertSame($mockQueryService, $obj->getQueryService());
        $this->assertSame($mockApplicationService, $obj->getApplicationService());

        $this->assertInstanceOf(TransportManagerMarker::class, $obj);
    }

    protected function mockQuery(mixed $expectedDtoParams, mixed $result = false, mixed $extra = null): void
    {
        $mockResponse = m::mock(Response::class);

        $this->mockAnnotationBuilderService
            ->shouldReceive('createQuery')
            ->once()
            ->andReturnUsing(
                function (AbstractQuery $dto) use ($expectedDtoParams) {
                    $this->assertSame($expectedDtoParams, $dto->getArrayCopy());
                    return 'QUERY';
                }
            );

        $this->mockQueryService->shouldReceive('send')->with('QUERY')->once()->andReturn($mockResponse);
        if ($result === false) {
            $mockResponse->shouldReceive('isOk')->with()->once()->andReturn(false);
        } else {
            $mockResponse->shouldReceive('isOk')->with()->once()->andReturn(true);
            $return = ['result' => $result, 'results' => $result];
            if ($extra !== null) {
                $return['extra'] = $extra;
            }
            $mockResponse->shouldReceive('getResult')->with()->once()->andReturn($return);
        }
    }

    /**
     * Test on transport manager marker
     */
    #[Group('transportManagerMarker')]
    public function testOnTransportManagerMarker(): void
    {
        $this->mockQuery(['id' => 12], 'TM');
        $this->mockMarkerService->shouldReceive('addData')
            ->with('transportManager', ['result' => 'TM', 'results' => 'TM'])->once()->andReturnNull();

        $this->mockQuery(
            [
                'user' => null,
                'application' => null,
                'transportManager' => 12,
                'appStatuses' => [],
                'filterByOrgUser' => null,
            ],
            'TMAs'
        );
        $this->mockMarkerService->shouldReceive('addData')->with('transportManagerApplications', 'TMAs')->once()
            ->andReturnNull();

        $this->mockQuery(['licence' => null, 'transportManager' => 12], 'TMLs');
        $this->mockMarkerService->shouldReceive('addData')->with('transportManagerLicences', 'TMLs')->once()
            ->andReturnNull();

        $this->mockMarkerService->shouldReceive('addData')->with('page', 'transportManager')->once()->andReturnNull();

        $routeParam = new RouteParam();
        $routeParam->setValue(12);

        $event = new Event(null, $routeParam);

        $this->sut->onTransportManagerMarker($event);
    }

    /**
     * Test on licence transport manager marker
     */
    #[Group('transportManagerMarker')]
    public function testOnLicenceTransportManagerMarker(): void
    {
        $this->mockQuery(['licence' => 18, 'transportManager' => null], 'TMLs');
        $this->mockMarkerService->shouldReceive('addData')->with('transportManagerLicences', 'TMLs')->once()
            ->andReturnNull();
        $this->mockMarkerService->shouldReceive('addData')->with('page', 'transportManagerLicence')->once()
            ->andReturnNull();

        $routeParam = new RouteParam();
        $routeParam->setValue(18);

        $event = new Event(null, $routeParam);

        $this->sut->onLicenceTransportManagerMarker($event);
    }

    public function testOnLicenceTransportManagerMarkerQueryError(): void
    {
        $this->mockQuery(['licence' => 18, 'transportManager' => null], false);

        $routeParam = new RouteParam();
        $routeParam->setValue(18);

        $event = new Event(null, $routeParam);

        $this->expectException(\RuntimeException::class);

        $this->sut->onLicenceTransportManagerMarker($event);
    }

    /**
     * Test on application transport manager marker
     */
    #[Group('transportManagerMarker')]
    public function testOnApplicationTransportManagerMarker(): void
    {
        $mockApplicationService = m::mock()
            ->shouldReceive('getMvcEvent')->withNoArgs()
            ->andReturn(
                m::mock()
                ->shouldReceive('getRouteMatch')->withNoArgs()
                ->andReturn(
                    m::mock()
                    ->shouldReceive('getMatchedRouteName')->withNoArgs()
                    ->andReturn('lva-application')
                    ->once()
                    ->getMock()
                )
                ->once()
                ->getMock()
            )
            ->once()
            ->getMock();

        $this->sut->setApplicationService($mockApplicationService);

        $this->mockQuery(
            [
                'user' => null,
                'application' => 534,
                'transportManager' => null,
                'appStatuses' => [],
                'filterByOrgUser' => null,
            ],
            'TMAs'
        );
        $this->mockMarkerService->shouldReceive('addData')->with('transportManagerApplications', 'TMAs')->once()
            ->andReturnNull();
        $this->mockMarkerService->shouldReceive('addData')->with('page', 'transportManagerApplication')->once()
            ->andReturnNull();

        $routeParam = new RouteParam();
        $routeParam->setValue(534);

        $event = new Event(null, $routeParam);

        $this->sut->onApplicationTransportManagerMarker($event);
    }

    /**
     * Test on application transport manager marker
     */
    #[Group('transportManagerMarker')]
    public function testOnApplicationTransportManagerMarkerWithVariationRoute(): void
    {
        $mockApplicationService = m::mock()
            ->shouldReceive('getMvcEvent')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('getRouteMatch')->withNoArgs()
                    ->andReturn(
                        m::mock()
                            ->shouldReceive('getMatchedRouteName')->withNoArgs()
                            ->andReturn('lva-variation')
                            ->once()
                            ->getMock()
                    )
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $this->sut->setApplicationService($mockApplicationService);

        $this->mockQuery(
            [
                'user' => null,
                'application' => 534,
                'transportManager' => null,
                'appStatuses' => [],
                'filterByOrgUser' => null,
            ],
            'TMAs'
        );
        $this->mockMarkerService->shouldReceive('addData')->with('transportManagerApplications', 'TMAs')->once()
            ->andReturnNull();

        $this->mockQuery(['variation' => 534], 'TMAs1', ['requiresSiQualification' => true]);
        $this->mockMarkerService->shouldReceive('addData')->with('transportManagersFromLicence', 'TMAs1')->once()
            ->andReturnNull();

        $this->mockMarkerService->shouldReceive('addData')->with('page', 'transportManagerVariation')->once()
            ->andReturnNull();

        $routeParam = new RouteParam();
        $routeParam->setValue(534);

        $event = new Event(null, $routeParam);

        $this->sut->onApplicationTransportManagerMarker($event);
    }

    public function testOnApplicationTransportManagerMarkerWithVariationRouteNoSiRequired(): void
    {
        $mockApplicationService = m::mock()
            ->shouldReceive('getMvcEvent')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('getRouteMatch')->withNoArgs()
                    ->andReturn(
                        m::mock()
                            ->shouldReceive('getMatchedRouteName')->withNoArgs()
                            ->andReturn('lva-variation')
                            ->once()
                            ->getMock()
                    )
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $this->sut->setApplicationService($mockApplicationService);

        $this->mockQuery(
            [
                'user' => null,
                'application' => 534,
                'transportManager' => null,
                'appStatuses' => [],
                'filterByOrgUser' => null,
            ],
            'TMAs'
        );
        $this->mockMarkerService->shouldReceive('addData')->with('transportManagerApplications', 'TMAs')->once()
            ->andReturnNull();

        $this->mockQuery(['variation' => 534], 'TMAs1', ['requiresSiQualification' => false]);

        $this->mockMarkerService->shouldReceive('addData')->with('page', 'transportManagerVariation')->once()
            ->andReturnNull();

        $routeParam = new RouteParam();
        $routeParam->setValue(534);

        $event = new Event(null, $routeParam);

        $this->sut->onApplicationTransportManagerMarker($event);
    }

    #[Group('transportManagerMarker')]
    public function testOnApplicationTransportManagerMarkerQueryError(): void
    {
        $this->mockQuery(
            [
                'user' => null,
                'application' => 534,
                'transportManager' => null,
                'appStatuses' => [],
                'filterByOrgUser' => null,
            ],
            false
        );

        $routeParam = new RouteParam();
        $routeParam->setValue(534);

        $event = new Event(null, $routeParam);

        $this->expectException(\RuntimeException::class);

        $this->sut->onApplicationTransportManagerMarker($event);
    }

    #[Group('transportManagerMarker')]
    public function testOnApplicationTransportManagerMarkerWithVariationRouteQueryError(): void
    {
        $mockApplicationService = m::mock()
            ->shouldReceive('getMvcEvent')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('getRouteMatch')->withNoArgs()
                    ->andReturn(
                        m::mock()
                            ->shouldReceive('getMatchedRouteName')->withNoArgs()
                            ->andReturn('lva-variation')
                            ->once()
                            ->getMock()
                    )
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $this->sut->setApplicationService($mockApplicationService);

        $this->mockQuery(
            [
                'user' => null,
                'application' => 534,
                'transportManager' => null,
                'appStatuses' => [],
                'filterByOrgUser' => null,
            ],
            'TMAs'
        );
        $this->mockMarkerService->shouldReceive('addData')->with('transportManagerApplications', 'TMAs')->once()
            ->andReturnNull();

        $this->mockQuery(['variation' => 534], false);

        $routeParam = new RouteParam();
        $routeParam->setValue(534);

        $event = new Event(null, $routeParam);

        $this->expectException(\RuntimeException::class);

        $this->sut->onApplicationTransportManagerMarker($event);
    }
}
