<?php

declare(strict_types=1);

namespace OlcsTest\Listener\RouteParam;

use Laminas\View\Helper\Placeholder;
use Laminas\View\Helper\Placeholder\Container;
use Laminas\View\HelperPluginManager;
use LmcRbacMvc\Service\AuthorizationService;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Container\ContainerInterface;
use Laminas\EventManager\Event;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Controller\TransportManager\Details\TransportManagerDetailsResponsibilityController;
use Olcs\Event\RouteParam;
use Olcs\Listener\RouteParams;
use Olcs\Listener\RouteParam\TransportManager;
use Mockery as m;
use Laminas\EventManager\EventManagerInterface;
use Laminas\Navigation\Navigation;
use Laminas\Navigation\Page\Uri as PageUri;
use Laminas\Navigation\Page\Mvc as PageMvc;
use Dvsa\Olcs\Transfer\Query\Tm\TransportManager as TmQry;
use Common\RefData;
use Dvsa\Olcs\Transfer\Util\Annotation\AnnotationBuilder;
use Common\Service\Cqrs\Response;
use Laminas\View\Helper\Placeholder\Container\AbstractContainer;

final class TransportManagerTest extends MockeryTestCase
{
    private TransportManager $sut;

    public function testAttach(): void
    {
        $this->sut = new TransportManager();

        /** @var EventManagerInterface $eventManager */
        $eventManager = m::mock(EventManagerInterface::class);
        $eventManager->expects('attach')
            ->with(
                RouteParams::EVENT_PARAM . 'transportManager',
                m::on(function (\Closure $listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onTransportManager';
                }),
                1
            )
            ->andReturnNull();

        $this->sut->attach($eventManager);
    }

    #[DataProvider('dpInternalEditProvider')]
    public function testOnTransportManager(bool $isInternalEdit): void
    {
        $tmId = 1;

        $context = [
            'controller' => TransportManagerDetailsResponsibilityController::class,
            'action' => 'edit-tm-application'
        ];

        $tm = ['id' => $tmId];
        $tm['homeCd']['person']['forename'] = 'A';
        $tm['homeCd']['person']['familyName'] = 'B';
        $tm['removedDate'] = 'notnull';
        $tm['hasBeenMerged'] = false;
        $tm['tmStatus']['id'] = RefData::TRANSPORT_MANAGER_STATUS_CURRENT;
        $tm['latestNote'] = [
            'comment' => 'latest note'
        ];

        $url = '#';

        $pageTitle = '<a class="govuk-link" href="' . $url . '">' . $tm['homeCd']['person']['forename'] . ' ';
        $pageTitle .= $tm['homeCd']['person']['familyName'] . '</a>';

        $mockUrl = m::mock(\stdClass::class);

        $sut = new TransportManager();

        $routeParam = new RouteParam();
        $routeParam->setValue($tmId);
        $routeParam->setContext($context);
        $event = new Event(null, $routeParam);

        $mockCheckRepute = m::mock(PageUri::class);
        $mockCheckRepute->shouldReceive('setVisible')->with(true)->andReturnSelf();

        $mockDetailsReview = m::mock(PageMvc::class);
        $mockDetailsReview->expects('setVisible')->with(true)->andReturnNull();

        $sidebarNav = m::mock(Navigation::class);
        $sidebarNav->shouldAllowMockingMethod('findById')->expects('findById')
            ->with('transport_manager_details_review')
            ->andReturn($mockDetailsReview);
        $sidebarNav->shouldAllowMockingMethod('findById')->expects('findById')
            ->times($isInternalEdit ? 1 : 0)
            ->with('transport-manager-quick-actions-check-repute')
            ->andReturn($mockCheckRepute);
        $sidebarNav->shouldAllowMockingMethod('findById')->expects('findById')
            ->with('transport-manager-quick-actions-remove')
            ->andReturn(
                m::mock(PageMvc::class)
                    ->expects('setVisible')
                    ->with(false)
                    ->andReturnNull()
                    ->getMock()
            );
        $sidebarNav->shouldAllowMockingMethod('findById')->expects('findById')
            ->with('transport-manager-quick-actions-merge')
            ->andReturn(
                m::mock(PageMvc::class)
                    ->expects('setVisible')
                    ->with(false)
                    ->andReturnNull()
                    ->getMock()
            );
        $sidebarNav->shouldAllowMockingMethod('findById')->expects('findById')
            ->with('transport-manager-quick-actions-unmerge')
            ->andReturn(
                m::mock(PageMvc::class)
                    ->expects('setVisible')
                    ->with(false)
                    ->andReturnNull()
                    ->getMock()
            );
        $sidebarNav->shouldAllowMockingMethod('findById')->expects('findById')
            ->with('transport-manager-quick-actions-undo-disqualification')
            ->andReturn(
                m::mock(PageMvc::class)
                    ->expects('setVisible')
                    ->with(false)
                    ->andReturnNull()
                    ->getMock()
            );

        $this->setupGetTransportManager($sut, $isInternalEdit, $tm);

        $mockContainer = m::mock(Container::class);
        $mockContainer->expects('set')->with($tm)->andReturnNull();

        $mockPlaceholder = m::mock(Placeholder::class);
        $mockPlaceholder->expects('getContainer')->with('transportManager')->andReturn($mockContainer);
        $mockPlaceholder->shouldReceive('getContainer')->once()->with('note')->andReturn(
            m::mock(AbstractContainer::class)->shouldReceive('set')->once()->with($tm['latestNote']['comment'])->andReturnNull()->getMock()
        );

        $mockViewHelperManager = m::mock(HelperPluginManager::class);
        $mockViewHelperManager->expects('get')->with('placeholder')->andReturn($mockPlaceholder);

        $sut->setViewHelperManager($mockViewHelperManager);
        $sut->setSidebarNavigation($sidebarNav);
        $sut->onTransportManager($event);
    }

    #[DataProvider('dpInternalEditProvider')]
    public function testOnTransportManagerNotMerged(bool $isInternalEdit): void
    {
        $tmId = 1;
        $context = [
            'controller' => 'foo',
            'action' => 'bar'
        ];

        $tm = ['id' => $tmId];
        $tm['homeCd']['person']['forename'] = 'A';
        $tm['homeCd']['person']['familyName'] = 'B';
        $tm['removedDate'] = null;
        $tm['hasBeenMerged'] = false;
        $tm['tmStatus']['id'] = RefData::TRANSPORT_MANAGER_STATUS_CURRENT;
        $tm['latestNote'] = [
            'comment' => 'latest note'
        ];

        $url = '#';
        $pageTitle = '<a class="govuk-link" href="' . $url . '">' . $tm['homeCd']['person']['forename'] . ' ';
        $pageTitle .= $tm['homeCd']['person']['familyName'] . '</a>';

        $mockCheckRepute = m::mock(PageUri::class);
        $mockCheckRepute->shouldReceive('setVisible')->with(true)->andReturnSelf();

        $sut = new TransportManager();

        $mockUrl = m::mock(\stdClass::class);

        $sidebarNav = m::mock(Navigation::class);

        $this->setupGetTransportManager($sut, $isInternalEdit, $tm);

        $mockContainer = m::mock(Container::class);
        $mockContainer->expects('set')->with($tm)->andReturnNull();

        $mockPlaceholder = m::mock(Placeholder::class);
        $mockPlaceholder->expects('getContainer')->with('transportManager')->andReturn($mockContainer);
        $mockPlaceholder->shouldReceive('getContainer')->once()->with('note')->andReturn(
            m::mock(AbstractContainer::class)->shouldReceive('set')->once()->with($tm['latestNote']['comment'])->andReturnNull()->getMock()
        );

        $mockViewHelperManager = m::mock(HelperPluginManager::class);
        $mockViewHelperManager->expects('get')->with('placeholder')->andReturn($mockPlaceholder);

        $sut->setViewHelperManager($mockViewHelperManager);
        $sut->setSidebarNavigation($sidebarNav);

        $sidebarNav->shouldAllowMockingMethod('findById')->expects('findById')
            ->times($isInternalEdit ? 1 : 0)
            ->with('transport-manager-quick-actions-check-repute')
            ->andReturn($mockCheckRepute);

        $sidebarNav->shouldAllowMockingMethod('findById')->expects('findById')
            ->with('transport-manager-quick-actions-unmerge')
            ->andReturn(
                m::mock(PageMvc::class)
                    ->expects('setVisible')
                    ->with(false)
                    ->andReturnNull()
                    ->getMock()
            );
        $sidebarNav->shouldAllowMockingMethod('findById')->expects('findById')
            ->with('transport-manager-quick-actions-undo-disqualification')
            ->andReturn(
                m::mock(PageMvc::class)
                    ->expects('setVisible')
                    ->with(false)
                    ->andReturnNull()
                    ->getMock()
            );

        $routeParam = new RouteParam();
        $routeParam->setValue($tmId);
        $routeParam->setContext($context);
        $event = new Event(null, $routeParam);

        $sut->onTransportManager($event);
    }


    #[DataProvider('dpInternalEditProvider')]
    public function testOnTransportManagerMerged(bool $isInternalEdit): void
    {
        $tmId = 1;
        $context = [
            'controller' => 'foo',
            'action' => 'bar'
        ];

        $tm = ['id' => $tmId];
        $tm['homeCd']['person']['forename'] = 'A';
        $tm['homeCd']['person']['familyName'] = 'B';
        $tm['removedDate'] = null;
        $tm['hasBeenMerged'] = true;
        $tm['tmStatus']['id'] = RefData::TRANSPORT_MANAGER_STATUS_DISQUALIFIED;
        $tm['latestNote'] = [
            'comment' => 'latest note'
        ];

        $url = '#';
        $pageTitle = '<a class="govuk-link" href="' . $url . '">' . $tm['homeCd']['person']['forename'] . ' ';
        $pageTitle .= $tm['homeCd']['person']['familyName'] . '</a>';

        $mockCheckRepute = m::mock(PageUri::class);
        $mockCheckRepute->shouldReceive('setVisible')->with(true)->andReturnSelf();

        $sut = new TransportManager();

        $mockUrl = m::mock(\stdClass::class);

        $sidebarNav = m::mock(Navigation::class);
        $sidebarNav->shouldAllowMockingMethod('findById')->expects('findById')
            ->with('transport-manager-quick-actions-merge')
            ->andReturn(
                m::mock(PageMvc::class)
                    ->expects('setVisible')
                    ->with(false)
                    ->andReturnNull()
                    ->getMock()
            );

        $sidebarNav->shouldAllowMockingMethod('findById')->expects('findById')
            ->times($isInternalEdit ? 1 : 0)
            ->with('transport-manager-quick-actions-check-repute')
            ->andReturn($mockCheckRepute);

        $this->setupGetTransportManager($sut, $isInternalEdit, $tm);

        $mockContainer = m::mock(Container::class);
        $mockContainer->expects('set')->with($tm)->andReturnNull();

        $mockPlaceholder = m::mock(Placeholder::class);
        $mockPlaceholder->expects('getContainer')->with('transportManager')->andReturn($mockContainer);
        $mockPlaceholder->shouldReceive('getContainer')->once()->with('note')->andReturn(
            m::mock(AbstractContainer::class)->shouldReceive('set')->once()->with($tm['latestNote']['comment'])->andReturnNull()->getMock()
        );

        $mockViewHelperManager = m::mock(HelperPluginManager::class);
        $mockViewHelperManager->expects('get')->with('placeholder')->andReturn($mockPlaceholder);

        $sut->setViewHelperManager($mockViewHelperManager);
        $sut->setSidebarNavigation($sidebarNav);

        $routeParam = new RouteParam();
        $routeParam->setValue($tmId);
        $routeParam->setContext($context);
        $event = new Event(null, $routeParam);

        $sut->onTransportManager($event);
    }

    private function setupGetTransportManager(TransportManager $sut, bool $isInternalEdit, array $tmData): void
    {
        $mockAnnotationBuilder = m::mock(AnnotationBuilder::class);
        $mockQueryService = m::mock();
        $mockTmResponse = m::mock(Response::class);
        $mockAuthService = m::mock(AuthorizationService::class);

        $mockAuthService
            ->expects('isGranted')
            ->with(RefData::PERMISSION_INTERNAL_EDIT)
            ->andReturn($isInternalEdit)
            ->getMock();

        $mockAnnotationBuilder->shouldReceive('createQuery')->with(m::type(TmQry::class))->once()->andReturnUsing(
            function (TmQry $dto) {
                $this->assertInstanceOf(TmQry::class, $dto);
                $this->assertSame(1, $dto->getId());
                return 'TM QUERY';
            }
        );

        $mockQueryService->shouldReceive('send')->with('TM QUERY')->once()->andReturn($mockTmResponse);

        $mockTmResponse->shouldReceive('isOk')->with()->once()->andReturn(true);
        $mockTmResponse->shouldReceive('getResult')->with()->once()->andReturn($tmData);

        $sut->setAnnotationBuilder($mockAnnotationBuilder);
        $sut->setQueryService($mockQueryService);
        $sut->setAuthService($mockAuthService);
    }

    public static function dpInternalEditProvider(): \Iterator
    {
        yield [true];
        yield [false];
    }

    public function testInvoke(): void
    {
        $mockAnnotationBuilder = m::mock();
        $mockQueryService = m::mock();
        $mockAuthService = m::mock();

        $sidebarNav = m::mock(Navigation::class);
        $mockViewHelperManager = m::mock(HelperPluginManager::class);

        $mockSl = m::mock(ContainerInterface::class);
        $mockSl->expects('get')->with('ViewHelperManager')->andReturn($mockViewHelperManager);
        $mockSl->expects('get')->with('right-sidebar')->andReturn($sidebarNav);
        $mockSl->expects('get')->with('TransferAnnotationBuilder')->andReturn($mockAnnotationBuilder);
        $mockSl->expects('get')->with('QueryService')->andReturn($mockQueryService);
        $mockSl->expects('get')->with(AuthorizationService::class)->andReturn($mockAuthService);

        $sut = new TransportManager();
        $service = $sut->__invoke($mockSl, TransportManager::class);

        $this->assertSame($sut, $service);
        $this->assertSame($mockViewHelperManager, $sut->getViewHelperManager());
        $this->assertSame($sidebarNav, $sut->getSidebarNavigation());
        $this->assertSame($mockAnnotationBuilder, $sut->getAnnotationBuilder());
        $this->assertSame($mockQueryService, $sut->getQueryService());
        $this->assertSame($mockAuthService, $sut->getAuthService());
    }
}
