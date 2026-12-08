<?php

declare(strict_types=1);

namespace OlcsTest\Listener\RouteParam;

use Common\Service\Cqrs\Query\CachingQueryService as QueryService;
use Dvsa\Olcs\Transfer\Query\QueryContainer;
use Dvsa\Olcs\Transfer\Query\QueryContainerInterface;
use Dvsa\Olcs\Transfer\Query\Search\Licence;
use Dvsa\Olcs\Transfer\Util\Annotation\AnnotationBuilder;
use Psr\Container\ContainerInterface;
use Laminas\EventManager\EventInterface;
use Laminas\EventManager\EventManagerInterface;
use Laminas\Http\Response;
use Laminas\Navigation\AbstractContainer;
use Laminas\Navigation\Page\AbstractPage;
use Laminas\View\Helper\Navigation;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Olcs\Event\RouteParam;
use Olcs\Listener\RouteParam\Conversation;
use Mockery as m;
use Olcs\Listener\RouteParams;

final class ConversationTest extends TestCase
{
    private Conversation $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = m::mock(Conversation::class)
                      ->makePartial()
                      ->shouldAllowMockingProtectedMethods();
    }

    public function testAttach(): void
    {
        $mockEventManager = m::mock(EventManagerInterface::class);
        $mockEventManager->expects('attach')
            ->with(
                RouteParams::EVENT_PARAM . 'licence',
                m::on(function (\Closure $listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onConversation';
                }),
                1
            )
            ->andReturnNull();

        $this->sut->attach($mockEventManager);
    }

    public function testOnConversation(): void
    {
        $mockAnnotationBuilder = m::mock(AnnotationBuilder::class);
        $mockQueryService = m::mock(QueryService::class);
        $mockAbstractPage = m::mock(AbstractPage::class);
        $mockNavigationPlugin = m::mock(AbstractContainer::class);
        $mockRouteParam = m::mock(RouteParam::class);
        $mockQuery = m::mock(QueryContainerInterface::class);
        $mockResponse = m::mock(Response::class);

        $mockNavigation = $this->createMock(Navigation::class);
        $mockNavigation->expects($this->exactly(2))
                       ->method('__invoke')
                       ->with('navigation')
                       ->willReturn($mockNavigationPlugin);

        $mockRouteParam->shouldReceive('getValue')->withNoArgs()
                       ->twice()
                       ->andReturn('7');

        $mockAnnotationBuilder
            ->shouldReceive('createQuery')
            ->twice()
            ->withArgs(
                function (Licence $licence) {
                    $this->assertInstanceOf(Licence::class, $licence);
                    $this->assertSame(7, $licence->getId());
                    return true;
                },
            )->andReturn($mockQuery);

        $mockQueryService->shouldReceive('send')
                         ->twice()
                         ->with($mockQuery)
                         ->andReturn($mockResponse);

        $mockResponse->shouldReceive('isOk')->withNoArgs()
                     ->twice()
                     ->andReturnTrue();

        $mockAbstractPage->shouldReceive('setVisible')
                         ->twice()
                         ->with(false)
                         ->andReturnNull();

        $mockPage = $this->createStub(AbstractPage::class);

        $mockSideNavigation = m::mock(\Laminas\Navigation\Navigation::class);
        $mockSideNavigation->shouldReceive('findBy')
                           ->with('id', 'licence-disable-file-uploads')
                           ->once()
                           ->andReturn($mockPage);
        $mockSideNavigation->shouldReceive('findBy')
                           ->with('id', 'application-disable-file-uploads')
                           ->once()
                           ->andReturn($mockPage);

        $sut = new Conversation();
        $sut->setNavigationPlugin($mockNavigation);
        $sut->setQueryService($mockQueryService);
        $sut->setAnnotationBuilder($mockAnnotationBuilder);
        $sut->setSideNavigationPlugin($mockSideNavigation);

        $e = m::mock(EventInterface::class);
        $e->shouldReceive('getTarget')->withNoArgs()
          ->twice()
          ->andReturn($mockRouteParam);

        $result = [
            'organisation' => [
                'isMessagingDisabled'          => false,
                'isMessagingFileUploadEnabled' => true,
            ],
        ];
        $mockResponse->shouldAllowMockingMethod('getResult')->shouldReceive('getResult')->withNoArgs()
                     ->once()
                     ->andReturn($result);
        $mockNavigationPlugin->shouldReceive('findBy')
                             ->once()
                             ->with('tag', 'conversation_list_enable_messaging', true)
                             ->andReturn([$mockAbstractPage]);
        $sut->onConversation($e);

        $result = [
            'organisation' => [
                'isMessagingDisabled' => true,
            ],
        ];
        $mockResponse->shouldAllowMockingMethod('getResult')->shouldReceive('getResult')->withNoArgs()
                     ->once()
                     ->andReturn($result);
        $mockNavigationPlugin->shouldReceive('findBy')
                             ->once()
                             ->with('tag', 'conversation_list_disable_messaging', true)
                             ->andReturn([$mockAbstractPage]);

        $sut->onConversation($e);
    }

    public function testInvoke(): void
    {
        $mockAnnotationBuilder = m::mock(AnnotationBuilder::class);
        $mockQueryService = m::mock(QueryService::class);
        $mockHelperPluginManager = m::mock(ContainerInterface::class);

        $mockNavigation = $this->createStub(Navigation::class);

        $mockSideNavigation = m::mock(\Laminas\Navigation\Navigation::class);

        $mockSl = m::mock(ContainerInterface::class);
        $mockSl->shouldReceive('get')
               ->once()
               ->with(AnnotationBuilder::class)
               ->andReturn($mockAnnotationBuilder);
        $mockSl->shouldReceive('get')
               ->once()
               ->with(QueryService::class)
               ->andReturn($mockQueryService);
        $mockSl->shouldReceive('get')
               ->once()
               ->with('ViewHelperManager')
               ->andReturn($mockHelperPluginManager);
        $mockSl->shouldReceive('get')
               ->once()
               ->with('right-sidebar')
               ->andReturn($mockSideNavigation);

        $mockHelperPluginManager->shouldReceive('get')
                                ->once()
                                ->with('Navigation')
                                ->andReturn($mockNavigation);

        $sut = new Conversation();
        $service = $sut->__invoke($mockSl, Conversation::class);

        $this->assertSame($sut, $service);
        $this->assertSame($mockAnnotationBuilder, $sut->getAnnotationBuilder());
        $this->assertSame($mockQueryService, $sut->getQueryService());
        $this->assertSame($mockNavigation, $sut->getNavigationPlugin());
    }
}
