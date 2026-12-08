<?php

declare(strict_types=1);

namespace OlcsTest\Listener\RouteParam;

use Laminas\EventManager\EventManagerInterface;
use Psr\Container\ContainerInterface;
use Laminas\EventManager\Event;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Olcs\Event\RouteParam;
use Olcs\Listener\RouteParam\BusRegMarker;
use Mockery as m;
use Olcs\Listener\RouteParams;
use Olcs\Service\Marker\MarkerService;
use Dvsa\Olcs\Transfer\Util\Annotation\AnnotationBuilder;
use Common\Service\Cqrs\Response;

final class BusRegMarkerTest extends TestCase
{
    private BusRegMarker $sut;
    public function setUp(): void
    {
        $this->sut = new BusRegMarker();
        parent::setUp();
    }

    public function testAttach(): void
    {
        $this->sut = new BusRegMarker();

        $mockEventManager = m::mock(EventManagerInterface::class);
        $mockEventManager->expects('attach')
            ->with(
                RouteParams::EVENT_PARAM . 'busRegId',
                m::on(function ($listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onBusRegMarker';
                }),
                1
            )
            ->andReturnNull();

        $this->sut->attach($mockEventManager);
    }

    protected function setupBusRegMarker(mixed $id, mixed $busRegData): void
    {
        $mockAnnotationBuilder = m::mock(AnnotationBuilder::class);
        $mockQueryService  = m::mock();

        $mockAnnotationBuilder->shouldReceive('createQuery')->once()->andReturnUsing(
            function ($dto) use ($id) {
                $this->assertSame($id, $dto->getId());
                return 'QUERY';
            }
        );

        $mockResult = m::mock(Response::class);
        if ($busRegData === false) {
            $mockResult->shouldReceive('isOk')->with()->once()->andReturn(false);
        } else {
            $mockResult->shouldReceive('isOk')->with()->once()->andReturn(true);
            $mockResult->shouldReceive('getResult')->with()->once()->andReturn($busRegData);
        }

        $mockQueryService->shouldReceive('send')->with('QUERY')->once()->andReturn($mockResult);

        $this->sut->setAnnotationBuilderService($mockAnnotationBuilder);
        $this->sut->setQueryService($mockQueryService);
    }

    public function testOnBusRegMarker(): void
    {
        $busRegId = 1;
        $busReg = ['id' => $busRegId];

        $mockMarkerService = m::mock(MarkerService::class);
        $this->sut->setMarkerService($mockMarkerService);

        $this->setupBusRegMarker($busRegId, $busReg);

        $mockMarkerService->expects('addData')->with('busReg', $busReg)->andReturnNull();

        $routeParam = new RouteParam();
        $routeParam->setValue($busRegId);

        $event = new Event(null, $routeParam);

        $this->sut->onBusRegMarker($event);
    }

    public function testOnBusRegMarkerQueryError(): void
    {
        $busRegId = 1;

        $this->setupBusRegMarker($busRegId, false);

        $routeParam = new RouteParam();
        $routeParam->setValue($busRegId);

        $event = new Event(null, $routeParam);

        $this->expectException(\RuntimeException::class);

        $this->sut->onBusRegMarker($event);
    }

    public function testInvoke(): void
    {
        $mockTransferAnnotationBuilder = m::mock();
        $mockQueryService = m::mock();
        $mockMarkerService = m::mock(MarkerService::class);

        $mockSl = m::mock(ContainerInterface::class);
        $mockSl->expects('get')->with('TransferAnnotationBuilder')->andReturn($mockTransferAnnotationBuilder);
        $mockSl->expects('get')->with('QueryService')->andReturn($mockQueryService);
        $mockSl->expects('get')->with(MarkerService::class)->andReturn($mockMarkerService);

        $service = $this->sut->__invoke($mockSl, BusRegMarker::class);

        $this->assertSame($this->sut, $service);
        $this->assertSame($mockTransferAnnotationBuilder, $this->sut->getAnnotationBuilderService());
        $this->assertSame($mockQueryService, $this->sut->getQueryService());
        $this->assertSame($mockMarkerService, $this->sut->getMarkerService());
    }
}
