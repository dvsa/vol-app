<?php

declare(strict_types=1);

namespace OlcsTest\Listener\RouteParam;

use Common\Exception\DataServiceException;
use Common\FeatureToggle;
use Common\RefData;
use Common\Service\Cqrs\Response;
use Common\Service\Data\Surrender;
use Laminas\EventManager\EventManagerInterface;
use Laminas\Navigation\Page\Mvc;
use Psr\Container\ContainerInterface;
use Dvsa\Olcs\Transfer\Query\FeatureToggle\IsEnabled;
use Laminas\EventManager\Event;
use Laminas\Navigation\Navigation;
use Laminas\Navigation\Page\AbstractPage;
use Laminas\View\Helper\Placeholder;
use Laminas\View\HelperPluginManager;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Olcs\Event\RouteParam;
use Olcs\Listener\RouteParam\Licence;
use Olcs\Listener\RouteParams;
use Olcs\Service\Marker\MarkerService;
use Dvsa\Olcs\Transfer\Util\Annotation\AnnotationBuilder;
use Dvsa\Olcs\Transfer\Query\Messaging\Messages\UnreadCountByLicenceAndRoles;

final class LicenceTest extends TestCase
{
    private Licence $sut;
    private $signatureType;

    public function setUp(): void
    {
        parent::setup();
        $this->sut = new Licence();
    }

    #[\Override]
    public function tearDown(): void
    {
        $this->signatureType = null;
    }

    public function testAttach(): void
    {
        $mockEventManager = m::mock(EventManagerInterface::class);
        $mockEventManager->expects('attach')
            ->with(
                RouteParams::EVENT_PARAM . 'licence',
                m::on(function (\Closure $listener) {
                    $rf = new \ReflectionFunction($listener);
                    return $rf->getClosureThis() === $this->sut && $rf->getName() === 'onLicence';
                }),
                1
            )
            ->andReturnNull();

        $this->sut->attach($mockEventManager);
    }

    private function onLicenceSetup(mixed $licenceId, mixed $licenceData): void
    {
        $mockAnnotationBuilder = m::mock(AnnotationBuilder::class);
        $this->sut->setAnnotationBuilderService($mockAnnotationBuilder);

        $mockQueryService = m::mock();
        $this->sut->setQueryService($mockQueryService);

        $mockResult = m::mock(Response::class);

        $mockMarkerService = m::mock(MarkerService::class);
        $this->sut->setMarkerService($mockMarkerService);

        $mockLicenceService = m::mock();
        $this->sut->setLicenceService($mockLicenceService);

        $mockViewHelperManager = m::mock(HelperPluginManager::class);
        $this->sut->setViewHelperManager($mockViewHelperManager);

        $mockAnnotationBuilder
            ->shouldReceive('createQuery')
            ->with(m::type(\Dvsa\Olcs\Transfer\Query\Licence\Licence::class))
            ->once()
            ->andReturnUsing(
                function (\Dvsa\Olcs\Transfer\Query\Licence\Licence $dto) use ($licenceId) {
                    $this->assertInstanceOf(\Dvsa\Olcs\Transfer\Query\Licence\Licence::class, $dto);
                    $this->assertSame(['id' => $licenceId], $dto->getArrayCopy());
                    return 'QUERY';
                }
            );

        $mockQueryService->shouldReceive('send')->with('QUERY')->once()->andReturn($mockResult);

        if ($licenceData === false) {
            $mockResult->shouldReceive('isOk')->with()->once()->andReturn(false);
        } else {
            $mockResult->shouldReceive('isOk')->with()->once()->andReturn(true);
            $mockResult->shouldReceive('getResult')->with()->once()->andReturn($licenceData);

            $mockMarkerService->shouldReceive('addData')->with('licence', $licenceData)->once()->andReturnNull();
            $mockMarkerService->shouldReceive('addData')->with('continuationDetail', $licenceData['continuationMarker'])
                ->once()
                ->andReturnNull();
            $mockMarkerService->shouldReceive('addData')->with('organisation', $licenceData['organisation'])->once()
                ->andReturnNull();
            $mockMarkerService->shouldReceive('addData')->with('cases', $licenceData['cases'])->once()->andReturnNull();

            $mockLicenceService->expects('setId')->with($licenceId)->andReturnNull();

            $get = m::mock(Placeholder::class);
            $mockViewHelperManager->shouldReceive('get')->with('placeholder')->times(3)->andReturn($get);
            $get->expects('getContainer')->with('licence')->andReturn(
                m::mock(Placeholder::class)
                    ->shouldAllowMockingMethod('set')->shouldReceive('set')
                    ->with($licenceData)
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            );
            $get->expects('getContainer')->with('note')->andReturn(
                m::mock(Placeholder::class)
                    ->shouldAllowMockingMethod('set')->shouldReceive('set')
                    ->with('latest note')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            );
            $get->expects('getContainer')->with('isPriorityNote')->andReturn(
                m::mock(Placeholder::class)
                    ->shouldAllowMockingMethod('set')->shouldReceive('set')
                    ->with(true)
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            );

            $mockAnnotationBuilder->shouldReceive('createQuery')->with(m::type(IsEnabled::class))->once()->andReturnUsing(
                function (IsEnabled $dto) use ($licenceId) {
                    $this->assertInstanceOf(IsEnabled::class, $dto);
                    $this->assertSame(['ids' => [FeatureToggle::MESSAGING]], $dto->getArrayCopy());
                    return 'FT_QUERY';
                }
            );
            $mockFtQueryResult = m::mock();
            $mockFtQueryResult->allows('getResult')->andReturn(['isEnabled' => false]);
            $mockQueryService->shouldReceive('send')->with('FT_QUERY')->once()->andReturn($mockFtQueryResult)->byDefault();
        }
    }

    public function testOnLicenceQueryError(): void
    {
        $this->onLicenceSetup(32, false);
        $routeParam = new RouteParam();
        $routeParam->setValue(32);

        $event = new Event(null, $routeParam);

        $this->expectException(\RuntimeException::class);

        $this->sut->onLicence($event);
    }

    public function testOnLicenceWithValidGoodsLicence(): void
    {
        $licenceId = 4;
        $licence = [
            'id' => $licenceId,
            'licNo' => 'L2347137',
            'licenceType' => [
                'id' => RefData::LICENCE_TYPE_STANDARD_NATIONAL
            ],
            'status' => [
                'id' => RefData::LICENCE_STATUS_VALID
            ],
            'goodsOrPsv' => [
                'id' => RefData::LICENCE_CATEGORY_GOODS_VEHICLE
            ],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_HGV,
            ],
            'continuationMarker' => 'CONTINUATION_MARKER',
            'organisation' => 'ORGANISATION',
            'cases' => 'CASES',
            'licenceStatusRules' => [],
            'latestNote' => ['comment' => 'latest note', 'priority' => 'Y'],
            'canHaveInspectionRequest' => false,
        ];

        $this->onLicenceSetup($licenceId, $licence);

        // 'terminate' should be hidden for Goods vehicles
        $mockSidebar = m::mock();
        $this->mockHideButton($mockSidebar, 'licence-decisions-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-reset-to-valid');
        $this->sut->setNavigationService($mockSidebar);

        $mainNav = m::mock(Navigation::class);
        $mainNav
            ->shouldAllowMockingMethod('findOneById')->shouldReceive('findOneById')
            ->with('licence_bus')
            ->andReturn(
                m::mock(AbstractPage::class)
                    ->shouldReceive('setVisible')
                    ->with(0)
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('findOneBy')
            ->with('id', 'licence_processing_inspection_request')
            ->andReturn(
                m::mock(AbstractPage::class)
                    ->shouldReceive('setVisible')
                    ->with(false)
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->getMock()->shouldAllowMockingMethod('findOneById')->shouldReceive('findOneById')
            ->with('licence_surrender')
            ->andReturn(
                m::mock(AbstractPage::class)
                    ->shouldReceive('setVisible')
                    ->with(false)
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $this->sut->setMainNavigationService($mainNav);

        $routeParam = new RouteParam();
        $routeParam->setValue($licenceId);

        $event = new Event(null, $routeParam);

        $this->sut->onLicence($event);
    }

    public function testOnLicenceWithValidPsvLicence(): void
    {
        $licenceId = 4;
        $licence = [
            'id' => $licenceId,
            'licNo' => 'L2347137',
            'licenceType' => [
                'id' => RefData::LICENCE_TYPE_STANDARD_NATIONAL
            ],
            'status' => [
                'id' => RefData::LICENCE_STATUS_VALID
            ],
            'goodsOrPsv' => [
                'id' => RefData::LICENCE_CATEGORY_PSV
            ],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_HGV,
            ],
            'continuationMarker' => 'CONTINUATION_MARKER',
            'organisation' => 'ORGANISATION',
            'cases' => 'CASES',
            'licenceStatusRules' => [],
            'latestNote' => ['comment' => 'latest note', 'priority' => 'Y'],
            'canHaveInspectionRequest' => true,
        ];

        $this->onLicenceSetup($licenceId, $licence);

        $mockSidebar = m::mock();
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-reset-to-valid');
        $this->sut->setNavigationService($mockSidebar);
        $this->mockMainNavigation($licence['goodsOrPsv']['id']);

        $routeParam = new RouteParam();
        $routeParam->setValue($licenceId);

        $event = new Event(null, $routeParam);

        $this->sut->onLicence($event);
    }

    public function testOnLicenceWithTerminatedPsvLicence(): void
    {
        $licenceId = 4;
        $licence = [
            'id' => $licenceId,
            'licNo' => 'L2347137',
            'licenceType' => [
                'id' => RefData::LICENCE_TYPE_STANDARD_NATIONAL
            ],
            'status' => [
                'id' => RefData::LICENCE_STATUS_TERMINATED
            ],
            'goodsOrPsv' => [
                'id' => RefData::LICENCE_CATEGORY_PSV
            ],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_HGV,
            ],
            'continuationMarker' => 'CONTINUATION_MARKER',
            'organisation' => 'ORGANISATION',
            'cases' => 'CASES',
            'licenceStatusRules' => [],
            'latestNote' => ['comment' => 'latest note', 'priority' => 'Y'],
            'canHaveInspectionRequest' => true,
        ];

        $this->onLicenceSetup($licenceId, $licence);

        $mockSidebar = m::mock();
        $this->mockHideButton($mockSidebar, 'licence-quick-actions-create-variation');
        $this->mockHideButton($mockSidebar, 'licence-quick-actions-print-licence');
        $this->mockHideButton($mockSidebar, 'licence-decisions-curtail');
        $this->mockHideButton($mockSidebar, 'licence-decisions-revoke');
        $this->mockHideButton($mockSidebar, 'licence-decisions-suspend');
        $this->mockHideButton($mockSidebar, 'licence-decisions-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-reset-to-valid');
        $this->sut->setNavigationService($mockSidebar);
        $this->mockMainNavigation($licence['goodsOrPsv']['id']);

        $routeParam = new RouteParam();
        $routeParam->setValue($licenceId);

        $event = new Event(null, $routeParam);

        $this->sut->onLicence($event);
    }

    public function testOnLicenceWithSurrenderedGoodsLicence(): void
    {
        $licenceId = 4;
        $licence = [
            'id' => $licenceId,
            'licNo' => 'L2347137',
            'licenceType' => [
                'id' => RefData::LICENCE_TYPE_STANDARD_NATIONAL
            ],
            'status' => [
                'id' => RefData::LICENCE_STATUS_SURRENDERED
            ],
            'goodsOrPsv' => [
                'id' => RefData::LICENCE_CATEGORY_GOODS_VEHICLE
            ],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_HGV,
            ],
            'continuationMarker' => 'CONTINUATION_MARKER',
            'organisation' => 'ORGANISATION',
            'cases' => 'CASES',
            'licenceStatusRules' => [],
            'latestNote' => ['comment' => 'latest note', 'priority' => 'Y'],
            'canHaveInspectionRequest' => true,
        ];

        $this->onLicenceSetup($licenceId, $licence);

        $mockSidebar = m::mock();
        $this->mockHideButton($mockSidebar, 'licence-quick-actions-create-variation');
        $this->mockHideButton($mockSidebar, 'licence-quick-actions-print-licence');
        $this->mockHideButton($mockSidebar, 'licence-decisions-curtail');
        $this->mockHideButton($mockSidebar, 'licence-decisions-revoke');
        $this->mockHideButton($mockSidebar, 'licence-decisions-suspend');
        $this->mockHideButton($mockSidebar, 'licence-decisions-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-reset-to-valid');
        $this->sut->setNavigationService($mockSidebar);

        $this->mockMainNavigation($licence['goodsOrPsv']['id']);

        $routeParam = new RouteParam();
        $routeParam->setValue($licenceId);

        $event = new Event(null, $routeParam);

        $this->sut->onLicence($event);
    }

    public function testOnLicenceWithNotSubmittedPsvSpecialRestricted(): void
    {
        $licenceId = 4;
        $licence = [
            'id' => $licenceId,
            'licNo' => 'L2347137',
            'licenceType' => [
                'id' => RefData::LICENCE_TYPE_SPECIAL_RESTRICTED
            ],
            'goodsOrPsv' => [
                'id' => RefData::LICENCE_CATEGORY_PSV
            ],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_HGV,
            ],
            'status' => [
                'id' => RefData::LICENCE_STATUS_NOT_SUBMITTED
            ],
            'continuationMarker' => 'CONTINUATION_MARKER',
            'organisation' => 'ORGANISATION',
            'cases' => 'CASES',
            'licenceStatusRules' => [],
            'latestNote' => ['comment' => 'latest note', 'priority' => 'Y'],
            'canHaveInspectionRequest' => true,
        ];

        $this->onLicenceSetup($licenceId, $licence);

        $mockSidebar = m::mock();
        $this->mockHideButton($mockSidebar, 'licence-quick-actions-create-variation');
        $this->mockHideButton($mockSidebar, 'licence-quick-actions-print-licence');
        $this->mockHideButton($mockSidebar, 'licence-decisions-curtail');
        $this->mockHideButton($mockSidebar, 'licence-decisions-revoke');
        $this->mockHideButton($mockSidebar, 'licence-decisions-suspend');
        $this->mockHideButton($mockSidebar, 'licence-decisions-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-reset-to-valid');
        $this->sut->setNavigationService($mockSidebar);

        $this->mockMainNavigation($licence['goodsOrPsv']['id']);

        $routeParam = new RouteParam();
        $routeParam->setValue($licenceId);

        $event = new Event(null, $routeParam);

        $this->sut->onLicence($event);
    }

    public function testOnLicenceWithValidGoodsLicenceAndPendingChange(): void
    {
        $licenceId = 4;
        $licence = [
            'id' => $licenceId,
            'licNo' => 'L2347137',
            'licenceType' => [
                'id' => RefData::LICENCE_TYPE_STANDARD_NATIONAL
            ],
            'status' => [
                'id' => RefData::LICENCE_STATUS_VALID
            ],
            'goodsOrPsv' => [
                'id' => RefData::LICENCE_CATEGORY_GOODS_VEHICLE
            ],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_HGV,
            ],
            'continuationMarker' => 'CONTINUATION_MARKER',
            'organisation' => 'ORGANISATION',
            'cases' => 'CASES',
            'licenceStatusRules' => [],
            'licenceStatusRules' => [
                [
                    'startProcessedDate' => null,
                    'licenceStatus' => ['id' => 'lsts_suspended'],
                ]
            ],
            'latestNote' => ['comment' => 'latest note', 'priority' => 'Y'],
            'canHaveInspectionRequest' => true,
        ];

        $this->onLicenceSetup($licenceId, $licence);

        $mockSidebar = m::mock();
        $this->mockHideButton($mockSidebar, 'licence-decisions-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-curtail');
        $this->mockHideButton($mockSidebar, 'licence-decisions-revoke');
        $this->mockHideButton($mockSidebar, 'licence-decisions-suspend');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-reset-to-valid');
        $this->sut->setNavigationService($mockSidebar);

        $this->mockMainNavigation($licence['goodsOrPsv']['id']);

        $routeParam = new RouteParam();
        $routeParam->setValue($licenceId);

        $event = new Event(null, $routeParam);

        $this->sut->onLicence($event);
    }

    public function testOnLicenceWithValidPsvLicenceAndPendingChange(): void
    {
        $licenceId = 4;
        $licence = [
            'id' => $licenceId,
            'licNo' => 'L2347137',
            'licenceType' => [
                'id' => RefData::LICENCE_TYPE_STANDARD_NATIONAL
            ],
            'status' => [
                'id' => RefData::LICENCE_STATUS_VALID
            ],
            'goodsOrPsv' => [
                'id' => RefData::LICENCE_CATEGORY_PSV
            ],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_HGV,
            ],
            'continuationMarker' => 'CONTINUATION_MARKER',
            'organisation' => 'ORGANISATION',
            'cases' => 'CASES',
            'licenceStatusRules' => [
                [
                    'startProcessedDate' => '',
                    'licenceStatus' => ['id' => 'lsts_suspended'],
                ]
            ],
            'latestNote' => ['comment' => 'latest note', 'priority' => 'Y'],
            'canHaveInspectionRequest' => true,
        ];

        $this->onLicenceSetup($licenceId, $licence);

        $mockSidebar = m::mock();
        $this->mockHideButton($mockSidebar, 'licence-decisions-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-curtail');
        $this->mockHideButton($mockSidebar, 'licence-decisions-revoke');
        $this->mockHideButton($mockSidebar, 'licence-decisions-suspend');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-reset-to-valid');
        $this->sut->setNavigationService($mockSidebar);

        $this->mockMainNavigation($licence['goodsOrPsv']['id']);

        $routeParam = new RouteParam();
        $routeParam->setValue($licenceId);

        $event = new Event(null, $routeParam);

        $this->sut->onLicence($event);
    }

    public function testOnLicenceWithRevokedLicence(): void
    {
        $licenceId = 4;
        $licence = [
            'id' => $licenceId,
            'licNo' => 'L2347137',
            'licenceType' => [
                'id' => RefData::LICENCE_TYPE_STANDARD_NATIONAL
            ],
            'status' => [
                'id' => RefData::LICENCE_STATUS_REVOKED
            ],
            'goodsOrPsv' => [
                'id' => RefData::LICENCE_CATEGORY_GOODS_VEHICLE
            ],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_HGV,
            ],
            'continuationMarker' => 'CONTINUATION_MARKER',
            'organisation' => 'ORGANISATION',
            'cases' => 'CASES',
            'licenceStatusRules' => [
                [
                    'startProcessedDate' => '2013-12-12',
                    'licenceStatus' => ['id' => 'lsts_suspended'],
                ]
            ],
            'latestNote' => ['comment' => 'latest note', 'priority' => 'Y'],
            'canHaveInspectionRequest' => true,
        ];

        $this->onLicenceSetup($licenceId, $licence);

        $mockSidebar = m::mock();
        $this->mockHideButton($mockSidebar, 'licence-quick-actions-create-variation');
        $this->mockHideButton($mockSidebar, 'licence-quick-actions-print-licence');
        $this->mockHideButton($mockSidebar, 'licence-decisions-curtail');
        $this->mockHideButton($mockSidebar, 'licence-decisions-revoke');
        $this->mockHideButton($mockSidebar, 'licence-decisions-suspend');
        $this->mockHideButton($mockSidebar, 'licence-decisions-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-terminate');
        $this->sut->setNavigationService($mockSidebar);

        $this->mockMainNavigation($licence['goodsOrPsv']['id']);

        $routeParam = new RouteParam();
        $routeParam->setValue($licenceId);

        $event = new Event(null, $routeParam);

        $this->sut->onLicence($event);
    }

    public function testInvoke(): void
    {
        $mockViewHelperManager = m::mock(\Laminas\View\HelperPluginManager::class);
        $mockLicenceService = m::mock(\Common\Service\Data\Licence::class);
        $mockSurrenderService = m::mock(Surrender::class);
        $mockNavigation = m::mock(Navigation::class); // 'right-sidebar'
        $mockAnnotationBuilder = m::mock();
        $mockQueryService = m::mock();
        $mockMarkerService = m::mock(MarkerService::class);
        $mainNav = m::mock(Navigation::class);

        $mockSl = m::mock(ContainerInterface::class);
        $mockSl->expects('get')->with('ViewHelperManager')->andReturn($mockViewHelperManager);
        $mockSl->shouldReceive('get')->with('DataServiceManager')->twice()->andReturnSelf();
        $mockSl->expects('get')->with(\Common\Service\Data\Licence::class)->andReturn($mockLicenceService);
        $mockSl->expects('get')->with(\Common\Service\Data\Surrender::class)->andReturn($mockSurrenderService);
        $mockSl->expects('get')->with('right-sidebar')->andReturn($mockNavigation);
        $mockSl->expects('get')->with(MarkerService::class)->andReturn($mockMarkerService);
        $mockSl->expects('get')->with('TransferAnnotationBuilder')->andReturn($mockAnnotationBuilder);
        $mockSl->expects('get')->with('QueryService')->andReturn($mockQueryService);
        $mockSl->expects('get')->with('navigation')->andReturn($mainNav);

        $sut = new Licence();
        $service = $sut->__invoke($mockSl, Licence::class);

        $this->assertSame($sut, $service);
        $this->assertSame($mockViewHelperManager, $sut->getViewHelperManager());
        $this->assertSame($mockLicenceService, $sut->getLicenceService());
        $this->assertSame($mockNavigation, $sut->getNavigationService());
        $this->assertSame($mockMarkerService, $sut->getMarkerService());
        $this->assertSame($mockAnnotationBuilder, $sut->getAnnotationBuilderService());
        $this->assertSame($mockQueryService, $sut->getQueryService());
        $this->assertSame($mainNav, $sut->getMainNavigationService());
    }

    public function testOnLicenceSurrenderDigitallySigned(): void
    {
        $licenceId = 4;
        $licence = [
            'id' => $licenceId,
            'licNo' => 'L2347137',
            'licenceType' => [
                'id' => RefData::LICENCE_TYPE_STANDARD_NATIONAL
            ],
            'status' => [
                'id' => RefData::LICENCE_STATUS_SURRENDER_UNDER_CONSIDERATION
            ],
            'goodsOrPsv' => [
                'id' => RefData::LICENCE_CATEGORY_GOODS_VEHICLE
            ],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_HGV,
            ],
            'continuationMarker' => 'CONTINUATION_MARKER',
            'organisation' => 'ORGANISATION',
            'cases' => 'CASES',
            'licenceStatusRules' => [],
            'licenceStatusRules' => [
                [
                    'startProcessedDate' => null,
                    'licenceStatus' => ['id' => 'lsts_suspended'],
                ]
            ],
            'latestNote' => ['comment' => 'latest note', 'priority' => 'Y'],
            'canHaveInspectionRequest' => true,
        ];

        $this->onLicenceSetup($licenceId, $licence);

        $mockSidebar = m::mock();
        $this->mockHideButton($mockSidebar, 'licence-quick-actions-print-licence');
        $this->mockHideButton($mockSidebar, 'licence-decisions-reset-to-valid');
        $this->mockHideButton($mockSidebar, 'licence-decisions-curtail', 2);
        $this->mockHideButton($mockSidebar, 'licence-decisions-revoke', 2);
        $this->mockHideButton($mockSidebar, 'licence-decisions-suspend', 2);
        $this->mockHideButton($mockSidebar, 'licence-decisions-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-terminate');
        $this->mockHideButton($mockSidebar, 'licence-quick-actions-create-variation');

        $this->sut->setNavigationService($mockSidebar);
        $this->signatureType = RefData::SIGNATURE_TYPE_DIGITAL_SIGNATURE;
        $this->mockMainNavigation($licence['goodsOrPsv']['id'], true);

        $mockSurrenderService = m::mock(Surrender::class);
        $mockSurrenderService->shouldReceive('fetchSurrenderData')->with(4)->times(1)->andReturn([
            'signatureType' => ['id' => $this->signatureType]
        ]);
        $this->sut->setSurrenderService($mockSurrenderService);
        $routeParam = new RouteParam();
        $routeParam->setValue($licenceId);

        $event = new Event(null, $routeParam);
        $this->sut->onLicence($event);
    }

    public function testOnLicenceSurrenderedPhysicallySigned(): void
    {
        $licenceId = 4;
        $licence = [
            'id' => $licenceId,
            'licNo' => 'L2347137',
            'licenceType' => [
                'id' => RefData::LICENCE_TYPE_STANDARD_NATIONAL
            ],
            'status' => [
                'id' => RefData::LICENCE_STATUS_SURRENDER_UNDER_CONSIDERATION
            ],
            'goodsOrPsv' => [
                'id' => RefData::LICENCE_CATEGORY_GOODS_VEHICLE
            ],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_HGV,
            ],
            'continuationMarker' => 'CONTINUATION_MARKER',
            'organisation' => 'ORGANISATION',
            'cases' => 'CASES',
            'licenceStatusRules' => [],
            'licenceStatusRules' => [
                [
                    'startProcessedDate' => null,
                    'licenceStatus' => ['id' => 'lsts_suspended'],
                ]
            ],
            'latestNote' => ['comment' => 'latest note', 'priority' => 'Y'],
            'canHaveInspectionRequest' => true,
        ];

        $this->onLicenceSetup($licenceId, $licence);

        $mockSidebar = m::mock();

        $this->mockHideButton($mockSidebar, 'licence-quick-actions-print-licence');
        $this->mockHideButton($mockSidebar, 'licence-decisions-reset-to-valid');
        $this->mockHideButton($mockSidebar, 'licence-decisions-curtail', 2);
        $this->mockHideButton($mockSidebar, 'licence-decisions-revoke', 2);
        $this->mockHideButton($mockSidebar, 'licence-decisions-suspend', 2);
        $this->mockHideButton($mockSidebar, 'licence-decisions-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-terminate');
        $this->mockHideButton($mockSidebar, 'licence-quick-actions-create-variation');

        $this->sut->setNavigationService($mockSidebar);

        $this->signatureType = RefData::SIGNATURE_TYPE_PHYSICAL_SIGNATURE;
        $this->mockMainNavigation($licence['goodsOrPsv']['id'], true);

        $mockSurrenderService = m::mock(Surrender::class);
        $mockSurrenderService->shouldReceive('fetchSurrenderData')->with(4)->times(1)->andReturn([
            'signatureType' => ['id' => $this->signatureType]
        ]);
        $this->sut->setSurrenderService($mockSurrenderService);

        $routeParam = new RouteParam();
        $routeParam->setValue($licenceId);

        $event = new Event(null, $routeParam);

        $this->sut->onLicence($event);
    }

    /**
     * Set an expectation that a given nav button should be hidden
     *
     * @param Mockery\Mock $mockSidebar
     * @param string       $navId
     * @param int          $times
     */
    private function mockHideButton(mixed $mockSidebar, mixed $navId, int $times = 1): void
    {
        $mockSidebar
            ->shouldReceive('findById')
            ->with($navId)
            ->andReturn(
                m::namedMock(str_replace('-', '', $navId))
                    ->shouldReceive('setVisible')
                    ->with(0)
                    ->times($times)
                    ->andReturnNull()
                    ->getMock()
            );
    }

    private function mockMainNavigation(mixed $type, bool $surrender = false): void
    {
        $mainNav = m::mock(Navigation::class);

        if (!$surrender) {
            if ($type === RefData::LICENCE_CATEGORY_GOODS_VEHICLE) {
                $mainNav->shouldAllowMockingMethod('findOneById')->expects('findOneById')->with('licence_bus')->andReturn(
                    m::mock(AbstractPage::class)->shouldReceive('setVisible')->with(0)->once()->andReturnNull()->getMock()
                )->getMock();
            }

            $mainNav->shouldAllowMockingMethod('findOneById')->expects('findOneById')->with('licence_surrender')->andReturn(
                m::mock(AbstractPage::class)->shouldReceive('setVisible')->with(0)->once()->andReturnNull()->getMock()
            )->getMock();
        } else {
            if ($type === RefData::LICENCE_CATEGORY_GOODS_VEHICLE) {
                $mockLicenceBusMenu = m::mock(AbstractPage::class);
                $mockLicenceBusMenu->shouldReceive('setVisible')->with(0)->once()->andReturnNull()->getMock();
                $mainNav->shouldAllowMockingMethod('findOneById')->expects('findOneById')->with('licence_bus')->andReturn(
                    $mockLicenceBusMenu
                );
            }
        }

        if ($type === RefData::LICENCE_CATEGORY_PSV) {
            $communityLicencesPage = m::mock(AbstractPage::class);
            $communityLicencesPage->expects('getLabel')->withNoArgs()
                ->andReturn('licences.page');
            $communityLicencesPage->shouldReceive('setLabel')
                ->with('licences.page.psv')
                ->once()
                ->andReturnNull();

            $mainNav->shouldAllowMockingMethod('findOneById')->expects('findOneById')
                ->with('licence_community_licences')
                ->andReturn($communityLicencesPage);

            $mockIrhpPermitMenu = m::mock(AbstractPage::class);
            $mockIrhpPermitMenu->expects('setVisible')->with(false)->andReturnNull();

            $mainNav->shouldAllowMockingMethod('findOneById')->expects('findOneById')->with('licence_irhp_permits')->andReturn(
                $mockIrhpPermitMenu
            );
        }

        $this->sut->setMainNavigationService($mainNav);
    }

    public function testSurrenderServiceFails(): void
    {
        $licenceId = 4;
        $licence = [
            'id' => $licenceId,
            'licNo' => 'L2347137',
            'licenceType' => [
                'id' => RefData::LICENCE_TYPE_STANDARD_NATIONAL
            ],
            'status' => [
                'id' => RefData::LICENCE_STATUS_SURRENDER_UNDER_CONSIDERATION
            ],
            'goodsOrPsv' => [
                'id' => RefData::LICENCE_CATEGORY_GOODS_VEHICLE
            ],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_HGV,
            ],
            'continuationMarker' => 'CONTINUATION_MARKER',
            'organisation' => 'ORGANISATION',
            'cases' => 'CASES',
            'licenceStatusRules' => [],
            'licenceStatusRules' => [
                [
                    'startProcessedDate' => null,
                    'licenceStatus' => ['id' => 'lsts_suspended'],
                ]
            ],
            'latestNote' => ['comment' => 'latest note', 'priority' => 'Y'],
            'canHaveInspectionRequest' => true,
        ];

        $this->onLicenceSetup($licenceId, $licence);

        $mockSidebar = m::mock();

        $this->mockHideButton($mockSidebar, 'licence-quick-actions-print-licence');
        $this->mockHideButton($mockSidebar, 'licence-decisions-reset-to-valid');
        $this->mockHideButton($mockSidebar, 'licence-decisions-curtail', 2);
        $this->mockHideButton($mockSidebar, 'licence-decisions-revoke', 2);
        $this->mockHideButton($mockSidebar, 'licence-decisions-suspend', 2);
        $this->mockHideButton($mockSidebar, 'licence-decisions-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-surrender');
        $this->mockHideButton($mockSidebar, 'licence-quick-actions-create-variation');

        $this->sut->setNavigationService($mockSidebar);
        $this->signatureType = RefData::SIGNATURE_TYPE_DIGITAL_SIGNATURE;
        $this->mockMainNavigation($licence['goodsOrPsv']['id'], true);

        $mockSurrenderService = m::mock(Surrender::class);
        $mockSurrenderService->shouldReceive('fetchSurrenderData')->with(4)->times(1)->andThrow(
            new DataServiceException('TEST')
        );
        $this->sut->setSurrenderService($mockSurrenderService);

        $routeParam = new RouteParam();
        $routeParam->setValue($licenceId);

        $event = new Event(null, $routeParam);

        $this->sut->onLicence($event);
    }

    public function testMessagingTabsVisibleWithCountOnToggleEnabled(): void
    {
        $licenceId = 4;
        $licence = [
            'id' => $licenceId,
            'licNo' => 'L2347137',
            'licenceType' => [
                'id' => RefData::LICENCE_TYPE_STANDARD_NATIONAL
            ],
            'status' => [
                'id' => RefData::LICENCE_STATUS_VALID
            ],
            'goodsOrPsv' => [
                'id' => RefData::LICENCE_CATEGORY_PSV
            ],
            'vehicleType' => [
                'id' => RefData::APP_VEHICLE_TYPE_HGV,
            ],
            'continuationMarker' => 'CONTINUATION_MARKER',
            'organisation' => 'ORGANISATION',
            'cases' => 'CASES',
            'licenceStatusRules' => [],
            'latestNote' => ['comment' => 'latest note', 'priority' => 'Y'],
            'canHaveInspectionRequest' => true,
        ];

        $this->onLicenceSetup($licenceId, $licence);

        $mockFtQueryResult = m::mock();
        $mockFtQueryResult->expects('getResult')->withNoArgs()->once()->andReturn(['isEnabled' => true]);
        $this->sut->getQueryService()->shouldReceive('send')
            ->with('FT_QUERY')->once('FT_QUERY')->once()->andReturn($mockFtQueryResult);

        $this->sut->getAnnotationBuilderService()
            ->shouldReceive('createQuery')
            ->with(m::type(\Dvsa\Olcs\Transfer\Query\Messaging\Messages\UnreadCountByLicenceAndRoles::class))
            ->once()
            ->andReturnUsing(
                function (UnreadCountByLicenceAndRoles $dto) use ($licenceId) {
                    $this->assertSame([
                        'licence' => $licenceId,
                        'roles' => [
                            RefData::ROLE_SYSTEM_ADMIN,
                            RefData::ROLE_INTERNAL_ADMIN,
                            RefData::ROLE_INTERNAL_CASE_WORKER,
                            RefData::ROLE_INTERNAL_IRHP_ADMIN,
                            RefData::ROLE_INTERNAL_READ_ONLY,
                        ],
                    ], $dto->getArrayCopy());
                    return 'UNREAD_COUNT_QUERY';
                }
            );

        $mockCountResult = m::mock(Response::class);
        $mockCountResult->shouldReceive('isOk')->withNoArgs()->once()->andReturn(true);
        $mockCountResult->shouldReceive('getResult')->withNoArgs()->once()->andReturn(['count' => $count = 1]);
        $this->sut->getQueryService()->shouldReceive('send')->with('UNREAD_COUNT_QUERY')->once()->andReturn($mockCountResult);

        $mockSidebar = m::mock();
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-surrender');
        $this->mockHideButton($mockSidebar, 'licence-decisions-undo-terminate');
        $this->mockHideButton($mockSidebar, 'licence-decisions-reset-to-valid');
        $this->sut->setNavigationService($mockSidebar);
        $this->mockMainNavigation($licence['goodsOrPsv']['id']);

        $mockPage = m::mock(Mvc::class);
        $mockPage->shouldReceive('setVisible')
                 ->once()
                 ->with(true)
                 ->andReturnNull();
        $mockPage->shouldReceive('set')
                 ->once()
                 ->with('unreadLicenceConversationCount', 1)
                 ->andReturnNull();

        $this->sut->getMainNavigationService()
                    ->shouldReceive('findBy')
                    ->twice()
                    ->with('tag', 'messaging-menu', true)
                    ->andReturn([$mockPage]);

        $routeParam = new RouteParam();
        $routeParam->setValue($licenceId);

        $event = new Event(null, $routeParam);

        $this->sut->onLicence($event);
    }
}
