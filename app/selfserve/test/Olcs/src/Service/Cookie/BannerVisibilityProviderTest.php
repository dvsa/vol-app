<?php

declare(strict_types=1);

namespace OlcsTest\Service\Qa;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Service\Cookie\BannerVisibilityProvider;
use Olcs\Service\Cookie\CookieReader;
use Olcs\Service\Cookie\CookieState;
use Laminas\Http\Header\Cookie;
use Laminas\Mvc\MvcEvent;
use Laminas\Router\RouteMatch;

final class BannerVisibilityProviderTest extends MockeryTestCase
{
    private $cookieReader;

    private $mvcEvent;

    private $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->cookieReader = m::mock(CookieReader::class);

        $this->mvcEvent = m::mock(MvcEvent::class);

        $this->sut = new BannerVisibilityProvider($this->cookieReader);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpFalseOnExemptRoute')]
    public function testFalseOnExemptRoute(string $routeName): void
    {
        $routeMatch = m::mock(RouteMatch::class);
        $this->mvcEvent->expects('getRouteMatch')->withNoArgs()->andReturn($routeMatch);
        $routeMatch->expects('getMatchedRouteName')
            ->withNoArgs()
            ->andReturn($routeName);

        $this->assertFalse(
            $this->sut->shouldDisplay($this->mvcEvent)
        );
    }

    /**
     * @return \Iterator<(int | string), array<string>>
     *
     * @psalm-return list{list{'cookies/settings'}}
     */
    public static function dpFalseOnExemptRoute(): \Iterator
    {
        yield ['cookies/settings'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpNonExemptRoute')]
    public function testNonExemptRoute(bool $cookieStateIsValid, bool $expected): void
    {
        $cookie = m::mock(Cookie::class);

        $routeMatch = m::mock(RouteMatch::class);
        $this->mvcEvent->expects('getRouteMatch')->withNoArgs()->andReturn($routeMatch);
        $routeMatch->expects('getMatchedRouteName')
            ->withNoArgs()
            ->andReturn('route66');

        $request = m::mock();
        $this->mvcEvent->expects('getRequest')->withNoArgs()->andReturn($request);
        $request->expects('getCookie')
            ->withNoArgs()
            ->andReturn($cookie);

        $cookieState = m::mock(CookieState::class);
        $cookieState->expects('isValid')
            ->withNoArgs()
            ->andReturn($cookieStateIsValid);

        $this->cookieReader->expects('getState')
            ->with($cookie)
            ->andReturn($cookieState);

        $this->assertSame(
            $expected,
            $this->sut->shouldDisplay($this->mvcEvent)
        );
    }

    /**
     * @return \Iterator<(int | string), array<bool>>
     *
     * @psalm-return list{list{true, false}, list{false, true}}
     */
    public static function dpNonExemptRoute(): \Iterator
    {
        yield [true, false];
        yield [false, true];
    }
}
