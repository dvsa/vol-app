<?php

declare(strict_types=1);

namespace CommonTest\Common\Service\Cqrs\Command;

use Common\Exception\ResourceConflictException;
use Common\Service\Cqrs\Command\CommandService;
use Common\Service\Cqrs\Exception;
use Common\Service\Cqrs\Response as CqrsResponse;
use Common\Util\FileContent;
use Dvsa\Olcs\Transfer\Command\CommandContainer;
use Dvsa\Olcs\Transfer\Command\CommandContainerInterface;
use Dvsa\Olcs\Transfer\Command\CommandInterface;
use Dvsa\Olcs\Transfer\Command\LoggerOmitContentInterface;
use Dvsa\Olcs\Transfer\Command\User\UpdateUserLastLoginAt;
use Laminas\Http\Client\Exception\RuntimeException;
use Laminas\Http\Header\Cookie;
use Laminas\Http\Headers;
use Laminas\Http\Request;
use Laminas\Http\Response as HttpResponse;
use Laminas\Router\Exception\RuntimeException as RouterRuntimeException;
use Laminas\Session\Container;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(\Common\Service\Cqrs\Command\CommandService::class)]
final class CommandServiceTest extends MockeryTestCase
{
    public $mockContainer;
    public const string ROUTE_NAME = 'backend/aaa/bbb';

    public const string METHOD = 'POST';

    /** @var  CommandService */
    private $sut;

    /** @var  m\MockInterface | CommandContainerInterface */
    private $mockCmd;

    /** @var  m\MockInterface | \Laminas\Router\RouteInterface */
    private $mockRouter;

    /** @var  m\MockInterface | \Laminas\Http\Client */
    private $mockClient;

    /** @var  m\MockInterface | \Laminas\Http\Request */
    private $mockRequest;

    /** @var  m\MockInterface | \Common\Service\Helper\FlashMessengerHelperService */
    private $mockFlashMsgr;


    #[\Override]
    protected function setUp(): void
    {
        $mockDto = m::mock(CommandInterface::class);
        $mockDto->shouldReceive('getArrayCopy')->withNoArgs()->atMost(1)->andReturn([]);

        $this->mockCmd = m::mock(CommandContainer::class);
        $this->mockCmd
            ->shouldReceive('getRouteName')->withNoArgs()->atMost(1)->andReturn(self::ROUTE_NAME)
            ->shouldReceive('getMethod')->withNoArgs()->atMost(1)->andReturn(self::METHOD)
            ->shouldReceive('getDto')->withNoArgs()->atMost(1)->andReturn($mockDto);

        $this->mockRouter = m::mock(\Laminas\Router\RouteInterface::class)->makePartial();
        $this->mockClient = m::mock(\Laminas\Http\Client::class)->makePartial();
        $this->mockRequest = m::mock(\Laminas\Http\Request::class)->makePartial();
        $this->mockFlashMsgr = m::mock(\Common\Service\Helper\FlashMessengerHelperService::class);
        $this->mockContainer = m::mock(Container::class);
        $this->mockContainer->allows('offsetGet')->andReturn([])->byDefault();

        $this->sut = new CommandService(
            $this->mockRouter,
            $this->mockClient,
            $this->mockRequest,
            true,
            $this->mockFlashMsgr,
            $this->mockContainer
        );
    }

    public function testSend404ErrorWithRoute(): void
    {
        $this->mockCmd->shouldReceive('isValid')->withNoArgs()->once()->andReturn(true);
        $this->mockRouter->expects('assemble')
            ->with([], ['name' => 'api/backend/api/aaa/bbb/POST'])->andThrow(new RouterRuntimeException('err_message'));

        $this->expectException(Exception::class);
        $this->sut->send($this->mockCmd);
    }

    public function testSend422(): void
    {
        $this->mockCmd
            ->shouldReceive('isValid')->withNoArgs()->once()->andReturn(false)
            ->shouldReceive('getMessages')->withNoArgs()->once()->andReturn(['EXPECT_MESSAGES']);

        $this->mockFlashMsgr->shouldReceive('addErrorMessage')
            ->with('DEBUG: EXPECT_MESSAGES')->once()->andReturn('EXPECT_MESSAGES');

        $actual = $this->sut->send($this->mockCmd);

        $this->assertInvalidResponse($actual, 'EXPECT_MESSAGES', HttpResponse::STATUS_CODE_422);
    }

    public function testSend404(): void
    {
        $this->mockCmd->shouldReceive('isValid')->withNoArgs()->once()->andReturn(true);
        $this->mockRouter->shouldReceive('assemble')
            ->with([], ['name' => 'api/backend/api/aaa/bbb/POST'])->once()->andReturn('unit_uri');

        $mockResp = m::mock(HttpResponse::class);
        $mockResp->shouldReceive('getStatusCode')
            ->withNoArgs()->twice()->andReturn(HttpResponse::STATUS_CODE_404);

        $this->mockClient
            ->shouldReceive('getAdapter')->withNoArgs()->once()->andReturn()
            ->shouldReceive('send')->withNoArgs()->once()->andReturn($mockResp);

        $this->expectException(
            Exception\NotFoundException::class
        );
        $this->sut->send($this->mockCmd);
    }

    public function testSend403(): void
    {
        $this->mockCmd->shouldReceive('isValid')->withNoArgs()->once()->andReturn(true);
        $this->mockRouter->shouldReceive('assemble')
            ->with([], ['name' => 'api/backend/api/aaa/bbb/POST'])->once()->andReturn('unit_uri');

        $mockResp = m::mock(HttpResponse::class);
        $mockResp->shouldReceive('getStatusCode')
            ->withNoArgs()->times(3)->andReturn(HttpResponse::STATUS_CODE_403);
        $mockResp->shouldReceive('getBody')->with()->once()->andReturn('HTTP BODY');

        $this->mockClient
            ->shouldReceive('getAdapter')->withNoArgs()->once()->andReturn()
            ->shouldReceive('send')->withNoArgs()->once()->andReturn($mockResp);

        $this->expectException(Exception\AccessDeniedException::class);
        $this->sut->send($this->mockCmd);
    }

    public function testSend500(): void
    {
        $this->mockCmd->shouldReceive('isValid')->withNoArgs()->once()->andReturn(true);
        $this->mockRouter->shouldReceive('assemble')
            ->with([], ['name' => 'api/backend/api/aaa/bbb/POST'])->once()->andReturn('unit_uri');

        $mockResp = m::mock(HttpResponse::class);
        $mockResp->shouldReceive('getStatusCode')
            ->withNoArgs()->times(4)->andReturn(HttpResponse::STATUS_CODE_500);
        $mockResp->shouldReceive('getBody')->with()->once()->andReturn('HTTP BODY');

        $this->mockClient
            ->shouldReceive('getAdapter')->withNoArgs()->once()->andReturn()
            ->shouldReceive('send')->withNoArgs()->once()->andReturn($mockResp);

        $this->expectException(Exception::class);
        $this->sut->send($this->mockCmd);
    }

    public function testSendOtherException(): void
    {
        $this->mockCmd->shouldReceive('isValid')->withNoArgs()->once()->andReturn(true);
        $this->mockRouter->shouldReceive('assemble')
            ->with([], ['name' => 'api/backend/api/aaa/bbb/POST'])->once()->andReturn('unit_uri');

        $this->mockClient
            ->shouldReceive('getAdapter')->withNoArgs()->once()->andReturn()
            ->shouldReceive('send')->withNoArgs()->once()->andThrow(RuntimeException::class, 'ERROR');

        $this->expectException(Exception::class);
        $this->sut->send($this->mockCmd);
    }

    public function testSend409(): void
    {
        $this->expectException(ResourceConflictException::class);

        $this->mockCmd->shouldReceive('isValid')->withNoArgs()->once()->andReturn(true);
        $this->mockRouter->shouldReceive('assemble')
            ->with([], ['name' => 'api/backend/api/aaa/bbb/POST'])->once()->andReturn('unit_uri');

        $mockResp = m::mock(HttpResponse::class);
        $mockResp->shouldReceive('getStatusCode')->withNoArgs()->once()->andReturn(HttpResponse::STATUS_CODE_409);

        $this->mockClient
            ->shouldReceive('getAdapter')->withNoArgs()->once()->andReturn()
            ->shouldReceive('send')->withNoArgs()->once()->andReturn($mockResp);

        $this->sut->send($this->mockCmd);
    }

    public function testSendFile(): void
    {
        //  mock command
        $dtoData = [
            'xfile' => new FileContent('unit_fileName', 'unit_mime'),
        ];
        $mockDto = m::mock(LoggerOmitContentInterface::class);
        $mockDto->shouldAllowMockingMethod('getArrayCopy')->shouldReceive('getArrayCopy')->withNoArgs()->once()->andReturn($dtoData);

        $mockCmd = m::mock(CommandContainer::class)
            ->shouldReceive('getRouteName')->withNoArgs()->once()->andReturn(self::ROUTE_NAME)
            ->shouldReceive('getMethod')->withNoArgs()->once()->andReturn(self::METHOD)
            ->shouldReceive('getDto')->withNoArgs()->times(3)->andReturn($mockDto)
            ->shouldReceive('isValid')->withNoArgs()->once()->andReturn(true)
            ->getMock();

        //  mock
        $this->mockRouter
            ->shouldReceive('assemble')->once()->andReturnUsing(
                static function ($data, $path) use ($dtoData) {
                    static::assertEquals($dtoData, $data);
                    static::assertEquals(['name' => 'api/backend/api/aaa/bbb/' . self::METHOD], $path);
                    return 'unit_uri';
                }
            );

        $headers = new Headers();
        $headers->addHeaderLine('Content-type: should be removed');
        $headers->addHeaderLine('x-header: test for headers');

        $this->mockRequest->setHeaders($headers);
        $this->mockRequest
            ->shouldReceive('setUri')->once()->with('unit_uri')->andReturnNull()
            ->shouldReceive('setMethod')->once()->with(self::METHOD)->andReturnNull();

        $mockAdapter = m::mock(LoggerOmitContentInterface::class)
            ->shouldAllowMockingMethod('getShouldLogData')->shouldReceive('getShouldLogData')->withNoArgs()->once()->andReturn('shouldLog')
            ->getMock()->shouldAllowMockingMethod('setShouldLogData')->shouldReceive('setShouldLogData')->once()->with(false)->andReturnNull()
            ->getMock()->shouldAllowMockingMethod('setShouldLogData')->shouldReceive('setShouldLogData')->once()->with('shouldLog')->andReturnNull()
            ->getMock();

        $mockResp = m::mock(HttpResponse::class)->makePartial()
            ->shouldReceive('getStatusCode')->withNoArgs()->times(5)->andReturn(HttpResponse::STATUS_CODE_200)
            ->shouldReceive('getBody')->withNoArgs()->once()->andReturn('{"key":"EXPECTED"}')
            ->getMock();

        $this->mockClient
            ->shouldReceive('getAdapter')->withNoArgs()->once()->andReturn($mockAdapter)
            ->shouldReceive('setFileUpload')->once()->with('unit_fileName', 'xfile', null, 'unit_mime')->andReturnNull()
            ->shouldReceive('send')->withNoArgs()->once()->andReturn($mockResp);

        //  call & check
        $actual = $this->sut->send($mockCmd);

        $this->assertEquals(1, $this->mockClient->getRequest()->getHeaders()->count());
        $this->assertInstanceOf(CqrsResponse::class, $actual);
        $this->assertEquals(['key' => 'EXPECTED'], $actual->getResult());
    }

    public function testWhenCommandHasSecureTokenThenTokenIsApplied(): void
    {
        //  mock command
        $dtoData = [
            'secureToken' => 'exampleSecureToken',
        ];
        $dto = UpdateUserLastLoginAt::create($dtoData);

        $mockCmd = m::mock(CommandContainer::class)
            ->shouldReceive('getRouteName')->withNoArgs()->once()->andReturn(self::ROUTE_NAME)
            ->shouldReceive('getMethod')->withNoArgs()->once()->andReturn(self::METHOD)
            ->shouldReceive('getDto')->withNoArgs()->times(3)->andReturn($dto)
            ->shouldReceive('isValid')->withNoArgs()->once()->andReturn(true)
            ->getMock();

        //  mock
        $this->mockRouter
            ->shouldReceive('assemble')
            ->with(['secureToken' => 'exampleSecureToken'], ['name' => 'api/backend/api/aaa/bbb/POST'])->once()->andReturn('unit_uri');

        $headers = new Headers();

        $this->mockRequest->setHeaders($headers);
        $this->mockRequest
            ->shouldReceive('setUri')->once()->with('unit_uri')->andReturnNull()
            ->shouldReceive('setMethod')->once()->with(self::METHOD)->andReturnNull();

        $mockAdapter = m::mock(LoggerOmitContentInterface::class);

        $mockResp = m::mock(HttpResponse::class)->makePartial()
            ->shouldReceive('getStatusCode')->withNoArgs()->times(5)->andReturn(HttpResponse::STATUS_CODE_200)
            ->shouldReceive('getBody')->withNoArgs()->once()->andReturn('{"key":"EXPECTED"}')
            ->getMock();

        $this->mockClient
            ->shouldReceive('getAdapter')->withNoArgs()->once()->andReturn($mockAdapter)
            ->shouldReceive('send')->withNoArgs()->once()->andReturn($mockResp);

        $actual = $this->sut->send($mockCmd);

        $this->assertEquals(1, $this->mockClient->getRequest()->getHeaders()->count());
        $this->assertTrue($this->mockClient->getRequest()->getHeaders()->has('Cookie'));
        $this->assertEquals('secureToken=exampleSecureToken', $this->mockClient->getRequest()->getCookie()->getFieldValue());
        $this->assertInstanceOf(CqrsResponse::class, $actual);
        $this->assertEquals(['key' => 'EXPECTED'], $actual->getResult());
    }

    public function testWhenCommandHasSecureTokenThenTokenIsOverridden(): void
    {
        //  mock command
        $dtoData = [
            'secureToken' => 'exampleSecureToken',
        ];
        $dto = UpdateUserLastLoginAt::create($dtoData);

        $mockCmd = m::mock(CommandContainer::class)
            ->shouldReceive('getRouteName')->withNoArgs()->once()->andReturn(self::ROUTE_NAME)
            ->shouldReceive('getMethod')->withNoArgs()->once()->andReturn(self::METHOD)
            ->shouldReceive('getDto')->withNoArgs()->times(3)->andReturn($dto)
            ->shouldReceive('isValid')->withNoArgs()->once()->andReturn(true)
            ->getMock();

        //  mock
        $this->mockRouter
            ->shouldReceive('assemble')
            ->with(['secureToken' => 'exampleSecureToken'], ['name' => 'api/backend/api/aaa/bbb/POST'])->once()->andReturn('unit_uri');

        $headers = new Headers();
        $headers->addHeader(new Cookie(['secureToken' => 'someValueToBeOverridden']));

        $this->mockRequest->setHeaders($headers);
        $this->mockRequest
            ->shouldReceive('setUri')->once()->with('unit_uri')->andReturnNull()
            ->shouldReceive('setMethod')->once()->with(self::METHOD)->andReturnNull();

        $mockAdapter = m::mock(LoggerOmitContentInterface::class);

        $mockResp = m::mock(HttpResponse::class)->makePartial()
            ->shouldReceive('getStatusCode')->withNoArgs()->times(5)->andReturn(HttpResponse::STATUS_CODE_200)
            ->shouldReceive('getBody')->withNoArgs()->once()->andReturn('{"key":"EXPECTED"}')
            ->getMock();

        $this->mockClient
            ->shouldReceive('getAdapter')->withNoArgs()->once()->andReturn($mockAdapter)
            ->shouldReceive('send')->withNoArgs()->once()->andReturn($mockResp);

        $actual = $this->sut->send($mockCmd);

        $this->assertEquals(1, $this->mockClient->getRequest()->getHeaders()->count());
        $this->assertTrue($this->mockClient->getRequest()->getHeaders()->has('Cookie'));
        $this->assertEquals('secureToken=exampleSecureToken', $this->mockClient->getRequest()->getCookie()->getFieldValue());
        $this->assertInstanceOf(CqrsResponse::class, $actual);
        $this->assertEquals(['key' => 'EXPECTED'], $actual->getResult());
    }

    public function testWhenCommandHasNoSecureTokenThenTokenIsLeftIntact(): void
    {
        //  mock command
        $dtoData = [];
        $dto = UpdateUserLastLoginAt::create($dtoData);

        $mockCmd = m::mock(CommandContainer::class)
            ->shouldReceive('getRouteName')->withNoArgs()->once()->andReturn(self::ROUTE_NAME)
            ->shouldReceive('getMethod')->withNoArgs()->once()->andReturn(self::METHOD)
            ->shouldReceive('getDto')->withNoArgs()->times(3)->andReturn($dto)
            ->shouldReceive('isValid')->withNoArgs()->once()->andReturn(true)
            ->getMock();

        //  mock
        $this->mockRouter
            ->shouldReceive('assemble')
            ->with(['secureToken' => null], ['name' => 'api/backend/api/aaa/bbb/POST'])->once()->andReturn('unit_uri');

        $headers = new Headers();
        $headers->addHeader(new Cookie(['secureToken' => 'theDefaultValue']));

        $this->mockRequest->setHeaders($headers);
        $this->mockRequest
            ->shouldReceive('setUri')->once()->with('unit_uri')->andReturnNull()
            ->shouldReceive('setMethod')->once()->with(self::METHOD)->andReturnNull();

        $mockAdapter = m::mock(LoggerOmitContentInterface::class);

        $mockResp = m::mock(HttpResponse::class)->makePartial()
            ->shouldReceive('getStatusCode')->withNoArgs()->times(5)->andReturn(HttpResponse::STATUS_CODE_200)
            ->shouldReceive('getBody')->withNoArgs()->once()->andReturn('{"key":"EXPECTED"}')
            ->getMock();

        $this->mockClient
            ->shouldReceive('getAdapter')->withNoArgs()->once()->andReturn($mockAdapter)
            ->shouldReceive('send')->withNoArgs()->once()->andReturn($mockResp);

        $actual = $this->sut->send($mockCmd);

        $this->assertEquals(1, $this->mockClient->getRequest()->getHeaders()->count());
        $this->assertTrue($this->mockClient->getRequest()->getHeaders()->has('Cookie'));
        $this->assertEquals('secureToken=theDefaultValue', $this->mockClient->getRequest()->getCookie()->getFieldValue());
        $this->assertInstanceOf(CqrsResponse::class, $actual);
        $this->assertEquals(['key' => 'EXPECTED'], $actual->getResult());
    }

    /**
     * @psalm-param 'EXPECT_MESSAGES' $message
     * @psalm-param 422 $statusCode
     */
    private function assertInvalidResponse(CqrsResponse $actual, string $message, int $statusCode): void
    {
        $this->assertInstanceOf(CqrsResponse::class, $actual);
        $this->assertStringStartsWith($message, current($actual->getResult()['messages']));
        $this->assertEquals($statusCode, $actual->getHttpResponse()->getStatusCode());
    }

    public function testAddAuthorizationHeader(): void
    {
        //  mock command
        $dtoData = [];
        $dto = UpdateUserLastLoginAt::create($dtoData);

        $mockCmd = m::mock(CommandContainer::class)
            ->shouldReceive('getRouteName')->withNoArgs()->once()->andReturn(self::ROUTE_NAME)
            ->shouldReceive('getMethod')->withNoArgs()->once()->andReturn(self::METHOD)
            ->shouldReceive('getDto')->withNoArgs()->times(3)->andReturn($dto)
            ->shouldReceive('isValid')->withNoArgs()->once()->andReturn(true)
            ->getMock();

        //  mock
        $this->mockRouter
            ->shouldReceive('assemble')
            ->with(['secureToken' => null], ['name' => 'api/backend/api/aaa/bbb/POST'])->once()->andReturn('unit_uri');

        $this->mockContainer
            ->expects('offsetGet')
            ->with('storage')
            ->andReturn(['AccessToken' => 'access_token']);

        $headers = new Headers();
        $this->mockRequest->setHeaders($headers);
        $this->mockRequest
            ->shouldReceive('setUri')->once()->with('unit_uri')->andReturnNull()
            ->shouldReceive('setMethod')->once()->with(self::METHOD)->andReturnNull()
            ->shouldReceive('getHeaders')->withNoArgs()->once()->andReturn($headers);

        $mockAdapter = m::mock(LoggerOmitContentInterface::class);

        $mockResp = m::mock(HttpResponse::class)->makePartial()
            ->shouldReceive('getStatusCode')->withNoArgs()->times(5)->andReturn(HttpResponse::STATUS_CODE_200)
            ->shouldReceive('getBody')->withNoArgs()->once()->andReturn('{"key":"EXPECTED"}')
            ->getMock();

        $this->mockClient
            ->shouldReceive('getAdapter')->withNoArgs()->once()->andReturn($mockAdapter)
            ->shouldReceive('send')->withNoArgs()->once()->andReturn($mockResp);

        $actual = $this->sut->send($mockCmd);

        $this->assertInstanceOf(CqrsResponse::class, $actual);
        $this->assertArrayHasKey('Authorization', $headers->toArray());
        $this->assertSame('Bearer access_token', $headers->get('Authorization')->getFieldValue());
    }
}
