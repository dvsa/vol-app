<?php

declare(strict_types=1);

namespace OlcsTest\View\Helper\SessionTimeoutWarning;

use Psr\Container\ContainerInterface;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery as m;
use Olcs\View\Helper\SessionTimeoutWarning\SessionTimeoutWarning;
use Olcs\View\Helper\SessionTimeoutWarning\SessionTimeoutWarningFactory;
use Olcs\View\Helper\SessionTimeoutWarning\SessionTimeoutWarningFactoryConfigInputFilter;

final class SessionTimeoutWarningFactoryTest extends MockeryTestCase
{
    /**
     * @throws \Exception
     */
    #[\PHPUnit\Framework\Attributes\Test]
    public function testInvoke(): void
    {
        $container = m::mock(ContainerInterface::class);
        $container->expects('get')->with('Config')->andReturn([]);

        $mockInputFilter = m::mock(SessionTimeoutWarningFactoryConfigInputFilter::class);
        $mockInputFilter->expects('setData')->with([])->andReturnSelf();
        $mockInputFilter->expects('isValid')->withNoArgs()->andReturn(true);

        $mockInputFilter
            ->expects('getValue')
            ->with(SessionTimeoutWarningFactoryConfigInputFilter::CONFIG_ENABLED)
            ->andReturn(true);
        $mockInputFilter
            ->expects('getValue')
            ->with(SessionTimeoutWarningFactoryConfigInputFilter::CONFIG_SECONDS_BEFORE_EXPIRY_WARNING)
            ->andReturn(1);
        $mockInputFilter
            ->expects('getValue')
            ->with(SessionTimeoutWarningFactoryConfigInputFilter::CONFIG_TIMEOUT_REDIRECT_URL)
            ->andReturn("");

        $sut = new SessionTimeoutWarningFactory($mockInputFilter);
        $service = $sut->__invoke($container, SessionTimeoutWarning::class);

        $this->assertInstanceOf(SessionTimeoutWarning::class, $service);
    }

    #[\PHPUnit\Framework\Attributes\Depends('testInvoke')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function testInvokeWithInvalidConfigurationThrowsException(): void
    {
        $container = m::mock(ContainerInterface::class);
        $container->expects('get')->with('Config')->andReturn([]);

        $mockInputFilter = m::mock(SessionTimeoutWarningFactoryConfigInputFilter::class);
        $mockInputFilter->expects('setData')->with([])->andReturnSelf();
        $mockInputFilter->expects('isValid')->withNoArgs()->andReturnFalse();
        $mockInputFilter->expects('getMessages')->withNoArgs()->andReturn([]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Unable to instantiate SessionTimeoutWarning due to invalid configuration:");

        $sut = new SessionTimeoutWarningFactory($mockInputFilter);
        $sut->__invoke($container, SessionTimeoutWarning::class);
    }
}
