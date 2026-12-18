<?php

declare(strict_types=1);

namespace CommonTest\Preference;

use Common\Preference\LanguageListener;
use Laminas\ServiceManager\ServiceManager;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\EventManager\EventManagerInterface;
use Laminas\Http\Request;
use Laminas\Mvc\MvcEvent;
use Common\Preference\Language;
use Common\Service\Helper\FlashMessengerHelperService;

final class LanguageListenerTest extends MockeryTestCase
{
    protected $languagePref;

    protected $flashMessenger;

    protected $translator;

    /**
     * @var LanguageListener
     */
    protected $sut;

    #[\Override]
    protected function setUp(): void
    {
        $this->languagePref = m::mock(Language::class);
        $this->flashMessenger = m::mock(FlashMessengerHelperService::class);
        $this->translator = m::mock();

        $sm = new ServiceManager();

        $sm->setService('LanguagePreference', $this->languagePref);
        $sm->setService('Helper\FlashMessenger', $this->flashMessenger);
        $sm->setService('translator', $this->translator);

        $this->sut = new LanguageListener();
        $this->sut->__invoke($sm, LanguageListener::class);
    }

    public function testAttach(): void
    {
        $eventManager = m::mock(EventManagerInterface::class);
        $eventManager->shouldReceive('attach')
            ->once()
            ->with(MvcEvent::EVENT_ROUTE, [$this->sut, 'onRoute'], 1)
            ->andReturn('foo');

        $this->sut->attach($eventManager);
    }

    public function testOnRoute(): void
    {
        $request = m::mock();

        $e = m::mock(MvcEvent::class);
        $e->expects('getRequest')->withNoArgs()
            ->andReturn($request);

        $this->sut->onRoute($e);
    }

    public function testOnRouteWithHttpRequest(): void
    {
        $request = m::mock(Request::class);
        $request->expects('getQuery')
            ->with('lang')
            ->andReturn(null);

        $e = m::mock(MvcEvent::class);
        $e->expects('getRequest')->withNoArgs()
            ->andReturn($request);

        $this->languagePref->shouldReceive('getPreference')->withNoArgs()
            ->once()
            ->andReturn('en');

        $this->translator->shouldReceive('setLocale')
            ->once()
            ->with('en_GB')
            ->andReturnNull();

        $this->sut->onRoute($e);
    }

    public function testOnRouteWithHttpRequestWithLang(): void
    {
        $request = m::mock(Request::class);
        $request->expects('getQuery')
            ->with('lang')
            ->andReturn('cy');

        $e = m::mock(MvcEvent::class);
        $e->expects('getRequest')->withNoArgs()
            ->andReturn($request);

        $this->languagePref->shouldReceive('setPreference')->with('cy')
            ->once()
            ->andReturn('cy')
            ->shouldReceive('getPreference')->withNoArgs()
            ->once()
            ->andReturn('cy');

        $this->translator->shouldReceive('setLocale')
            ->once()
            ->with('cy_GB')
            ->andReturnNull();

        $this->sut->onRoute($e);
    }

    public function testOnRouteWithHttpRequestWithLangWithException(): void
    {
        $request = m::mock(Request::class);
        $request->expects('getQuery')
            ->with('lang')
            ->andReturn('cy');

        $e = m::mock(MvcEvent::class);
        $e->expects('getRequest')->withNoArgs()
            ->andReturn($request);

        $this->languagePref->shouldReceive('setPreference')->with('cy')
            ->once()
            ->andThrow('\Exception')
            ->shouldReceive('getPreference')->withNoArgs()
            ->once()
            ->andReturn('cy');

        $this->flashMessenger->shouldReceive('addCurrentErrorMessage')
            ->once()
            ->with('Only English and Welsh languages are supported')
            ->andReturnNull();

        $this->translator->shouldReceive('setLocale')
            ->once()
            ->with('cy_GB')
            ->andReturnNull();

        $this->sut->onRoute($e);
    }
}
