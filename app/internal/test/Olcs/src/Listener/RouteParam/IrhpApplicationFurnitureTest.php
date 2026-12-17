<?php

declare(strict_types=1);

namespace OlcsTest\Listener\RouteParam;

use Common\Service\Cqrs\Command\CommandSender;
use Common\Service\Cqrs\Query\QuerySender;
use Common\Service\Helper\UrlHelperService;
use Laminas\EventManager\EventManagerInterface;
use Psr\Container\ContainerInterface;
use Laminas\EventManager\Event;
use Laminas\View\HelperPluginManager;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Olcs\Event\RouteParam;
use Olcs\Listener\RouteParam\IrhpApplicationFurniture;
use Mockery as m;
use Olcs\Listener\RouteParams;
use Common\RefData;
use Laminas\View\Model\ViewModel;
use Laminas\View\Helper\Url;
use Common\Service\Cqrs\Response;
use Laminas\View\Helper\Placeholder;
use Laminas\Navigation\Page\AbstractPage;

final class IrhpApplicationFurnitureTest extends TestCase
{
    private IrhpApplicationFurniture&m\MockInterface $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = m::mock(IrhpApplicationFurniture::class)
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
    }

    public function testAttach(): void
    {
        $mockEventManager = m::mock(EventManagerInterface::class);
        $mockEventManager->expects('attach')
            ->with(
                RouteParams::EVENT_PARAM . 'irhpAppId',
                m::on(function (\Closure $listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onIrhpApplicationFurniture';
                }),
                1
            )
            ->andReturnNull();

        $this->sut->attach($mockEventManager);
    }

    private function onIrhpPermitSetup(mixed $irhpApplicationData): void
    {
        $mockQuerySender = m::mock(QuerySender::class);
        $this->sut->setQuerySender($mockQuerySender);

        $mockResult = m::mock(Response::class);

        $mockViewHelperManager = m::mock(HelperPluginManager::class);
        $this->sut->setViewHelperManager($mockViewHelperManager);

        $mockQuerySender->expects('send')->andReturn($mockResult);

        if ($irhpApplicationData === false) {
            $mockResult->shouldReceive('isOk')->with()->once()->andReturn(false);
        } else {
            $mockResult->shouldReceive('isOk')->with()->once()->andReturn(true);
            $mockResult->shouldReceive('getResult')->with()->once()->andReturn($irhpApplicationData);
        }
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpOnIrhpApplicationFurniture')]
    public function testOnIrhpApplicationFurniture(mixed $data, mixed $expected): void
    {
        $irhpApplicationId = 2;
        $irhpAppData = [
            'id' => $irhpApplicationId,
            'status' => [
                'id' => RefData::PERMIT_APP_STATUS_UNDER_CONSIDERATION
            ],
            'licence' => [
                'id' => 7,
                'licNo' => 'AB1234567',
                'organisation' => [
                    'name' => 'Foo ltd'
                ],
            ],
            'irhpPermitType' => [
                'id' => RefData::ECMT_SHORT_TERM_PERMIT_TYPE_ID,
                'name' => [
                    'description' => 'ECMT Short Term'
                ]
            ],
            'businessProcess' => ['id' => RefData::BUSINESS_PROCESS_APGG]
        ];

        $irhpApplication = array_merge($irhpAppData, $data);

        $mockUrl = m::mock(UrlHelperService::class);

        $this->onIrhpPermitSetup($irhpApplication);

        $mockPlaceholder = m::mock(Placeholder::class)
            ->shouldReceive('getContainer')->once()
            ->with('status')
            ->andReturn(
                m::mock()->shouldReceive('set')
                    ->with(['id' => RefData::PERMIT_APP_STATUS_UNDER_CONSIDERATION])->once()->andReturnNull()->getMock()
            )
            ->shouldReceive('getContainer')->once()
            ->with('horizontalNavigationId')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()->with('licence_irhp_permits-application')
                    ->andReturnNull()->getMock()
            )
            ->shouldReceive('getContainer')->once()
            ->with('irhpPermit')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()->andReturnNull()->getMock()
            )
            ->shouldReceive('getContainer')->once()
            ->with('right')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()
                    ->with(m::type(ViewModel::class))
                    ->andReturnUsing(
                        function (ViewModel $view) {
                            $this->assertSame('sections/irhp-application/partials/right', $view->getTemplate());
                        }
                    )
                    ->getMock()
            )
            ->shouldReceive('getContainer')->once()
            ->with('pageTitle')
            ->andReturn(
                m::mock()->shouldReceive('set')->with('<a class="govuk-link" href="app">AB1234567</a>/2')->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->shouldReceive('getContainer')->once()
            ->with('pageSubtitle')
            ->andReturn(
                m::mock()->shouldReceive('set')->once()
                    ->with('Foo ltd - Permit Application - ECMT Short Term')
                    ->andReturnNull()
                    ->getMock()
            )
            ->getMock();

        $mockViewHelperManager = m::mock(\Laminas\View\HelperPluginManager::class)
            ->shouldReceive('get')->once()->with('placeholder')->andReturn($mockPlaceholder)
            ->shouldReceive('get')->once()->with('Url')->andReturn(
                m::mock(Url::class)
                    ->shouldReceive('__invoke')
                    ->once()
                    ->with('licence/irhp-application', ['licence' => $irhpApplication['licence']['id']], [], false)
                    ->andReturn('app')
                    ->getMock()
            )
            ->getMock();

        $this->sut->expects('getGrantability')->with($irhpApplication)
            ->andReturn(['grantable' => $data['isGrantable']]);

        $mockNavigation = m::mock(\Laminas\Navigation\Navigation::class);

        $mockSidebarNavigation = m::mock(\Laminas\Navigation\Navigation::class);
        $mockSidebarNavigation
            ->shouldReceive('findOneBy')->once()->with('id', 'irhp-application-quick-actions-cancel')->andReturn(
                m::mock(AbstractPage::class)->shouldReceive('setVisible')->once()->with($expected['isCancelVisible'])
                    ->andReturnNull()->getMock()
            )
            ->shouldReceive('findOneBy')->once()->with('id', 'irhp-application-quick-actions-terminate')->andReturn(
                m::mock(AbstractPage::class)->shouldReceive('setVisible')->once()->with($expected['isTerminateVisible'])
                    ->andReturnNull()->getMock()
            )
            ->shouldReceive('findOneBy')->once()->with('id', 'irhp-application-quick-actions-reset-to-not-yet-submitted-from-cancelled')->andReturn(
                m::mock(AbstractPage::class)->shouldReceive('setVisible')->once()->with($data['canBeResetToNotYetSubmittedFromCancelled'])
                    ->andReturnNull()->getMock()
            )
            ->shouldReceive('findOneBy')->once()->with('id', 'irhp-application-decisions-submit')->andReturn(
                m::mock(AbstractPage::class)->shouldReceive('setVisible')->once()->with($expected['isSubmitVisible'])
                    ->andReturnNull()->getMock()
            )
            ->shouldReceive('findOneBy')->once()->with('id', 'irhp-application-decisions-grant')->andReturn(
                m::mock(AbstractPage::class)->shouldReceive('setVisible')->once()->with($data['isGrantable'])->andReturnNull()->getMock()
            )
            ->shouldReceive('findOneBy')->once()->with('id', 'irhp-application-decisions-withdraw')->andReturn(
                m::mock(AbstractPage::class)->shouldReceive('setVisible')->once()->with($expected['isWithdrawVisible'])
                    ->andReturnNull()->getMock()
            )
            ->shouldReceive('findOneBy')->once()->with('id', 'irhp-application-decisions-revive-from-withdrawn')->andReturn(
                m::mock(AbstractPage::class)->shouldReceive('setVisible')->once()->with($data['canBeRevivedFromWithdrawn'])
                    ->andReturnNull()->getMock()
            )
            ->shouldReceive('findOneBy')->once()->with('id', 'irhp-application-decisions-revive-from-unsuccessful')->andReturn(
                m::mock(AbstractPage::class)->shouldReceive('setVisible')->once()->with($data['canBeRevivedFromUnsuccessful'])
                    ->andReturnNull()->getMock()
            )
            ->shouldReceive('findOneBy')->once()->with('id', 'irhp-application-decisions-reset-to-not-yet-submitted-from-valid')->andReturn(
                m::mock(AbstractPage::class)->shouldReceive('setVisible')->once()->with($data['canBeResetToNotYetSubmittedFromValid'])
                    ->andReturnNull()->getMock()
            );

        $mockNavigation->shouldReceive('findOneBy')->once()->with('id', 'licence_irhp_applications-pregrant')->andReturn(
            m::mock(AbstractPage::class)->shouldReceive('setVisible')->once()->with(true)->andReturnNull()->getMock()
        );
        $mockNavigation->shouldReceive('findOneBy')->once()->with('id', 'irhp_permits-permits')->andReturn(
            m::mock(AbstractPage::class)->shouldReceive('setVisible')->once()->with(false)->andReturnNull()->getMock()
        );

        $this->sut->setNavigationService($mockNavigation);
        $this->sut->setSidebarNavigationService($mockSidebarNavigation);

        $this->sut->setViewHelperManager($mockViewHelperManager);

        $routeParam = new RouteParam();
        $routeParam->setValue($irhpApplicationId);

        $event = new Event(null, $routeParam);

        $this->sut->onIrhpApplicationFurniture($event);
    }

    public static function dpOnIrhpApplicationFurniture(): \Iterator
    {
        yield [
            [
                'canBeCancelled' => false,
                'canBeTerminated' => false,
                'canBeSubmitted' => false,
                'canBeWithdrawn' => false,
                'canBeDeclined' => false,
                'canBeGranted' => false,
                'canPreGrant' => true,
                'isGrantable' => false,
                'canBeRevivedFromWithdrawn' => false,
                'canBeRevivedFromUnsuccessful' => false,
                'canBeResetToNotYetSubmittedFromValid' => false,
                'canBeResetToNotYetSubmittedFromCancelled' => false,
            ],
            [
                'isCancelVisible' => false,
                'isTerminateVisible' => false,
                'isSubmitVisible' => false,
                'isWithdrawVisible' => false,
                'isGrantVisible' => false,
            ]
        ];
        yield [
            [
                'canBeCancelled' => false,
                'canBeTerminated' => false,
                'canBeSubmitted' => false,
                'canBeWithdrawn' => true,
                'canBeDeclined' => false,
                'canBeGranted' => false,
                'canPreGrant' => true,
                'isGrantable' => false,
                'canBeRevivedFromWithdrawn' => false,
                'canBeRevivedFromUnsuccessful' => false,
                'canBeResetToNotYetSubmittedFromValid' => true,
                'canBeResetToNotYetSubmittedFromCancelled' => true,
            ],
            [
                'isCancelVisible' => false,
                'isTerminateVisible' => false,
                'isSubmitVisible' => false,
                'isWithdrawVisible' => true,
                'isGrantVisible' => false,
            ]
        ];
        yield [
            [
                'canBeCancelled' => false,
                'canBeTerminated' => false,
                'canBeSubmitted' => false,
                'canBeWithdrawn' => false,
                'canBeDeclined' => true,
                'canBeGranted' => false,
                'canPreGrant' => true,
                'isGrantable' => false,
                'canBeRevivedFromWithdrawn' => false,
                'canBeRevivedFromUnsuccessful' => false,
                'canBeResetToNotYetSubmittedFromValid' => false,
                'canBeResetToNotYetSubmittedFromCancelled' => false,
            ],
            [
                'isCancelVisible' => false,
                'isTerminateVisible' => false,
                'isSubmitVisible' => false,
                'isWithdrawVisible' => true,
                'isGrantVisible' => false,
            ]
        ];
        yield [
            [
                'canBeCancelled' => true,
                'canBeTerminated' => true,
                'canBeSubmitted' => true,
                'canBeWithdrawn' => true,
                'canBeDeclined' => true,
                'canBeGranted' => true,
                'canPreGrant' => true,
                'isGrantable' => true,
                'canBeRevivedFromWithdrawn' => true,
                'canBeRevivedFromUnsuccessful' => false,
                'canBeResetToNotYetSubmittedFromValid' => false,
                'canBeResetToNotYetSubmittedFromCancelled' => false,
            ],
            [
                'isCancelVisible' => true,
                'isTerminateVisible' => true,
                'isSubmitVisible' => true,
                'isWithdrawVisible' => true,
                'isGrantVisible' => true,
            ]
        ];
    }

    public function testInvoke(): void
    {
        $mockViewHelperManager = m::mock(HelperPluginManager::class);
        $mockNavigation = m::mock(\Laminas\Navigation\Navigation::class);
        $mockQuerySender = m::mock(QuerySender::class);
        $mockCommandSender = m::mock(CommandSender::class);
        $mockSidebar = m::mock(\Laminas\Navigation\Navigation::class);
        $mockApplication = m::mock(\Laminas\Mvc\Application::class);

        $mockSl = m::mock(ContainerInterface::class);
        $mockSl->expects('get')->with('ViewHelperManager')->andReturn($mockViewHelperManager);
        $mockSl->expects('get')->with('QuerySender')->andReturn($mockQuerySender);
        $mockSl->expects('get')->with('CommandSender')->andReturn($mockCommandSender);
        $mockSl->expects('get')->with('navigation')->andReturn($mockNavigation);
        $mockSl->expects('get')->with('right-sidebar')->andReturn($mockSidebar);
        $mockSl->expects('get')->with('Application')->andReturn($mockApplication);

        $sut = new IrhpApplicationFurniture();
        $service = $sut->__invoke($mockSl, IrhpApplicationFurniture::class);

        $this->assertSame($sut, $service);
        $this->assertSame($mockViewHelperManager, $sut->getViewHelperManager());
        $this->assertSame($mockQuerySender, $sut->getQuerySender());
        $this->assertSame($mockCommandSender, $sut->getCommandSender());
        $this->assertSame($mockNavigation, $sut->getNavigationService());
    }
}
