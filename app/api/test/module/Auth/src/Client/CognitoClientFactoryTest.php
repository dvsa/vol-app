<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Auth\Client;

use Dvsa\Authentication\Cognito\Client;
use Dvsa\Olcs\Auth\Client\CognitoClientFactory;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Psr\Cache\CacheItemPoolInterface;
use Dvsa\OlcsTest\MocksServicesTrait;

/**
 * Class CognitoClientFactoryTest
 * @see CognitoClientFactory
 */
final class CognitoClientFactoryTest extends MockeryTestCase
{
    use MocksServicesTrait;

    public const array CONFIG_WITH_WITH_VALID_SETTINGS = [
        CognitoClientFactory::CONFIG_CLIENT_ID => 'client_id',
        CognitoClientFactory::CONFIG_CLIENT_SECRET => 'client_secret',
        CognitoClientFactory::CONFIG_POOL_ID => 'pool_id',
        CognitoClientFactory::CONFIG_REGION => 'region',
        CognitoClientFactory::CONFIG_NBF_LEEWAY => 2,
        CognitoClientFactory::CONFIG_HTTP => [],
    ];

    private CognitoClientFactory $sut;

    private CacheItemPoolInterface $jwksCache;

    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeIsCallable(): void
    {
        // Setup
        $this->setUpSut();

        // Assert
        $this->assertIsCallable($this->sut->__invoke(...));
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeReturnsAnInstanceOfClient(): void
    {
        // Setup
        $this->setUpSut();
        $this->configService(static::CONFIG_WITH_WITH_VALID_SETTINGS);

        // Execute
        $result = $this->sut->__invoke($this->serviceManager(), null);

        // Assert
        $this->assertInstanceOf(Client::class, $result);
    }

    /**
     * Without a cache pool the client re-downloads the JWKS from Cognito on every decoded
     * token, so this asserts the wiring rather than the library's own caching behaviour.
     */
    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeGivesTheClientTheJwksCachePool(): void
    {
        // Setup
        $this->setUpSut();
        $this->configService(static::CONFIG_WITH_WITH_VALID_SETTINGS);

        // Execute
        $result = $this->sut->__invoke($this->serviceManager(), null);

        // Assert
        $this->assertSame($this->jwksCache, $result->getCache());
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\DataProvider('issuerProvider')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeUsesTheEndpointAndIssuerWhenConfigured(array $config, string $expectedIssuer): void
    {
        // Setup
        $this->setUpSut();
        $this->configService([...static::CONFIG_WITH_WITH_VALID_SETTINGS, ...$config]);

        // Execute
        $result = $this->sut->__invoke($this->serviceManager(), null);

        // Assert
        $this->assertSame($expectedIssuer, $result->getIssuer());
    }

    /**
     * Unless an issuer is configured, it is the endpoint the client calls followed by the pool id.
     */
    public static function issuerProvider(): \Iterator
    {
        yield 'Neither, as deployed' => [
            [],
            'https://cognito-idp.region.amazonaws.com/pool_id',
        ];
        yield 'Endpoint' => [
            [CognitoClientFactory::CONFIG_ENDPOINT => 'https://127.0.0.1:9297'],
            'https://127.0.0.1:9297/pool_id',
        ];
        yield 'Endpoint and issuer' => [
            [
                CognitoClientFactory::CONFIG_ENDPOINT => 'https://127.0.0.1:9297',
                CognitoClientFactory::CONFIG_ISSUER => 'https://issuer.example.org/pool_id',
            ],
            'https://issuer.example.org/pool_id',
        ];
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeGivesTheAwsClientTheConfiguredCredentials(): void
    {
        // Setup
        $this->setUpSut();
        $this->configService([
            ...static::CONFIG_WITH_WITH_VALID_SETTINGS,
            CognitoClientFactory::CONFIG_CREDENTIALS => ['key' => 'local key', 'secret' => 'local secret'],
        ]);

        // Execute
        $result = $this->sut->__invoke($this->serviceManager(), null);

        // Assert
        $awsClient = (new \ReflectionProperty(Client::class, 'cognitoClient'))->getValue($result);
        $credentials = $awsClient->getCredentials()->wait();
        $this->assertSame(['local key', 'local secret'], [$credentials->getAccessKeyId(), $credentials->getSecretKey()]);
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeThrowsExceptionWhenConfigCognitoNamespaceNotDefined(): void
    {
        // Setup
        $this->setUpSut();
        $this->configService([]);

        // Expectations
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(CognitoClientFactory::EXCEPTION_MESSAGE_NAMESPACE_MISSING);

        // Execute
        $this->sut->__invoke($this->serviceManager(), null);
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\DataProvider('incorrectSettingsProvider')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeThrowsExceptionWhenConfigSettingsNotDefined(array $config): void
    {
        // Setup
        $this->setUpSut();
        $this->configService($config);

        // Expectations
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(CognitoClientFactory::EXCEPTION_MESSAGE_OPTION_MISSING);

        // Execute
        $this->sut->__invoke($this->serviceManager(), null);
    }

    #[\Override]
    public function setUp(): void
    {
        $this->setUpServiceManager();

        $this->jwksCache = m::mock(CacheItemPoolInterface::class);
        $this->serviceManager->setService(CognitoClientFactory::JWKS_CACHE_SERVICE, $this->jwksCache);
    }

    private function setUpSut(): void
    {
        $this->sut = new CognitoClientFactory();
    }

    /**
     * Each case is the cognito adapter config with one required key withheld. The array is
     * yielded positionally: a string key here is read by PHPUnit as a *named* argument, which
     * is what previously errored every case with "Unknown named parameter $cognito".
     */
    public static function incorrectSettingsProvider(): \Iterator
    {
        yield 'Missing clientId' => [
            [
                CognitoClientFactory::CONFIG_CLIENT_SECRET => 'client_secret',
                CognitoClientFactory::CONFIG_POOL_ID => 'pool_id',
                CognitoClientFactory::CONFIG_REGION => 'region',
            ]
        ];
        yield 'Missing clientSecret' => [
            [
                CognitoClientFactory::CONFIG_CLIENT_ID => 'client_id',
                CognitoClientFactory::CONFIG_POOL_ID => 'pool_id',
                CognitoClientFactory::CONFIG_REGION => 'region',
            ]
        ];
        yield 'Missing poolId' => [
            [
                CognitoClientFactory::CONFIG_CLIENT_ID => 'client_id',
                CognitoClientFactory::CONFIG_CLIENT_SECRET => 'client_secret',
                CognitoClientFactory::CONFIG_REGION => 'region',
            ]
        ];
        yield 'Missing region' => [
            [
                CognitoClientFactory::CONFIG_CLIENT_ID => 'client_id',
                CognitoClientFactory::CONFIG_CLIENT_SECRET => 'client_secret',
                CognitoClientFactory::CONFIG_POOL_ID => 'pool_id',
            ]
        ];
        yield 'Missing http' => [
            [
                CognitoClientFactory::CONFIG_CLIENT_ID => 'client_id',
                CognitoClientFactory::CONFIG_CLIENT_SECRET => 'client_secret',
                CognitoClientFactory::CONFIG_POOL_ID => 'pool_id',
                CognitoClientFactory::CONFIG_REGION => 'region'
            ]
        ];
    }

    /**
     * @param array|null $config
     */
    private function configService(?array $config = null): void
    {
        $config = [
            CognitoClientFactory::CONFIG_NAMESPACE => [
                CognitoClientFactory::CONFIG_ADAPTERS => [
                    CognitoClientFactory::CONFIG_ADAPTER => $config
                ]
            ]
        ];

        $this->serviceManager->setService('config', $config);
    }
}
