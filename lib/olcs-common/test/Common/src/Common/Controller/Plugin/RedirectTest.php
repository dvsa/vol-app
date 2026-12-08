<?php

/**
 * Redirect Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

declare(strict_types=1);

namespace CommonTest\Controller\Plugin;

use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery as m;
use Laminas\Http\Request;
use Laminas\Http\Headers;

/**
 * Redirect Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class RedirectTest extends MockeryTestCase
{
    protected $sut;

    /**
     * @NOTE I am creating a mock of the SUT here, as this class wraps Laminas Redirect plugin, and I want to mock it's
     *  default toRoute method
     */
    #[\Override]
    protected function setUp(): void
    {
        $this->sut = m::mock(\Common\Controller\Plugin\Redirect::class)->makePartial();

        $mockResponse = m::mock();
    }

    #[\PHPUnit\Framework\Attributes\Group('controller_plugin')]
    public function testToRouteAjaxWithoutAjax(): void
    {
        $route = 'foo';
        $params = ['foo' => 'bar'];
        $options = ['option_1' => 'val 1'];

        $mockController = m::mock();
        $request = m::mock(Request::class);
        $mockController->expects('getRequest')->withNoArgs()->andReturn($request);
        $request->expects('isXmlHttpRequest')->withNoArgs()
            ->andReturn(false);

        $this->sut->expects('getController')->withNoArgs()
            ->andReturn($mockController)
            ->shouldReceive('toRoute')
            ->with($route, $params, $options, false)->once()
            ->andReturn('REDIRECT');

        $this->assertSame('REDIRECT', $this->sut->toRouteAjax($route, $params, $options));
    }

    #[\PHPUnit\Framework\Attributes\Group('controller_plugin')]
    public function testToRouteAjaxWithAjax(): void
    {
        $route = 'foo';
        $params = ['foo' => 'bar'];
        $options = ['fragment' => 'frag'];

        $mockResponse = m::mock(\Laminas\Http\Response::class);
        $headers = m::mock(Headers::class);
        $mockResponse->expects('getHeaders')->withNoArgs()->andReturn($headers);
        $headers->expects('addHeaders')
            ->with(['Content-Type' => 'application/json'])
            ->andReturnNull();

        $mockResponse->expects('setContent')
            ->with('{"status":302,"location":"URI"}')
            ->andReturnNull();

        $mockController = m::mock(\Laminas\Mvc\Controller\AbstractActionController::class);
        $request = m::mock(Request::class);
        $mockController->expects('getRequest')->withNoArgs()->andReturn($request);
        $request->expects('isXmlHttpRequest')->withNoArgs()
            ->andReturn(true);

        $url = m::mock();
        $mockController->shouldAllowMockingMethod('url')->expects('url')->withNoArgs()->andReturn($url);
        $url->expects('fromRoute')
            ->with($route, $params, m::type('array'), false)
            ->andReturnUsing(
                function (string $route, array $params, array $options) {
                    $this->assertNotEmpty($options['query']['reload']);
                    return 'URI';
                }
            );

        $mockEvent = m::mock(\Laminas\Mvc\MvcEvent::class);
        $mockEvent->expects('getResponse')->withNoArgs()
            ->andReturn($mockResponse);

        $mockController->expects('getEvent')->withNoArgs()
            ->andReturn($mockEvent);

        $this->sut->shouldReceive('getController')->withNoArgs()->twice()
            ->andReturn($mockController);

        $this->assertSame($mockResponse, $this->sut->toRouteAjax($route, $params, $options));
    }

    #[\PHPUnit\Framework\Attributes\Group('controller_plugin')]
    public function testRefreshAjax(): void
    {
        $this->sut->expects('toRouteAjax')
            ->with(null, [], [], true)
            ->andReturn('REDIRECT');

        $this->assertSame('REDIRECT', $this->sut->refreshAjax());
    }
}
