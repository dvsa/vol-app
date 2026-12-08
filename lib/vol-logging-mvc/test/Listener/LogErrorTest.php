<?php

declare(strict_types=1);

namespace OlcsTest\Logging\Mvc\Listener;

use Laminas\EventManager\EventManagerInterface;
use Laminas\Mvc\MvcEvent;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Olcs\Logging\Helper\LogException;
use Olcs\Logging\Mvc\Listener\LogError;
use Olcs\Logging\Log\Processor\RequestId;
use Psr\Container\ContainerInterface;
use Laminas\Router\RouteMatch;

final class LogErrorTest extends TestCase
{
    public function testAttach(): void
    {
        $sut = new LogError();

        $mockEvents = m::mock(EventManagerInterface::class);
        $mockEvents->shouldReceive('attach')->once()
            ->with(MvcEvent::EVENT_DISPATCH_ERROR, [$sut, 'onDispatchError'], 0)
            ->andReturnNull();
        $mockEvents->shouldReceive('attach')->once()
            ->with(MvcEvent::EVENT_RENDER_ERROR, [$sut, 'onDispatchError'], 0)
            ->andReturnNull();

        $sut->attach($mockEvents);
    }

    public function testInvoke(): void
    {
        $mockHelper = m::mock(LogException::class);

        $mockRequestId = m::mock(RequestId::class);
        $mockRequestId->shouldReceive('getIdentifier')->withNoArgs()->once()->andReturn('IDENTIFIER');

        $mockSl = m::mock(ContainerInterface::class);
        $mockSl->expects('get')->with(LogException::class)->andReturn($mockHelper);
        $mockSl->expects('get')->with(RequestId::class)->andReturn($mockRequestId);

        $sut = new LogError();
        $service = $sut->__invoke($mockSl, LogError::class);

        $this->assertSame($sut, $service);
        $this->assertSame($mockHelper, $service->getLogExceptionHelper());
        $this->assertSame('IDENTIFIER', $service->getIdentifier());
    }

    public function testOnDispatchError(): void
    {
        $exception = new \Exception();
        $params = ['controller' => 'index', 'action' => 'index'];

        $mockEvent = m::mock(MvcEvent::class);
        $mockEvent->shouldReceive('getParam')->with('exception')->twice()->andReturn($exception);
        $mockEvent->expects('getParam')->with('exceptionNoLog')->andReturn(null);
        $routeMatch = m::mock(RouteMatch::class);
        $mockEvent->expects('getRouteMatch')->withNoArgs()->andReturn($routeMatch);
        $routeMatch->shouldReceive('getParams')->withNoArgs()->once()->andReturn($params);

        $mockHelper = m::mock(LogException::class);
        $mockHelper->expects('logException')->with($exception, ['data' => $params])->andReturnNull();

        $sut = new LogError();
        $sut->setLogExceptionHelper($mockHelper);

        $sut->onDispatchError($mockEvent);
    }

    public function testOnDispatchErrorNoException(): void
    {
        $mockEvent = m::mock(MvcEvent::class);
        $mockEvent->shouldReceive('getParam')->once()->with('exception')->andReturn(null);

        $sut = new LogError();
        $sut->onDispatchError($mockEvent);
    }

    public function testOnDispatchExceptionNoLog(): void
    {
        $exception = new \Exception();

        $mockEvent = m::mock(MvcEvent::class);
        $mockEvent->shouldReceive('getParam')->once()->with('exception')->andReturn($exception);
        $mockEvent->expects('getParam')->with('exceptionNoLog')->andReturn(true);

        $sut = new LogError();
        $sut->onDispatchError($mockEvent);
    }
}
