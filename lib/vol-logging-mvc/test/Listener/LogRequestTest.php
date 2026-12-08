<?php

declare(strict_types=1);

namespace OlcsTest\Logging\Mvc\Listener;

use Laminas\EventManager\EventManagerInterface;
use Laminas\Http\Request;
use Laminas\Mvc\MvcEvent;
use Laminas\Router\Http\RouteMatch;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Olcs\Logging\CliLoggableInterface;
use Olcs\Logging\Mvc\Listener\LogRequest;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Laminas\Uri\Http;
use Laminas\Mvc\ApplicationInterface;

final class LogRequestTest extends TestCase
{
    private function getMockLog()
    {
        return m::mock(LoggerInterface::class);
    }

    public function testAttach(): void
    {
        $sut = new LogRequest();

        $mockEvents = m::mock(EventManagerInterface::class);
        $mockEvents->shouldReceive('attach')->once()
            ->with(MvcEvent::EVENT_ROUTE, [$sut, 'onRoute'], 10000)
            ->andReturnNull();

        $mockEvents->shouldReceive('attach')->once()
            ->with(MvcEvent::EVENT_DISPATCH, [$sut, 'onDispatch'], 10000)
            ->andReturnNull();

        $mockEvents->shouldReceive('attach')->once()
            ->with(MvcEvent::EVENT_FINISH, [$sut, 'onDispatchEnd'], 10000)
            ->andReturnNull();

        $sut->attach($mockEvents);
    }

    public function testInvoke(): void
    {
        $mockLog = $this->getMockLog();

        $mockSl = m::mock(ContainerInterface::class);
        $mockSl->expects('get')->with('Logger')->andReturn($mockLog);

        $sut = new LogRequest();
        $service = $sut->__invoke($mockSl, LogRequest::class);

        $this->assertSame($sut, $service);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('httpOnDispatchProvider')]
    public function testHttpOnRoute(string $content, bool $shouldLogContent): void
    {
        $route = ['controller' => 'index', 'action' => 'index'];
        $query = [];
        $post = [];
        $method = 'GET';
        $path = '/';
        $headers = [];

        $expectedData = [
            'path' => $path,
            'method' => $method,
            'route_params' => $route,
            'get' => $query,
            'post' => $post,
            'headers' => $headers,
        ];
        $expectedData['content'] = $shouldLogContent ? $content : 'MAX_CONTENT_LENGTH_TO_LOG exceeded';

        $mockRequest = m::mock(Request::class);
        $queryMock = m::mock();
        $mockRequest->expects('getQuery')->withNoArgs()->andReturn($queryMock);
        $queryMock->expects('getArrayCopy')->withNoArgs()->andReturn($query);
        $uri = m::mock(Http::class);
        $mockRequest->expects('getUri')->withNoArgs()->andReturn($uri);
        $uri->expects('__toString')->withNoArgs()->andReturn($path);
        $mockRequest->expects('getMethod')->withNoArgs()->andReturn($method);
        $postMock = m::mock();
        $mockRequest->expects('getPost')->withNoArgs()->andReturn($postMock);
        $postMock->expects('getArrayCopy')->withNoArgs()->andReturn($post);
        $headersMock = m::mock();
        $mockRequest->expects('getHeaders')->withNoArgs()->andReturn($headersMock);
        $headersMock->expects('toArray')->withNoArgs()->andReturn($headers);
        $mockRequest->shouldReceive('getContent')->withNoArgs()->andReturn($content);

        $mockRequest
            ->shouldReceive('getHeader')
            ->with('Content-Length')->twice()
            ->andReturn(
                m::mock(\Laminas\Http\Header\ContentLength::class)
                    ->expects('getFieldValue')->withNoArgs()
                    ->andReturn(strlen($content))
                    ->getMock()
            );

        $mockEvent = m::mock(MvcEvent::class);
        $mockEvent->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($mockRequest);
        $routeMatch = m::mock(\Laminas\Router\RouteMatch::class);
        $mockEvent->expects('getRouteMatch')->withNoArgs()->andReturn($routeMatch);
        $routeMatch->shouldReceive('getParams')->withNoArgs()->once()->andReturn($route);

        $mockLog = $this->getMockLog();
        $mockLog->expects('debug')->with('Request received', ['data' => $expectedData])->andReturnNull();

        $sut = new LogRequest();
        $sut->setLogger($mockLog);
        $sut->onRoute($mockEvent);
    }

    public static function httpOnDispatchProvider(): \Iterator
    {
        yield 'acceptable content size' => ['foo', true];
        yield 'content too large' => [str_pad('foo', 3000), false];
    }

    public function testHttpOnDispatchEnd(): void
    {
        $params = ['request' => 'http://foo.com/bar', 'code' => '200', 'status' => 'OK'];

        $mockResponse = m::mock(\Laminas\Http\Response::class);
        $mockResponse->expects('getStatusCode')->withNoArgs()->andReturn('200');
        $mockResponse->expects('getReasonPhrase')->withNoArgs()->andReturn('OK');

        $mockRequest = m::mock(Request::class);
        $mockRequest->expects('getUriString')->withNoArgs()->andReturn('http://foo.com/bar');

        $mockEvent = m::mock(MvcEvent::class);
        $mockEvent->expects('getResponse')->withNoArgs()->andReturn($mockResponse);
        $mockEvent->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($mockRequest);

        $mockLog = $this->getMockLog();
        $mockLog->expects('debug')->with('Request completed', ['data' => $params])->andReturnNull();

        $sut = new LogRequest();
        $sut->setLogger($mockLog);
        $sut->onDispatchEnd($mockEvent);
    }

    public function testHttpOnDispatch(): void
    {
        $mockController = m::mock();

        $params = [
            'controller' => $mockController::class,
            'action' => 'foo',
        ];

        $mockRequest = m::mock(Request::class);

        $routeMatch = m::mock(\Laminas\Router\RouteMatch::class);
        $routeMatch->expects('getParam')->with('controller')->andReturn('ControllerAlias');
        $routeMatch->expects('getParam')->with('action')->andReturn('foo');

        $mockEvent = m::mock(MvcEvent::class);
        $mockEvent->shouldReceive('getRouteMatch')->withNoArgs()->twice()->andReturn($routeMatch);
        $application = m::mock(ApplicationInterface::class);
        $mockEvent->expects('getApplication')->withNoArgs()->andReturn($application);
        $serviceManager = m::mock();
        $application->expects('getServiceManager')->withNoArgs()->andReturn($serviceManager);
        $get = m::mock();
        $serviceManager->expects('get')->with('ControllerManager')->andReturn($get);
        $get->expects('get')
            ->with('ControllerAlias')
            ->andReturn($mockController);

        $mockEvent->shouldReceive('getRequest')->withNoArgs()->once()->andReturn($mockRequest);

        $mockLog = $this->getMockLog();
        $mockLog->expects('debug')->with('Request dispatched', ['data' => $params])->andReturnNull();

        $sut = new LogRequest();
        $sut->setLogger($mockLog);
        $sut->onDispatch($mockEvent);
    }

    public function testConsoleOnDispatch(): void
    {
        $mockRequest = m::mock(CliLoggableInterface::class);
        $mockRequest->expects('getScriptPath')->withNoArgs()->andReturn('file.php');
        $mockRequest->expects('getScriptParams')->withNoArgs()->andReturn(['file.php', 'route-name', '--help']);

        $mockEvent = m::mock(MvcEvent::class);
        $mockEvent->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($mockRequest);

        $mockLog = $this->getMockLog();
        $mockLog->expects('debug')->with(
            'Request received',
            [
                'data' => [
                    'path' => 'file.php',
                    'params' => ['file.php', 'route-name', '--help'],
                ],
            ]
        )->andReturnNull();

        $mockRouteMatch = m::mock(RouteMatch::class);

        $sut = new LogRequest();
        $sut->setLogger($mockLog);
        $sut->onRoute($mockEvent);
    }

    public function testConsoleOnDispatchEnd(): void
    {
        $mockRequest = m::mock(CliLoggableInterface::class);

        $mockEvent = m::mock(MvcEvent::class);
        $mockEvent->shouldNotReceive('getResponse');
        $mockEvent->shouldReceive('getRequest')->withNoArgs()->once()->andReturn($mockRequest);

        $mockLog = $this->getMockLog();
        $mockLog->shouldNotReceive('debug');

        $sut = new LogRequest();
        $sut->setLogger($mockLog);
        $sut->onDispatchEnd($mockEvent);
    }
}
