<?php

declare(strict_types=1);

/**
 * Dashboard Controller Test
 *
 * @author Mat Evans <mat.evans@valtech.co.uk>
 */

namespace OlcsTest\Controller;

use Common\Service\Table\DataMapper\DashboardTmApplications;
use Common\Service\Table\TableFactory;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\RefData;
use Dvsa\Olcs\Transfer\Query\Organisation\Dashboard as DashboardQry;
use Olcs\Service\Processing\DashboardProcessingService;
use OlcsTest\Controller\Traits\ControllerTestTrait;
use Olcs\Mvc\Controller\Plugin\Placeholder;
use Common\Service\Cqrs\Response as QueryResponse;
use ReflectionClass;

/**
 * Dashboard Controller Test
 *
 * @author Mat Evans <mat.evans@valtech.co.uk>
 */
final class DashboardControllerTest extends MockeryTestCase
{
    use ControllerTestTrait;

    private DashboardProcessingService&m\MockInterface $mockDashboardProcessingService;
    private DashboardTmApplications&m\MockInterface $mockDashboardTmApplicationsDataMapper;
    private TableFactory&m\MockInterface $mockTableFactory;


    #[\Override]
    public function setUp(): void
    {
        $this->sut = m::mock(\Olcs\Controller\DashboardController::class)
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();

        $this->mockDashboardProcessingService = m::mock(DashboardProcessingService::class);
        $this->mockDashboardTmApplicationsDataMapper = m::mock(DashboardTmApplications::class);
        $this->mockTableFactory = m::mock(TableFactory::class);

        $reflectionClass = new ReflectionClass(\Olcs\Controller\DashboardController::class);
        $reflectionProperty = $reflectionClass->getProperty('dashboardProcessingService');
        $reflectionProperty->setValue($this->sut, $this->mockDashboardProcessingService);

        $reflectionProperty = $reflectionClass->getProperty('dashboardTmApplicationsDataMapper');
        $reflectionProperty->setValue($this->sut, $this->mockDashboardTmApplicationsDataMapper);

        $reflectionProperty = $reflectionClass->getProperty('tableFactory');
        $reflectionProperty->setValue($this->sut, $this->mockTableFactory);
    }

    /**
     * @return \Iterator<(int | string), array<bool>>
     *
     * @psalm-return list{list{true, true, true}, list{true, false, true}, list{false, true, false}, list{false, false, true}}
     */
    public static function dataProviderCorrectDashboardShown(): \Iterator
    {
        yield [true, true, true];
        yield [true, false, true];
        yield [false, true, false];
        yield [false, false, true];
    }

    /**
     *
     * @param bool $permissionSelfserveLva
     * @param bool $permissionSelfserveTmDashboard
     * @param bool $standardView
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dataProviderCorrectDashboardShown')]
    public function testCorrectDashboardShown(bool $permissionSelfserveLva, bool $permissionSelfserveTmDashboard, bool $standardView): void
    {
        $this->sut->shouldAllowMockingMethod('isGranted')->shouldReceive('isGranted')
            ->with(RefData::PERMISSION_SELFSERVE_LVA)
            ->andReturn($permissionSelfserveLva);
        $this->sut->shouldAllowMockingMethod('isGranted')->expects('isGranted')
            ->with(RefData::PERMISSION_SELFSERVE_TM_DASHBOARD)
            ->andReturn($permissionSelfserveTmDashboard);

        if ($standardView) {
            $this->sut->shouldReceive('transportManagerDashboardView')->never();
            $this->sut->shouldReceive('standardDashboardView')->withNoArgs()->once()->andReturnNull();
        } else {
            $this->sut->shouldReceive('transportManagerDashboardView')->once()->with()->andReturnNull();
            $this->sut->shouldReceive('standardDashboardView')->never();
        }

        $this->sut->indexAction();
    }

    public function testDashboardStandard(): void
    {
        $organisationId = 45;

        $this->sut->shouldAllowMockingMethod('isGranted')->shouldReceive('isGranted')
            ->with(RefData::PERMISSION_SELFSERVE_TM_DASHBOARD)
            ->once()
            ->andReturn(true);
        $this->sut->shouldAllowMockingMethod('isGranted')->shouldReceive('isGranted')
            ->with(RefData::PERMISSION_SELFSERVE_LVA)
            ->once()
            ->andReturn(true);
        $this->sut->expects('getCurrentOrganisationId')
            ->with()
            ->andReturn($organisationId);

        $dashboardData = [
            'licences' => [],
            'applications' => [],
            'variations' => [],
        ];
        $this->expectQuery(
            DashboardQry::class,
            ['id' => $organisationId],
            [
                'id' => $organisationId,
                'dashboard' => $dashboardData,
            ]
        );

        $this->mockDashboardProcessingService->shouldReceive('getTables')
            ->with($dashboardData)
            ->once()
            ->andReturn(['applications' => ['apps'], 'variations' => ['vars'], 'licences' => ['lics']]);

        $dashboardDataResponse = m::mock(QueryResponse::class);

        $reportToggleResponse = m::mock(QueryResponse::class);
        $reportToggleResponse->expects('getResult')->withNoArgs()->andReturn(['isEnabled' => 1]);

        $this->sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')
                 ->andReturn($reportToggleResponse);

        $view = $this->sut->indexAction();

        $this->assertInstanceOf(\Laminas\View\Model\ViewModel::class, $view);
        $this->assertSame('dashboard', $view->getTemplate());
        $this->assertSame(['apps'], $view->getVariable('applications'));
        $this->assertSame(['vars'], $view->getVariable('variations'));
        $this->assertSame(['lics'], $view->getVariable('licences'));
    }

    public function testDashboardTransportManager(): void
    {
        $this->sut->shouldAllowMockingMethod('isGranted')->shouldReceive('isGranted')
            ->with(RefData::PERMISSION_SELFSERVE_TM_DASHBOARD)
            ->once()
            ->andReturn(true);
        $this->sut->shouldAllowMockingMethod('isGranted')->shouldReceive('isGranted')
            ->with(RefData::PERMISSION_SELFSERVE_LVA)
            ->once()
            ->andReturn(false);

        $mockResult = m::mock();

        $currentUser = m::mock();
        $this->sut->shouldAllowMockingMethod('currentUser')->expects('currentUser')->withNoArgs()->andReturn($currentUser);
        $currentUser->shouldReceive('getUserData')->with()->once()->andReturn(['id' => 77]);
        $this->sut->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')->once()->andReturn($mockResult);

        $mockResult->shouldReceive('getResult')->with()->once()->andReturn(['results' => ['service data']]);

        $placeholder = m::mock(Placeholder::class);
        $placeholder->shouldReceive('setPlaceholder')
            ->with('pageTitle', 'dashboard.tm.title')
            ->once()
            ->andReturnNull();
        $this->sut->shouldAllowMockingMethod('placeholder')->expects('placeholder')->withNoArgs()->andReturn($placeholder);

        $this->mockDashboardTmApplicationsDataMapper->shouldReceive('map')
            ->with(['service data'])
            ->once()
            ->andReturn(['mapped data']);

        $this->mockTableFactory->shouldReceive('buildTable')
            ->with('dashboard-tm-applications', ['mapped data'])
            ->once()
            ->andReturn('TABLE');

        $view = $this->sut->indexAction();

        $this->assertInstanceOf(\Laminas\View\Model\ViewModel::class, $view);
        $this->assertSame('dashboard-tm', $view->getTemplate());
        $this->assertSame('TABLE', $view->getVariable('applicationsTable'));
    }
}
