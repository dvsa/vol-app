<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Repository\Factory;

use Psr\Container\ContainerInterface;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Domain\Repository\Factory\DataGovUkFactory;
use Dvsa\Olcs\Api\Domain\Repository\DataGovUk;
use Mockery as m;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Domain\Repository\Factory\DataGovUkFactory::class)]
final class DataGovUkFactoryTest extends MockeryTestCase
{
    public function testInvoke(): void
    {
        $mockConn = m::mock(\Doctrine\DBAL\Connection::class)
            ->expects('close')->withNoArgs()->andReturnNull()
            ->getMock();

        $container = m::mock(ContainerInterface::class)
            ->shouldReceive('get')
            ->once()
            ->with('doctrine.connection.export')
            ->andReturn($mockConn)
            ->getMock();

        $this->assertInstanceOf(DataGovUk::class, new DataGovUkFactory()->__invoke($container, DataGovUk::class));
    }
}
