<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Nr;

use Dvsa\Olcs\Api\Service\Nr\InrClient;
use Laminas\Http\Client as RestClient;
use Laminas\Http\Request;
use Laminas\Http\Response;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Logging\Log\Logger;
use Laminas\Http\Client\Adapter\AdapterInterface;

/**
 * Class InrClientTest
 * @package Dvsa\OlcsTest\Api\Service\Nr
 */
final class InrClientTest extends MockeryTestCase
{
    #[\Override]
    public function setUp(): void
    {
        Logger::setLogger(new \Psr\Log\NullLogger());
    }

    /**
     * Tests makeRequest
     */
    public function testMakeRequest(): void
    {
        $statusCode = 202;
        $requestBody = 'xml';

        $mockRequest = m::mock(Request::class);
        $mockRequest->shouldReceive('setContent')->once()->with($requestBody)->andReturnNull();
        $mockRequest->shouldReceive('setMethod')->once()->with(Request::METHOD_POST)->andReturnNull();
        $mockRequest->shouldReceive('toString')->withNoArgs()->once()->andReturnNull();

        $mockResponse = m::mock(Response::class);
        $mockResponse->shouldReceive('getStatusCode')->withNoArgs()->twice()->andReturn($statusCode);
        $mockResponse->shouldReceive('toString')->withNoArgs()->once()->andReturnNull();

        $mockClient = m::mock(RestClient::class);
        $mockClient->shouldReceive('setEncType')->once()->with('text/xml')->andReturnNull();
        $mockClient->shouldReceive('getRequest')->withNoArgs()->times(3)->andReturn($mockRequest);
        $mockClient->shouldReceive('send')->withNoArgs()->once()->andReturn($mockResponse);

        $sut = new InrClient($mockClient);

        $this->assertSame($statusCode, $sut->makeRequestReturnStatusCode($requestBody));
    }

    public function testClose(): void
    {
        $mockRestClient = m::mock(RestClient::class);
        $adapter = m::mock(AdapterInterface::class);
        $mockRestClient->expects('getAdapter')->withNoArgs()->andReturn($adapter);
        $adapter->shouldReceive('close')->once()->withNoArgs()->andReturnNull();

        $sut = new InrClient($mockRestClient);
        $sut->close();
    }

    public function testGetRestClient(): void
    {
        $mockRestClient = m::mock(RestClient::class);
        $sut = new InrClient($mockRestClient);
        $this->assertSame($mockRestClient, $sut->getRestClient());
    }
}
