<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api;

use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Types\Type;
use Dvsa\Olcs\Api\Entity\Types\EncryptedStringType;
use Dvsa\Olcs\Api\Module;
use Laminas\Mvc\Application;
use Laminas\Mvc\ResponseSender\SendResponseEvent;
use Laminas\ServiceManager\ServiceManager;
use LmcRbacMvc\Service\AuthorizationService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Logging\Log\Logger;
use Olcs\Logging\Log\Processor\UserId;
use Olcs\Logging\Test\RecordingLogger;
use phpseclib3\Crypt\AES;
use Psr\Log\LogLevel;
use Psr\Log\NullLogger;
use Laminas\Mvc\MvcEvent;
use Laminas\EventManager\EventManagerInterface;

/**
 * Tests the Api Module php
 */
final class ModuleTest extends MockeryTestCase
{
    /** @var  Module */
    private $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = m::mock(Module::class)->makePartial()->shouldAllowMockingProtectedMethods();
    }

    /**
     * Restores the static Logger facade. Without this, the mock this test installs stays
     * installed for whatever test runs next, which then fails on log calls it never made.
     */
    protected function tearDown(): void
    {
        Logger::setLogger(new NullLogger());

        parent::tearDown();
    }

    public function testOnBootstrap(): void
    {
        $loginId = 123;

        $mockShm = m::mock();
        $mockShm->shouldReceive('attach')->once()
            ->with(
                \Laminas\Mvc\SendResponseListener::class,
                SendResponseEvent::EVENT_SEND_RESPONSE,
                m::type('callable')
            )
            ->andReturnNull();

        $mockEm = m::mock(EventManagerInterface::class);
        $mockEm->expects('getSharedManager')->withNoArgs()->andReturn($mockShm);

        $mockPvl = m::mock();
        $mockPvl->shouldReceive('attach')->with($mockEm, 1)->once()->andReturnNull();

        $mockAuth = m::mock(AuthorizationService::class);
        $identity = m::mock();
        $mockAuth->expects('getIdentity')->withNoArgs()->andReturn($identity);
        $user = m::mock();
        $identity->expects('getUser')->withNoArgs()->andReturn($user);
        $user->shouldReceive('getLoginId')->withNoArgs()->once()->andReturn($loginId);

        $mockUserIdProcessor = m::mock(UserId::class);
        $mockUserIdProcessor->shouldReceive('setUserId')->with($loginId)->once()->andReturnNull();

        $mockSm = m::mock(ServiceManager::class);
        $mockSm->expects('get')->with('PayloadValidationListener')->andReturn($mockPvl);
        $mockSm->expects('get')->with(AuthorizationService::class)->andReturn($mockAuth);
        $mockSm->expects('get')->with(UserId::class)->andReturn($mockUserIdProcessor);
        $mockSm->expects('get')->with('config')->andReturn([]);

        $mockApp = m::mock(Application::class);
        $mockApp->shouldReceive('getServiceManager')->withNoArgs()->twice()->andReturn($mockSm);
        $mockApp->expects('getEventManager')->withNoArgs()->andReturn($mockEm);

        $mockEvent = m::mock(MvcEvent::class);
        $mockEvent->shouldReceive('getApplication')->withNoArgs()->times(3)->andReturn($mockApp);

        $this->sut->onBootstrap($mockEvent);
    }

    public function testLogResponseHttp(): void
    {
        $logger = $this->setupLogger();

        $mockRespone = m::mock(\Laminas\Http\PhpEnvironment\Response::class);
        $mockRespone->shouldReceive('getContent')->with()->once()->andReturn('CONTENT');
        $mockRespone->shouldReceive('getStatusCode')->with()->twice()->andReturn(200);

        $this->sut->logResponse($mockRespone);

        $this->assertCount(1, $logger->records);
        $this->assertSame(LogLevel::DEBUG, $logger->records[0]['level']);
        $this->assertSame('API Response Sent', $logger->records[0]['message']);
        $this->assertSame(['status' => 200, 'content' => 'CONTENT'], $logger->records[0]['context']);
    }

    public function testLogResponseHttpEmptyOlcsDownloadHeader(): void
    {
        $logger = $this->setupLogger();

        $mockRespone = m::mock(\Laminas\Http\PhpEnvironment\Response::class);
        $mockRespone->shouldReceive('getContent')->with()->once()->andReturn('');
        $mockRespone->shouldReceive('getStatusCode')->with()->twice()->andReturn(206);

        $this->sut->logResponse($mockRespone);

        $this->assertCount(1, $logger->records);
        $this->assertNotSame('API Response is empty', $logger->records[0]['message']);
    }

    public function testLogResponseContentLong(): void
    {
        $logger = $this->setupLogger();

        $content = str_repeat('X', 1010);

        $mockRespone = m::mock(\Laminas\Http\PhpEnvironment\Response::class);
        $mockRespone->shouldReceive('getContent')->with()->once()->andReturn($content);
        $mockRespone->shouldReceive('getStatusCode')->with()->twice()->andReturn(200);

        $this->sut->logResponse($mockRespone);

        $this->assertCount(1, $logger->records);
        $this->assertSame(LogLevel::DEBUG, $logger->records[0]['level']);
        $this->assertSame('API Response Sent', $logger->records[0]['message']);
        $this->assertSame(str_repeat('X', 1000) . '...', $logger->records[0]['context']['content']);
    }

    public function testInitDoctrineEncrypterType(): void
    {
        if (!EncryptedStringType::hasType(EncryptedStringType::TYPE)) {
            EncryptedStringType::addType(EncryptedStringType::TYPE, EncryptedStringType::class);
        }

        $platform = m::mock(MySQLPlatform::class);
        $testData = '{"firstname":"STEVE","surname":"FOX","dateofbirth":"1969-06-09"}';
        $this->sut->initDoctrineEncrypterType(['olcs-doctrine' => ['encryption_key' => '32byte32byte32byte32byte32byte32']]);

        $doctrineEncryptedString = Type::getType('encrypted_string');

        $encryptedValue = $doctrineEncryptedString->convertToDatabaseValue($testData, $platform);
        $decryptedValue = $doctrineEncryptedString->convertToPhpValue($encryptedValue, $platform);

        $this->assertSame($decryptedValue, $testData);
    }

    /**
     * Install an in-memory recording logger so callers can assert on captured records.
     */
    private function setupLogger(): RecordingLogger
    {
        $logger = new RecordingLogger();
        Logger::setLogger($logger);

        return $logger;
    }
}
