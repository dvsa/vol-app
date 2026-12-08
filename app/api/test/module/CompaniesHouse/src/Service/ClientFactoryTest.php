<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\CompaniesHouse\Service;

use Dvsa\Olcs\CompaniesHouse\Service\Client;
use Dvsa\Olcs\CompaniesHouse\Service\ClientFactory;
use Dvsa\Olcs\CompaniesHouse\Service\InteractiveClient;
use Psr\Container\ContainerInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

final class ClientFactoryTest extends MockeryTestCase
{
    private ClientFactory $sut;
    private ContainerInterface&m\MockInterface $sl;

    #[\Override]
    public function setUp(): void
    {
        $this->sl = m::mock(ContainerInterface::class);
        $this->sut = new ClientFactory();
    }

    public function testOptionsMissing(): void
    {
        //  expect
        $this->expectException(\RuntimeException::class);

        //  call
        $this->sl->shouldReceive('get')->with('Configuration')->once()->andReturn([]);

        $this->sut->__invoke($this->sl, Client::class, null);
    }

    public function testOptionsBaseUriMissing(): void
    {
        //  expect
        $this->expectException(\RuntimeException::class);

        //  call
        $this->sl->shouldReceive('get')->with('Configuration')->once()->andReturn(
            [
                'companies_house' => [
                    'http' => [],
                    'client' => [],
                    'auth' => []
                ]
            ]
        );

        $this->sut->__invoke($this->sl, Client::class, null);
    }

    public function testOptions(): void
    {
        $this->sl->shouldReceive('get')->with('Configuration')->once()->andReturn(
            [
                'companies_house' => [
                    'http' => [
                        'foo' => 'bar',
                    ],
                    'client' => [
                        'baseuri' => 'http://companies-house-api/',
                    ],
                    'auth' => [
                        'username' => 'user',
                        'password' => 'secret',
                    ]
                ]
            ]
        );

        $service = $this->sut->__invoke($this->sl, Client::class);
        $this->assertInstanceOf(Client::class, $service);
    }

    public function testInteractiveClientUsesItsOwnKey(): void
    {
        $this->sl->shouldReceive('get')->with('Configuration')->once()->andReturn(
            $this->config(
                [
                    'auth' => ['username' => 'interactive-key'],
                    'rate_limit' => 0,
                    'timeout' => 5,
                ]
            )
        );

        $service = $this->sut->__invoke($this->sl, InteractiveClient::class);

        $this->assertInstanceOf(InteractiveClient::class, $service);
        $this->assertSame(0, $this->property($service, 'rateLimit'));

        $httpClient = $this->property($service, 'httpClient');
        $this->assertSame('interactive-key', $this->property($httpClient, 'auth')['user']);

        $config = $this->property($httpClient, 'config');
        $this->assertSame('interactive-key:', $config['curloptions'][CURLOPT_USERPWD]);
        $this->assertSame(5, $config['timeout']);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpNoInteractiveKey')]
    public function testInteractiveClientFallsBackToMainKey(array $interactive): void
    {
        $this->sl->shouldReceive('get')->with('Configuration')->once()->andReturn($this->config($interactive));

        $service = $this->sut->__invoke($this->sl, InteractiveClient::class);

        $httpClient = $this->property($service, 'httpClient');
        $this->assertSame('main-key', $this->property($httpClient, 'auth')['user']);
        $this->assertSame('main-key:', $this->property($httpClient, 'config')['curloptions'][CURLOPT_USERPWD]);
    }

    public static function dpNoInteractiveKey(): array
    {
        return [
            'empty' => [['auth' => ['username' => '']]],
            'blank parameter' => [['auth' => ['username' => ' ']]],
            'null parameter' => [['auth' => ['username' => 'null']]],
            'not configured' => [[]],
        ];
    }

    public function testStandardClientIgnoresInteractiveOptions(): void
    {
        $this->sl->shouldReceive('get')->with('Configuration')->once()->andReturn(
            $this->config(['auth' => ['username' => 'interactive-key'], 'rate_limit' => 0])
        );

        $service = $this->sut->__invoke($this->sl, Client::class);

        $this->assertNotInstanceOf(InteractiveClient::class, $service);
        $this->assertSame(Client::WAIT_SEC_BETWEEN_REQUESTS, $this->property($service, 'rateLimit'));
        $this->assertSame('main-key', $this->property($this->property($service, 'httpClient'), 'auth')['user']);
    }

    private function config(array $interactive): array
    {
        return [
            'companies_house' => [
                'http' => [
                    'curloptions' => [CURLOPT_USERPWD => 'main-key:'],
                ],
                'client' => [
                    'baseuri' => 'http://companies-house-api/',
                ],
                'auth' => [
                    'username' => 'main-key',
                    'password' => '',
                ],
                'interactive' => $interactive,
            ],
        ];
    }

    private function property(object $object, string $name): mixed
    {
        $class = new \ReflectionClass($object);
        while (!$class->hasProperty($name)) {
            $class = $class->getParentClass();
        }

        return $class->getProperty($name)->getValue($object);
    }
}
