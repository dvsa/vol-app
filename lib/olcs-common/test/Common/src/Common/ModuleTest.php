<?php

declare(strict_types=1);

namespace CommonTest;

use Common\Module;
use Psr\Container\ContainerInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Mvc\Application;
use Laminas\Validator\Csrf;
use Laminas\Uri\Http;
use Laminas\Http\Headers;

#[\PHPUnit\Framework\Attributes\CoversClass(\Common\Module::class)]
final class ModuleTest extends MockeryTestCase
{
    private static $cfg = [
        'csrf' => [
            'timeout' => 9999,
            'whitelist' => [
                'unit_whitelisted_path',
            ],
        ],
    ];

    /** @var Module */
    protected $sut;

    /** @var  m\MockInterface */
    private $mockReq;

    /** @var  \Laminas\Mvc\MvcEvent | m\MockInterface */
    private $mockEvent;

    /** @var  ContainerInterface | m\MockInterface */
    private $mockSm;

    /** @var  m\MockInterface */
    private $mockApp;

    #[\Override]
    protected function setUp(): void
    {
        $this->sut = new Module();

        $this->mockReq = m::mock(\Laminas\Http\Request::class);

        $this->mockSm = m::mock(ContainerInterface::class);
        $this->mockSm->shouldReceive('get')->with('config')->andReturn(self::$cfg);

        $this->mockApp = m::mock(Application::class);
        $this->mockApp->shouldReceive('getServiceManager')->withNoArgs()->andReturn($this->mockSm);

        $this->mockEvent = m::mock(\Laminas\Mvc\MvcEvent::class);
        $this->mockEvent
            ->expects('getRequest')->withNoArgs()->andReturn($this->mockReq);
    }

    public function testValidateCsrfTokenNotPost(): void
    {
        $this->mockReq->expects('isPost')->withNoArgs()->andReturn(false);

        $this->mockEvent->shouldReceive('getApplication')->never();

        $this->assertNull($this->sut->validateCsrfToken($this->mockEvent));
    }

    public function testValidateCsrfTokenWitelisted(): void
    {
        $this->mockReq
            ->expects('isPost')->withNoArgs()->andReturn(true)
            ->shouldReceive('getPost')->never();
        $uri = m::mock(Http::class);
        $this->mockReq->expects('getUri')->withNoArgs()->andReturn($uri);
        $uri->expects('getPath')->withNoArgs()->andReturn('unit_whitelisted_path');

        $this->mockEvent->shouldReceive('getApplication')->withNoArgs()->once()->andReturn($this->mockApp);

        $this->assertNull($this->sut->validateCsrfToken($this->mockEvent));
    }

    public function testValidateCsrfTokenEmptyPost(): void
    {
        $this->mockReq->expects('isPost')->withNoArgs()->andReturn(false);
        $this->mockReq->shouldNotReceive('getPost');

        $this->mockEvent->shouldReceive('getApplication')->never();

        $this->assertNull($this->sut->validateCsrfToken($this->mockEvent));
    }

    public function testValidateCsrfTokenValid(): void
    {
        $validator = new Csrf(['name' => 'security']);
        $hash = $validator->getHash();

        $mockParams = m::mock(\Laminas\Stdlib\Parameters::class)
            ->expects('count')->withNoArgs()->andReturn(1)
            ->getMock();

        $uri = m::mock(Http::class);
        $this->mockReq->expects('getUri')->withNoArgs()->andReturn($uri);
        $uri->expects('getPath')->withNoArgs()->andReturn('unit_NOT_whitelisted_path');
        $this->mockReq
            ->shouldReceive('isPost')->withNoArgs()->once()->andReturn(true)
            ->shouldReceive('getPost')->once()->withNoArgs()->andReturn($mockParams)
            ->shouldReceive('getPost')->once()->with('security')->andReturn($hash);

        $this->mockEvent->shouldReceive('getApplication')->withNoArgs()->once()->andReturn($this->mockApp);

        $this->assertNull($this->sut->validateCsrfToken($this->mockEvent));
    }

    public function testValidateCsrfTokenNotValid(): void
    {
        $mockFlashHlp = m::mock(\Common\Service\Helper\FlashMessengerHelperService::class);
        $mockFlashHlp->shouldReceive('addErrorMessage')->once()->with('csrf-message')->andReturnNull();
        $this->mockSm->expects('get')->with('Helper\FlashMessenger')->andReturn($mockFlashHlp);

        $mockParams = m::mock(\Laminas\Stdlib\Parameters::class)
            ->expects('count')->withNoArgs()->andReturn(1)
            ->getMock();

        $uri = m::mock(Http::class);
        $this->mockReq->expects('getUri')->withNoArgs()->andReturn($uri);
        $uri->expects('getPath')->withNoArgs()->andReturn('unit_NOT_whitelisted_host');
        $this->mockReq
            ->shouldReceive('isPost')->withNoArgs()->once()->andReturn(true)
            ->shouldReceive('getPost')->once()->withNoArgs()->andReturn($mockParams)
            ->shouldReceive('getPost')->once()->with('security')->andReturn('NOT VALID HASH')
            ->shouldReceive('setMethod')->once()->with(\Laminas\Http\Request::METHOD_GET)->andReturnNull();

        $this->mockEvent->shouldReceive('getApplication')->withNoArgs()->once()->andReturn($this->mockApp);
        $response = m::mock();
        $this->mockEvent->expects('getResponse')->withNoArgs()->andReturn($response);
        $headers = m::mock(Headers::class);
        $response->expects('getHeaders')->withNoArgs()->andReturn($headers);
        $headers->shouldReceive('addHeaderLine')
            ->once()
            ->with('X-CSRF-error', '1')
            ->andReturnNull();

        $this->assertNull($this->sut->validateCsrfToken($this->mockEvent));
    }
}
