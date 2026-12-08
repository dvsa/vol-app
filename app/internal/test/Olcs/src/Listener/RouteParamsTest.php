<?php

declare(strict_types=1);

namespace OlcsTest\Listener;

use Laminas\EventManager\EventManagerInterface;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Mockery as m;
use Olcs\Event\RouteParam;
use Olcs\Listener\RouteParams;
use Laminas\Mvc\MvcEvent;
use Laminas\Router\RouteMatch;

final class RouteParamsTest extends TestCase
{
    private RouteParams $sut;

    public function testAttach(): void
    {
        $this->sut = new RouteParams();

        $mockEventManager = m::mock(EventManagerInterface::class);
        $mockEventManager->expects('attach')
            ->with(
                MvcEvent::EVENT_DISPATCH,
                m::on(function (\Closure $listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onDispatch';
                }),
                20
            )
            ->andReturnNull();

        $this->sut->attach($mockEventManager);
    }

    public function testOnDispatch(): void
    {
        $params = ['test' => 'value'];

        $mockEvent = m::mock(MvcEvent::class);
        $routeMatch = m::mock(RouteMatch::class);
        $mockEvent->expects('getRouteMatch')->withNoArgs()->andReturn($routeMatch);
        $routeMatch->expects('getParams')->withNoArgs()->andReturn($params);

        $sut = new RouteParams();

        $matcher = function (RouteParam $item) use ($params, $sut) {
            if (!($item instanceof RouteParam)) {
                return false;
            }
            if ($item->getValue() != 'value' || $item->getContext() != $params || $item->getTarget() != $sut) {
                return false;
            }

            return true;
        };

        $mockEventManager = m::mock(EventManagerInterface::class);
        $mockEventManager->shouldReceive('setIdentifiers')->once()->andReturnNull();
        $mockEventManager->shouldReceive('trigger')->with(RouteParams::EVENT_PARAM . 'test', m::on($matcher))->once()
            ->andReturnNull();

        $sut->setEventManager($mockEventManager);

        $sut->onDispatch($mockEvent);
    }

    public function testEventMatchedOnlyOnce(): void
    {
        $sut = new RouteParams();

        $event = 'event';
        $value = 'value';

        $sut->addTriggeredEvent($event);

        $sut->setParams([$event => $value]);

        $this->assertSame(false, $sut->trigger($event, $value));
    }
}
