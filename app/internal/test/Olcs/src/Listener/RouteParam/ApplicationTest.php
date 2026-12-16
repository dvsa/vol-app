<?php

declare(strict_types=1);

namespace OlcsTest\Listener\RouteParam;

use Common\Exception\ResourceNotFoundException;
use Common\RefData;
use Laminas\EventManager\EventManagerInterface;
use Laminas\Navigation\Navigation;
use Laminas\View\HelperPluginManager;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Container\ContainerInterface;
use Laminas\EventManager\Event;
use Olcs\Service\Marker\MarkerService;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery as m;
use Olcs\Event\RouteParam;
use Olcs\Listener\RouteParams;
use Olcs\Listener\RouteParam\Application;
use Laminas\Navigation\Page\AbstractPage;
use Dvsa\Olcs\Transfer\Util\Annotation\AnnotationBuilder;
use Common\Service\Cqrs\Response;

final class ApplicationTest extends MockeryTestCase
{
    private Application $sut;

    public function setUp(): void
    {
        $this->sut = new Application();

        parent::setUp();
    }

    private function setupMockApplication(mixed $id, mixed $applicationData): void
    {
        $mockAnnotationBuilder = m::mock(AnnotationBuilder::class);
        $mockQueryService  = m::mock();

        $mockAnnotationBuilder->shouldReceive('createQuery')->once()->andReturnUsing(
            function (\Dvsa\Olcs\Transfer\Query\Application\Application $dto) use ($id) {
                $this->assertSame($id, $dto->getId());
                return 'QUERY';
            }
        );

        $mockResult = m::mock(Response::class);
        $mockResult->shouldReceive('isOk')->with()->once()->andReturn(true);
        $mockResult->shouldReceive('getResult')->with()->once()->andReturn($applicationData);

        $mockQueryService->shouldReceive('send')->with('QUERY')->once()->andReturn($mockResult);

        $mockMarkerService = m::mock(MarkerService::class);

        $mockApplicationService = m::mock()->expects('setId')->with($id)->andReturnNull()->getMock();
        $this->sut->setApplicationService($mockApplicationService);

        $this->sut->setAnnotationBuilder($mockAnnotationBuilder);
        $this->sut->setQueryService($mockQueryService);
        $this->sut->setMarkerService($mockMarkerService);
    }

    public function testAttach(): void
    {
        $this->sut = new Application();

        $mockEventManager = m::mock(EventManagerInterface::class);
        $mockEventManager->expects('attach')
            ->with(
                RouteParams::EVENT_PARAM . 'application',
                m::on(function (\Closure $listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onApplication';
                }),
                1
            )
            ->andReturnNull();

        $this->sut->attach($mockEventManager);
    }

    /**
     * @param string $status
     * @param string $category
     * @param string $type
     * @param bool $canHaveCases
     * @param int $expectedCallsNo
     */
    #[DataProvider('onApplicationProvider')]
    public function testOnApplication(mixed $status, mixed $category, mixed $type, mixed $canHaveCases, mixed $expectedCallsNo): void
    {
        $applicationId = 69;
        $application = [
            'id' => $applicationId,
            'status' => [
                'id' => $status
            ],
            's4s' => [
                [
                    'outcome' => null
                ],
                [
                    'outcome' => ['id' => RefData::S4_STATUS_APPROVED]
                ]
            ],
            'canCreateCase' => $canHaveCases,
            'goodsOrPsv' => ['id' => $category],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_HGV
            ],
            'isVariation' => $type,
            'licence' => [
                'organisation' => 'ORGANISATION',
                'id' => 101,
            ],
            'licenceType' => ['id' => 'foo'],
            'existingPublication' => false,
            'latestNote' => ['comment' => 'latest note'],
            'canHaveInspectionRequest' => false,
        ];

        $quickViewActionsVisible = ($status !== RefData::APPLICATION_STATUS_VALID);

        $routeParam = new RouteParam();
        $routeParam->setValue($applicationId);
        $routeParam->setTarget(
            m::mock()
                ->shouldReceive('trigger')->once()->with('licence', 101)->andReturnNull()
                ->getMock()
        );

        $event = new Event(null, $routeParam);

        $mockApplicationCaseNavigationService = m::mock(AbstractPage::class);
        $mockApplicationCaseNavigationService->shouldReceive('setVisible')->times($expectedCallsNo)->with(false)
            ->andReturnNull();

        $mockNavigationService = m::mock(Navigation::class);
        $mockNavigationService
            ->shouldAllowMockingMethod('findOneById')->shouldReceive('findOneById')
            ->with('application_case')
            ->andReturn($mockApplicationCaseNavigationService)
            ->getMock()->shouldAllowMockingMethod('findOneById')->shouldReceive('findOneById')
            ->with('application_processing_inspection_request')
            ->andReturn(
                m::mock(AbstractPage::class)
                    ->shouldReceive('setVisible')
                    ->with(false)
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once();

        $this->setupMockApplication($applicationId, $application);

        $mockContainer = m::mock(\Laminas\View\Helper\Placeholder\Container::class);
        $mockContainer->shouldReceive('set')->with($application)->once()->andReturnNull();
        $mockContainer->shouldReceive('set')->with('latest note')->once()->andReturnNull();

        $mockPlaceholder = m::mock(\Laminas\View\Helper\Placeholder::class);
        $mockPlaceholder->shouldReceive('getContainer')->with('application')->andReturn($mockContainer)->once();
        $mockPlaceholder->shouldReceive('getContainer')->with('note')->andReturn($mockContainer)->once();

        $mockViewHelperManager = m::mock(HelperPluginManager::class);
        $mockViewHelperManager->shouldReceive('get')->with('placeholder')->twice()->andReturn($mockPlaceholder);

        $mockSidebar = m::mock()
            ->expects('findById')
            ->with('application-quick-actions')
            ->andReturn(
                m::mock(AbstractPage::class)
                ->expects('setVisible')
                ->with($quickViewActionsVisible)
                ->andReturnNull()
                ->getMock()
            )
            ->shouldReceive('findById')->times(11)
            ->andReturn(
                m::mock(AbstractPage::class)
                ->shouldReceive('setVisible')->times(11)->andReturnNull()
                ->getMock()
            )
            ->getMock();

        $this->sut->setViewHelperManager($mockViewHelperManager);
        $this->sut->setNavigationService($mockNavigationService);
        $this->sut->setSidebarNavigationService($mockSidebar);

        $this->sut->onApplication($event);
    }

    public function testModifyCommunityLicenceNav(): void
    {
        $status = RefData::APPLICATION_STATUS_UNDER_CONSIDERATION;
        $category = RefData::LICENCE_CATEGORY_PSV;
        $type = RefData::APPLICATION_TYPE_NEW;
        $canHaveCases = true;
        $expectedCallsNo = 0;

        $applicationId = 69;
        $application = [
            'id' => $applicationId,
            'status' => [
                'id' => $status
            ],
            's4s' => [
                [
                    'outcome' => null
                ],
                [
                    'outcome' => ['id' => RefData::S4_STATUS_APPROVED]
                ]
            ],
            'canCreateCase' => $canHaveCases,
            'goodsOrPsv' => ['id' => $category],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_HGV
            ],
            'isVariation' => $type,
            'licence' => [
                'organisation' => 'ORGANISATION',
                'id' => 101,
            ],
            'licenceType' => ['id' => 'foo'],
            'existingPublication' => false,
            'latestNote' => ['comment' => 'latest note'],
            'canHaveInspectionRequest' => false,
        ];

        $quickViewActionsVisible = ($status !== RefData::APPLICATION_STATUS_VALID);

        $routeParam = new RouteParam();
        $routeParam->setValue($applicationId);
        $routeParam->setTarget(
            m::mock()->shouldReceive('trigger')->once()->with('licence', 101)->andReturnNull()->getMock()
        );

        $event = new Event(null, $routeParam);

        $mockApplicationCaseNavigationService = m::mock(AbstractPage::class);
        $mockApplicationCaseNavigationService->shouldReceive('setVisible')->times($expectedCallsNo)->with(false);

        $mockNavigationService = m::mock(Navigation::class);
        $mockNavigationService->shouldAllowMockingMethod('findOneById')->shouldReceive('findOneById')
            ->with('application_processing_inspection_request')
            ->andReturn(
                m::mock(AbstractPage::class)
                    ->shouldReceive('setVisible')
                    ->with(false)
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once();

        $variationCommunityLicencesPage = m::mock(AbstractPage::class);
        $variationCommunityLicencesPage->expects('getLabel')->withNoArgs()
            ->andReturn('variation.page.label');
        $variationCommunityLicencesPage->shouldReceive('setLabel')
            ->with('variation.page.label.psv')
            ->once()
            ->andReturnNull();

        $mockNavigationService->shouldAllowMockingMethod('findOneById')->expects('findOneById')
            ->with('variation_community_licences')
            ->andReturn($variationCommunityLicencesPage);

        $applicationCommunityLicencesPage = m::mock(AbstractPage::class);
        $applicationCommunityLicencesPage->expects('getLabel')->withNoArgs()
            ->andReturn('application.page.label');
        $applicationCommunityLicencesPage->shouldReceive('setLabel')
            ->with('application.page.label.psv')
            ->once()
            ->andReturnNull();

        $mockNavigationService->shouldAllowMockingMethod('findOneById')->expects('findOneById')
            ->with('application_community_licences')
            ->andReturn($applicationCommunityLicencesPage);

        $this->setupMockApplication($applicationId, $application);

        $mockContainer = m::mock(\Laminas\View\Helper\Placeholder\Container::class);
        $mockContainer->shouldReceive('set')->with($application)->once()->andReturnNull();
        $mockContainer->shouldReceive('set')->with('latest note')->once()->andReturnNull();

        $mockPlaceholder = m::mock(\Laminas\View\Helper\Placeholder::class);
        $mockPlaceholder->shouldReceive('getContainer')->with('application')->andReturn($mockContainer)->once();
        $mockPlaceholder->shouldReceive('getContainer')->with('note')->andReturn($mockContainer)->once();

        $mockViewHelperManager = m::mock(HelperPluginManager::class);
        $mockViewHelperManager->shouldReceive('get')->with('placeholder')->twice()->andReturn($mockPlaceholder);

        $mockSidebar = m::mock()
            ->expects('findById')
            ->with('application-quick-actions')
            ->andReturn(
                m::mock(AbstractPage::class)
                ->expects('setVisible')
                ->with($quickViewActionsVisible)
                ->andReturnNull()
                ->getMock()
            )
            ->shouldReceive('findById')->times(11)
            ->andReturn(
                m::mock(AbstractPage::class)
                ->shouldReceive('setVisible')->times(11)->andReturnNull()
                ->getMock()
            )
            ->getMock();

        $this->sut->setViewHelperManager($mockViewHelperManager);
        $this->sut->setNavigationService($mockNavigationService);
        $this->sut->setSidebarNavigationService($mockSidebar);

        $this->sut->onApplication($event);
    }

    public function testModifyOperatingCentreNav(): void
    {
        $status = RefData::APPLICATION_STATUS_UNDER_CONSIDERATION;
        $category = RefData::LICENCE_CATEGORY_GOODS_VEHICLE;
        $type = RefData::APPLICATION_TYPE_NEW;
        $canHaveCases = true;
        $expectedCallsNo = 0;

        $applicationId = 69;
        $application = [
            'id' => $applicationId,
            'status' => [
                'id' => $status
            ],
            's4s' => [
                [
                    'outcome' => null
                ],
                [
                    'outcome' => ['id' => RefData::S4_STATUS_APPROVED]
                ]
            ],
            'canCreateCase' => $canHaveCases,
            'goodsOrPsv' => ['id' => $category],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_LGV
            ],
            'isVariation' => $type,
            'licence' => [
                'organisation' => 'ORGANISATION',
                'id' => 101,
            ],
            'licenceType' => ['id' => 'foo'],
            'existingPublication' => false,
            'latestNote' => ['comment' => 'latest note'],
            'canHaveInspectionRequest' => false,
        ];

        $quickViewActionsVisible = ($status !== RefData::APPLICATION_STATUS_VALID);

        $routeParam = new RouteParam();
        $routeParam->setValue($applicationId);
        $routeParam->setTarget(
            m::mock()
                ->shouldReceive('trigger')->once()->with('licence', 101)->andReturnNull()
                ->getMock()
        );

        $event = new Event(null, $routeParam);

        $mockApplicationCaseNavigationService = m::mock(AbstractPage::class);
        $mockApplicationCaseNavigationService->shouldReceive('setVisible')->times($expectedCallsNo)->with(false);

        $mockNavigationService = m::mock(Navigation::class);
        $mockNavigationService->shouldAllowMockingMethod('findOneById')->shouldReceive('findOneById')
            ->with('application_processing_inspection_request')
            ->andReturn(
                m::mock(AbstractPage::class)
                    ->shouldReceive('setVisible')
                    ->with(false)
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once();

        $variationOperatingCentresPage = m::mock(AbstractPage::class);
        $variationOperatingCentresPage->expects('getLabel')->withNoArgs()
            ->andReturn('variation.page.label');
        $variationOperatingCentresPage->shouldReceive('setLabel')
            ->with('variation.page.label.lgv')
            ->once()
            ->andReturnNull();

        $mockNavigationService->shouldAllowMockingMethod('findOneById')->expects('findOneById')
            ->with('variation_operating_centres')
            ->andReturn($variationOperatingCentresPage);

        $applicationOperatingCentresPage = m::mock(AbstractPage::class);
        $applicationOperatingCentresPage->expects('getLabel')->withNoArgs()
            ->andReturn('application.page.label');
        $applicationOperatingCentresPage->shouldReceive('setLabel')
            ->with('application.page.label.lgv')
            ->once()
            ->andReturnNull();

        $mockNavigationService->shouldAllowMockingMethod('findOneById')->expects('findOneById')
            ->with('application_operating_centres')
            ->andReturn($applicationOperatingCentresPage);

        $this->setupMockApplication($applicationId, $application);

        $mockContainer = m::mock(\Laminas\View\Helper\Placeholder\Container::class);
        $mockContainer->shouldReceive('set')->with($application)->once()->andReturnNull();
        $mockContainer->shouldReceive('set')->with('latest note')->once()->andReturnNull();

        $mockPlaceholder = m::mock(\Laminas\View\Helper\Placeholder::class);
        $mockPlaceholder->shouldReceive('getContainer')->with('application')->andReturn($mockContainer)->once();
        $mockPlaceholder->shouldReceive('getContainer')->with('note')->andReturn($mockContainer)->once();

        $mockViewHelperManager = m::mock(HelperPluginManager::class);
        $mockViewHelperManager->shouldReceive('get')->with('placeholder')->twice()->andReturn($mockPlaceholder);

        $mockSidebar = m::mock()
            ->expects('findById')
            ->with('application-quick-actions')
            ->andReturn(
                m::mock(AbstractPage::class)
                ->expects('setVisible')
                ->with($quickViewActionsVisible)
                ->andReturnNull()
                ->getMock()
            )
            ->shouldReceive('findById')->times(11)
            ->andReturn(
                m::mock(AbstractPage::class)
                ->shouldReceive('setVisible')->times(11)->andReturnNull()
                ->getMock()
            )
            ->getMock();

        $this->sut->setViewHelperManager($mockViewHelperManager);
        $this->sut->setNavigationService($mockNavigationService);
        $this->sut->setSidebarNavigationService($mockSidebar);

        $this->sut->onApplication($event);
    }

    public static function onApplicationProvider(): \Iterator
    {
        yield [
            RefData::APPLICATION_STATUS_UNDER_CONSIDERATION,
            RefData::LICENCE_CATEGORY_GOODS_VEHICLE,
            RefData::APPLICATION_TYPE_NEW,
            true,
            0
        ];
        yield [
            RefData::APPLICATION_STATUS_GRANTED,
            RefData::LICENCE_CATEGORY_GOODS_VEHICLE,
            RefData::APPLICATION_TYPE_NEW,
            false,
            1
        ];
        yield [
            RefData::APPLICATION_STATUS_GRANTED,
            RefData::LICENCE_CATEGORY_GOODS_VEHICLE,
            RefData::APPLICATION_TYPE_VARIATION,
            false,
            1
        ];
        yield [
            RefData::APPLICATION_STATUS_VALID,
            RefData::LICENCE_CATEGORY_GOODS_VEHICLE,
            RefData::APPLICATION_TYPE_VARIATION,
            false,
            1
        ];
        yield [
            RefData::APPLICATION_STATUS_NOT_SUBMITTED,
            RefData::LICENCE_CATEGORY_GOODS_VEHICLE,
            RefData::APPLICATION_TYPE_NEW,
            true,
            0
        ];
    }

    public function testSetupPublishApplicationButtonExistingPublicationTrue(): void
    {
        $applicationData = [
            'id' => 1066,
            'licence' => [
                'organisation' => [],
                'id' => 99,
            ],
            'status' => ['id' => 'xx'],
            's4s' => [],
            'isVariation' => false,
            'canCreateCase' => false,
            'goodsOrPsv' => ['id' => RefData::LICENCE_CATEGORY_GOODS_VEHICLE],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_HGV
            ],
            'licenceType' => ['id' => 'xx'],
            'existingPublication' => true,
            'latestNote' => ['comment' => 'latest note'],
            'canHaveInspectionRequest' => true,
        ];

        $this->setupMockApplication(1066, $applicationData);

        $mockContainer = m::mock(\Laminas\View\Helper\Placeholder\Container::class);
        $mockContainer->shouldReceive('set')->with($applicationData)->once()->andReturnNull();
        $mockContainer->shouldReceive('set')->with('latest note')->once()->andReturnNull();

        $mockPlaceholder = m::mock(\Laminas\View\Helper\Placeholder::class);
        $mockPlaceholder->shouldReceive('getContainer')->with('application')->andReturn($mockContainer)->once();
        $mockPlaceholder->shouldReceive('getContainer')->with('note')->andReturn($mockContainer)->once();

        $mockViewHelperManager = m::mock(HelperPluginManager::class);
        $mockViewHelperManager->shouldReceive('get')->with('placeholder')->twice()->andReturn($mockPlaceholder);
        $this->sut->setViewHelperManager($mockViewHelperManager);

        $mockNavigationService = m::mock(Navigation::class);
        $mockNavigationService->shouldAllowMockingMethod('findOneById')->expects('findOneById')->with('application_case')->andReturn(
            m::mock(AbstractPage::class)->expects('setVisible')->with(false)->andReturnNull()->getMock()
        );
        $this->sut->setNavigationService($mockNavigationService);

        $mockButton = m::mock(AbstractPage::class);
        $mockButton->shouldReceive('setLabel')->with('Republish application')->once()->andReturnNull();
        $mockButton->shouldReceive('setVisible')->times(12)->andReturnNull();

        $mockSidebar = m::mock();
        $mockSidebar->shouldReceive('findById')->times(12)->andReturn($mockButton);
        $this->sut->setSidebarNavigationService($mockSidebar);

        $routeParam = new RouteParam();
        $routeParam->setValue(1066);
        $routeParam->setTarget(
            m::mock()->shouldReceive('trigger')->once()->with('licence', 99)->andReturnNull()->getMock()
        );

        $event = new Event(null, $routeParam);

        $this->sut->onApplication($event);
    }

    public function testSetupPublishApplicationButtonExistingPublicationFalse(): void
    {
        $applicationData = [
            'id' => 1066,
            'licence' => [
                'organisation' => [],
                'id' => 99,
            ],
            'status' => ['id' => 'xx'],
            's4s' => [],
            'isVariation' => false,
            'canCreateCase' => false,
            'goodsOrPsv' => ['id' => RefData::LICENCE_CATEGORY_GOODS_VEHICLE],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_HGV
            ],
            'licenceType' => ['id' => 'xx'],
            'existingPublication' => false,
            'latestNote' => ['comment' => 'latest note'],
            'canHaveInspectionRequest' => true,
        ];

        $this->setupMockApplication(1066, $applicationData);

        $mockContainer = m::mock(\Laminas\View\Helper\Placeholder\Container::class);
        $mockContainer->shouldReceive('set')->with($applicationData)->once()->andReturnNull();
        $mockContainer->shouldReceive('set')->with('latest note')->once()->andReturnNull();

        $mockPlaceholder = m::mock(\Laminas\View\Helper\Placeholder::class);
        $mockPlaceholder->shouldReceive('getContainer')->with('application')->andReturn($mockContainer)->once();
        $mockPlaceholder->shouldReceive('getContainer')->with('note')->andReturn($mockContainer)->once();

        $mockViewHelperManager = m::mock(HelperPluginManager::class);
        $mockViewHelperManager->shouldReceive('get')->with('placeholder')->twice()->andReturn($mockPlaceholder);
        $this->sut->setViewHelperManager($mockViewHelperManager);

        $mockNavigationService = m::mock(Navigation::class);
        $mockNavigationService->shouldAllowMockingMethod('findOneById')->expects('findOneById')->with('application_case')->andReturn(
            m::mock(AbstractPage::class)->expects('setVisible')->with(false)->andReturnNull()->getMock()
        );
        $this->sut->setNavigationService($mockNavigationService);

        $mockButton = m::mock(AbstractPage::class);
        $mockButton->shouldReceive('setVisible')->times(12)->andReturnNull();

        $mockSidebar = m::mock();
        $mockSidebar->shouldReceive('findById')->times(12)->andReturn($mockButton);
        $this->sut->setSidebarNavigationService($mockSidebar);

        $routeParam = new RouteParam();
        $routeParam->setValue(1066);
        $routeParam->setTarget(
            m::mock()->shouldReceive('trigger')->once()->with('licence', 99)->andReturnNull()->getMock()
        );

        $event = new Event(null, $routeParam);

        $this->sut->onApplication($event);
    }

    public function testSetupPublishApplicationButton(): void
    {
        $applicationData = [
            'id' => 1066,
            'licence' => [
                'organisation' => [],
                'id' => 99,
            ],
            'status' => ['id' => 'xx'],
            's4s' => [],
            'isVariation' => false,
            'canCreateCase' => false,
            'goodsOrPsv' => ['id' => RefData::LICENCE_CATEGORY_GOODS_VEHICLE],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_HGV
            ],
            'licenceType' => ['id' => 'xx'],
            'existingPublication' => false,
            'latestNote' => ['comment' => 'latest note'],
            'canHaveInspectionRequest' => true,
        ];

        $this->setupMockApplication(1066, $applicationData);

        $mockContainer = m::mock(\Laminas\View\Helper\Placeholder\Container::class);
        $mockContainer->shouldReceive('set')->with($applicationData)->once()->andReturnNull();
        $mockContainer->shouldReceive('set')->with('latest note')->once()->andReturnNull();

        $mockPlaceholder = m::mock(\Laminas\View\Helper\Placeholder::class);
        $mockPlaceholder->expects('getContainer')->with('application')->andReturn($mockContainer);
        $mockPlaceholder->shouldReceive('getContainer')->with('note')->andReturn($mockContainer)->once();

        $mockViewHelperManager = m::mock(HelperPluginManager::class);
        $mockViewHelperManager->shouldReceive('get')->with('placeholder')->twice()->andReturn($mockPlaceholder);
        $this->sut->setViewHelperManager($mockViewHelperManager);

        $mockNavigationService = m::mock(Navigation::class);
        $mockNavigationService->shouldAllowMockingMethod('findOneById')->expects('findOneById')->with('application_case')->andReturn(
            m::mock(AbstractPage::class)->expects('setVisible')->with(false)->andReturnNull()->getMock()
        );
        $this->sut->setNavigationService($mockNavigationService);

        $mockSidebar = m::mock()->shouldReceive('findById')->times(12)->andReturn(
            m::mock(AbstractPage::class)->shouldReceive('setVisible')->times(12)->andReturnNull()->getMock()
        )->getMock();
        $this->sut->setSidebarNavigationService($mockSidebar);

        $routeParam = new RouteParam();
        $routeParam->setValue(1066);
        $routeParam->setTarget(
            m::mock()->shouldReceive('trigger')->once()->with('licence', 99)->andReturnNull()->getMock()
        );

        $event = new Event(null, $routeParam);

        $this->sut->onApplication($event);
    }

    public function dataProviderSetupPublishApplicationButton(): array
    {
        return [
            // isVariation, status, isPublishable, goodsOrPsv, licenceType, isVisible
            [
                true,
                RefData::APPLICATION_STATUS_UNDER_CONSIDERATION,
                true,
                RefData::LICENCE_CATEGORY_GOODS_VEHICLE,
                true,
            ],
            [
                true,
                RefData::APPLICATION_STATUS_VALID,
                true,
                RefData::LICENCE_CATEGORY_GOODS_VEHICLE,
                false,
            ],
        ];
    }

    public function testInvoke(): void
    {
        $mockNavigationService = m::mock(Navigation::class);
        $mockViewHelperManager = m::mock(HelperPluginManager::class);
        $mockSidebar = m::mock();
        $mockTransferAnnotationBuilder = m::mock();
        $mockQueryService = m::mock();
        $mockMarkerService = m::mock(MarkerService::class);
        $mockApplicationService = m::mock();

        $mockSl = m::mock(ContainerInterface::class);
        $mockSl->expects('get')->with('ViewHelperManager')->andReturn($mockViewHelperManager);
        $mockSl->expects('get')->with('navigation')->andReturn($mockNavigationService);
        $mockSl->expects('get')->with('right-sidebar')->andReturn($mockSidebar);
        $mockSl->expects('get')->with('TransferAnnotationBuilder')->andReturn($mockTransferAnnotationBuilder);
        $mockSl->expects('get')->with('QueryService')->andReturn($mockQueryService);
        $mockSl->expects('get')->with(MarkerService::class)->andReturn($mockMarkerService);
        $mockSl->expects('get')->with(\Common\Service\Data\Application::class)->andReturn($mockApplicationService);
        $mockSl->expects('get')->with('DataServiceManager')->andReturnSelf();

        $sut = new Application();
        $service = $sut->__invoke($mockSl, Application::class);

        $this->assertSame($sut, $service);
        $this->assertSame($mockNavigationService, $sut->getNavigationService());
        $this->assertSame($mockViewHelperManager, $sut->getViewHelperManager());
        $this->assertSame($mockTransferAnnotationBuilder, $sut->getAnnotationBuilder());
        $this->assertSame($mockQueryService, $sut->getQueryService());
        $this->assertSame($mockMarkerService, $sut->getMarkerService());
    }

    public function testOnApplicationNotFound(): void
    {
        $this->expectException(ResourceNotFoundException::class);

        $applicationId = 69;

        $routeParam = new RouteParam();
        $routeParam->setValue($applicationId);

        $event = new Event(null, $routeParam);

        $mockAnnotationBuilder = m::mock(AnnotationBuilder::class);
        $mockQueryService  = m::mock();

        $mockAnnotationBuilder->shouldReceive('createQuery')->once()->andReturnUsing(
            function (\Dvsa\Olcs\Transfer\Query\Application\Application $dto) use ($applicationId) {
                $this->assertSame($applicationId, $dto->getId());
                return 'QUERY';
            }
        );

        $mockResult = m::mock();
        $mockResult->shouldReceive('isOk')->with()->once()->andReturn(false);

        $mockQueryService->shouldReceive('send')->with('QUERY')->once()->andReturn($mockResult);

        $this->sut->setAnnotationBuilder($mockAnnotationBuilder);
        $this->sut->setQueryService($mockQueryService);

        $this->sut->onApplication($event);
    }
}
