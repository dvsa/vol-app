<?php

declare(strict_types=1);

namespace OlcsTest\Listener\RouteParam;

use Common\Exception\ResourceNotFoundException;
use Common\RefData;
use Laminas\EventManager\EventManagerInterface;
use Psr\Container\ContainerInterface;
use Laminas\EventManager\Event;
use Olcs\Event\RouteParam;
use Olcs\Listener\RouteParams;
use Olcs\Listener\RouteParam\BusRegId;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery as m;
use Dvsa\Olcs\Transfer\Query\Bus\BusReg;

final class BusRegIdTest extends MockeryTestCase
{
    private BusRegId $sut;

    public function setUp(): void
    {
        $this->sut = new BusRegId();

        parent::setUp();
    }

    public function setupMockBusReg(mixed $id, mixed $data): void
    {
        $mockAnnotationBuilder = m::mock();
        $mockQueryService  = m::mock();

        $mockAnnotationBuilder->shouldReceive('createQuery')->once()->andReturnUsing(
            function (BusReg $dto) use ($id) {
                $this->assertSame($id, $dto->getId());
                return 'QUERY';
            }
        );

        $mockResult = m::mock();
        $mockResult->shouldReceive('isOk')->with()->once()->andReturn(true);
        $mockResult->shouldReceive('getResult')->with()->once()->andReturn($data);

        $mockQueryService->shouldReceive('send')->with('QUERY')->once()->andReturn($mockResult);

        $this->sut->setAnnotationBuilder($mockAnnotationBuilder);
        $this->sut->setQueryService($mockQueryService);
    }

    public function testAttach(): void
    {
        $mockEventManager = m::mock(EventManagerInterface::class);
        $mockEventManager->expects('attach')
            ->with(
                RouteParams::EVENT_PARAM . 'busRegId',
                m::on(function (\Closure $listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onBusRegId';
                }),
                1
            )
            ->andReturnNull();

        $this->sut->attach($mockEventManager);
    }

    public function testOnBusRegId(): void
    {
        $id = 69;
        $busReg = [
            'id' => $id,
            'status' => [
                'id' => RefData::BUSREG_STATUS_REGISTERED,
                'description' => 'description',
            ],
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
        $routeParam->setTarget(
            m::mock()
            ->shouldReceive('trigger')
            ->once()
            ->with('licence', 101)
            ->andReturnNull()
            ->getMock()
        );
        $event = new Event(null, $routeParam);

        $this->setupMockBusReg($id, $busReg);

        $mockPlaceholder = m::mock()
            ->shouldReceive('getContainer')
            ->once()
            ->with('busReg')
            ->andReturn(
                m::mock()
                ->shouldReceive('set')
                ->once()
                ->with($busReg)
                ->andReturnNull()
                ->getMock()
            )
            ->getMock();

        $mockViewHelperManager = m::mock(\Laminas\View\HelperPluginManager::class)
            ->shouldReceive('get')
            ->once()
            ->with('placeholder')
            ->andReturn($mockPlaceholder)
            ->getMock();

        $this->sut->setViewHelperManager($mockViewHelperManager);

        $mockNavigation = m::mock()
            ->shouldReceive('findOneById')
            ->once()
            ->with('licence_bus_short')
            ->andReturn(
                m::mock()
                ->shouldReceive('setVisible')
                ->once()
                ->with(false)
                ->andReturnNull()
                ->getMock()
            )
            ->getMock();

        $this->sut->setNavigationService($mockNavigation);

        $this->sut->onBusRegId($event);
    }

    public function testInvoke(): void
    {
        $mockViewHelperManager = m::mock(\Laminas\View\HelperPluginManager::class);
        $mockNavigation = m::mock();
        $mockTransferAnnotationBuilder = m::mock();
        $mockQueryService = m::mock();

        $mockSl = m::mock(ContainerInterface::class);
        $mockSl->expects('get')->with('ViewHelperManager')->andReturn($mockViewHelperManager);
        $mockSl->expects('get')->with('navigation')->andReturn($mockNavigation);
        $mockSl->expects('get')->with('TransferAnnotationBuilder')->andReturn($mockTransferAnnotationBuilder);
        $mockSl->expects('get')->with('QueryService')->andReturn($mockQueryService);

        $service = $this->sut->__invoke($mockSl, BusRegId::class);

        $this->assertSame($this->sut, $service);
        $this->assertSame($mockViewHelperManager, $this->sut->getViewHelperManager());
        $this->assertSame($mockTransferAnnotationBuilder, $this->sut->getAnnotationBuilder());
        $this->assertSame($mockQueryService, $this->sut->getQueryService());
        $this->assertSame($mockNavigation, $this->sut->getNavigationService());
    }

    public function testOnBusRegIdNotFound(): void
    {
        $this->expectException(ResourceNotFoundException::class);

        $id = 69;

        $routeParam = new RouteParam();
        $routeParam->setValue($id);

        $event = new Event(null, $routeParam);

        $mockAnnotationBuilder = m::mock();
        $mockQueryService  = m::mock();

        $mockAnnotationBuilder->shouldReceive('createQuery')->once()->andReturnUsing(
            function (BusReg $dto) use ($id) {
                $this->assertSame($id, $dto->getId());
                return 'QUERY';
            }
        );

        $mockResult = m::mock();
        $mockResult->shouldReceive('isOk')->with()->once()->andReturn(false);

        $mockQueryService->shouldReceive('send')->with('QUERY')->once()->andReturn($mockResult);

        $this->sut->setAnnotationBuilder($mockAnnotationBuilder);
        $this->sut->setQueryService($mockQueryService);

        $this->sut->onBusRegId($event);
    }
}
