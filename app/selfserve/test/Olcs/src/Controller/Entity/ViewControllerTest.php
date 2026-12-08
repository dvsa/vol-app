<?php

declare(strict_types=1);

namespace OlcsTest\Controller;

use Common\RefData;
use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Table\TableBuilder;
use Common\Service\Table\TableFactory;
use Dvsa\Olcs\Utils\Translation\NiTextTranslation;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Controller\Entity\ViewController;
use OlcsTest\TestHelpers\ControllerPluginManagerHelper;
use Laminas\View\Model\ViewModel;
use LmcRbacMvc\Mvc\Controller\Plugin\IsGranted;
use Common\Controller\Plugin\HandleQuery;
use Common\Service\Cqrs\Response;
use Dvsa\Olcs\Transfer\Query\Search\Licence as SearchLicence;

/**
 * Entity View Controller Test
 *
 * @author Shaun Lizzio <shaun@lizzio.co.uk>
 */
final class ViewControllerTest extends MockeryTestCase
{
    public $mockTable;
    /** @var  ViewController|m\MockInterface */
    private $sut;
    /** @var  \Laminas\Mvc\Controller\PluginManager|m\MockInterface */
    private $mockPluginManager;
    /** @var  m\MockInterface */
    private $mockIsGrantedPlgn;

    #[\Override]
    public function setUp(): void
    {
        //  mock plugins
        $this->mockPluginManager = new ControllerPluginManagerHelper()->getMockPluginManager(
            [
                'handleQuery' => HandleQuery::class,
                'url' => 'Url',
                'params' => 'Params',
            ]
        );

        $urlPlugin = $this->mockPluginManager->get('url');
        $urlPlugin->expects('fromRoute')->with('search')->andReturn('foo');

        $this->mockIsGrantedPlgn = m::mock(IsGranted::class);
        $this->mockPluginManager
            ->shouldReceive('get')
            ->with('isGranted', null)
            ->andReturn($this->mockIsGrantedPlgn);

        //  instance of tested class
        $mockNiUtil = m::mock(NiTextTranslation::class);
        $mockAuth = m::mock(\LmcRbacMvc\Service\AuthorizationService::class);
        $mockFlash = m::mock(FlashMessengerHelperService::class);
        $this->mockTable = m::mock(TableFactory::class);
        $this->sut = new ViewController(
            $mockNiUtil,
            $mockAuth,
            $mockFlash,
            $this->mockTable
        );

        $this->sut->setPluginManager($this->mockPluginManager);
    }

    #[\Override]
    public function tearDown(): void
    {
        m::close();
    }

    /**
     * Tests index details action for licence entity Non Partner, mixed with lgv
     */
    public function testIndexActionNonPartnerMixedWithLgv(): void
    {
        $entity = 'licence';
        $entityId = 7;

        $mockResult = [
            'organisation' => [
                'name' => 'MYCOMPANY',
                'companyOrLlpNo' => '12345'
            ],
            'licNo' => 'OB12345',
            'otherLicences' => [],
            'transportManagers' => [],
            'operatingCentres' => [],
            'status' => ['id' => 'foo'],
            'vehicleType' => ['id' => RefData::APP_VEHICLE_TYPE_MIXED],
            'totAuthLgvVehicles' => 0,
        ];

        //  mock plugins
        $response = m::mock(Response::class);
        $response->expects('isClientError')->withNoArgs()->andReturn(false);
        $response->expects('isServerError')->withNoArgs()->andReturn(false);
        $response->expects('isOk')->withNoArgs()->andReturn(true);
        $response->expects('getResult')->withNoArgs()->andReturn($mockResult);
        $mockQueryHandler = $this->mockPluginManager->get('handleQuery');
        $mockQueryHandler->expects('__invoke')
            ->with(m::on(fn (SearchLicence $query): bool => $query->getId() === $entityId))
            ->andReturn($response);

        $mockParams = $this->mockPluginManager->get('params');
        $mockParams->expects('fromRoute')->with('entity')->andReturn($entity);
        $mockParams->expects('fromRoute')->with('entityId')->andReturn($entityId);

        //  mock table
        $this->mockTable->expects('buildTable')
            ->with('entity-view-related-operator-licences', $mockResult['otherLicences'])
            ->andReturn('otherLicencesTableResult');

        $this->mockTable->expects('buildTable')
            ->with('entity-view-transport-managers', $mockResult['transportManagers'])
            ->andReturn('transportManagersTableResult');

        $operatingCentresColumns = [
            'noOfVehiclesRequired' => [
                'title' => [
                    'translation-key-vehicles',
                ]
            ]
        ];

        $expectedUpdatedOperatingCentresColumns = [
            'noOfVehiclesRequired' => [
                'title' => [
                    'translation-key-hgvs',
                ]
            ]
        ];

        $mockOperatingCentresTableBuilder = m::mock(TableBuilder::class);
        $mockOperatingCentresTableBuilder->expects('getColumns')
            ->withNoArgs()
            ->andReturn($operatingCentresColumns);
        $mockOperatingCentresTableBuilder->shouldReceive('setColumns')
            ->with($expectedUpdatedOperatingCentresColumns)
            ->once()
            ->andReturnNull();

        $this->mockTable->expects('buildTable')
            ->with('entity-view-operating-centres-anonymous', $mockResult['operatingCentres'], [], false)
            ->andReturn($mockOperatingCentresTableBuilder);

        $this->mockTable->expects('buildTable')
            ->with('entity-view-oppositions-anonymous', $mockResult['operatingCentres'])
            ->andReturn('operatingCentresTableResult2');

        //  mock permissions
        $this->mockIsGrantedPlgn->shouldReceive('__invoke')
            ->with(\Hamcrest\Matchers::anyOf([RefData::PERMISSION_SELFSERVE_PARTNER_ADMIN, RefData::PERMISSION_SELFSERVE_PARTNER_USER]))->twice()
            ->andReturn(false);

        //  call & check
        /** @var ViewModel $result */
        $result = $this->sut->detailsAction();
        $children = $result->getChildren();

        $content = reset($children);

        $this->assertInstanceOf(ViewModel::class, $result);
        $this->assertInstanceOf(ViewModel::class, $content);

        $this->assertEquals('MYCOMPANY', $result->pageTitle);
        $this->assertEquals('OB12345', $result->pageSubtitle);
        $this->assertEquals(ViewController::USER_TYPE_ANONYMOUS, $result->userType);
        $this->assertEquals('otherLicencesTableResult', $content->relatedOperatorLicencesTable);
        $this->assertEquals('transportManagersTableResult', $content->transportManagerTable);
        $this->assertEquals($content->operatingCentresTable, $mockOperatingCentresTableBuilder);
    }

    /**
     * Tests index details action for licence entity Non Partner, mixed without lgv
     */
    public function testIndexActionNonPartnerMixedWithoutLgv(): void
    {
        $entity = 'licence';
        $entityId = 7;

        $mockResult = [
            'organisation' => [
                'name' => 'MYCOMPANY',
                'companyOrLlpNo' => '12345'
            ],
            'licNo' => 'OB12345',
            'otherLicences' => [],
            'transportManagers' => [],
            'operatingCentres' => [],
            'status' => ['id' => 'foo'],
            'vehicleType' => ['id' => RefData::APP_VEHICLE_TYPE_MIXED],
            'totAuthLgvVehicles' => null,
        ];

        //  mock plugins
        $response = m::mock(Response::class);
        $response->expects('isClientError')->withNoArgs()->andReturn(false);
        $response->expects('isServerError')->withNoArgs()->andReturn(false);
        $response->expects('isOk')->withNoArgs()->andReturn(true);
        $response->expects('getResult')->withNoArgs()->andReturn($mockResult);
        $mockQueryHandler = $this->mockPluginManager->get('handleQuery');
        $mockQueryHandler->expects('__invoke')
            ->with(m::on(fn (SearchLicence $query): bool => $query->getId() === $entityId))
            ->andReturn($response);

        $mockParams = $this->mockPluginManager->get('params');
        $mockParams->expects('fromRoute')->with('entity')->andReturn($entity);
        $mockParams->expects('fromRoute')->with('entityId')->andReturn($entityId);

        //  mock table

        $this->mockTable->expects('buildTable')
            ->with('entity-view-related-operator-licences', $mockResult['otherLicences'])
            ->andReturn('otherLicencesTableResult');

        $this->mockTable->expects('buildTable')
            ->with('entity-view-transport-managers', $mockResult['transportManagers'])
            ->andReturn('transportManagersTableResult');

        $mockOperatingCentresTableBuilder = m::mock(TableBuilder::class);

        $this->mockTable->expects('buildTable')
            ->with('entity-view-operating-centres-anonymous', $mockResult['operatingCentres'], [], false)
            ->andReturn($mockOperatingCentresTableBuilder);

        $this->mockTable->expects('buildTable')
            ->with('entity-view-oppositions-anonymous', $mockResult['operatingCentres'])
            ->andReturn('operatingCentresTableResult2');

        //  mock permissions
        $this->mockIsGrantedPlgn->shouldReceive('__invoke')
            ->with(\Hamcrest\Matchers::anyOf([RefData::PERMISSION_SELFSERVE_PARTNER_ADMIN, RefData::PERMISSION_SELFSERVE_PARTNER_USER]))->twice()
            ->andReturn(false);

        //  call & check
        /** @var ViewModel $result */
        $result = $this->sut->detailsAction();
        $children = $result->getChildren();

        $content = reset($children);

        $this->assertInstanceOf(ViewModel::class, $result);
        $this->assertInstanceOf(ViewModel::class, $content);

        $this->assertEquals('MYCOMPANY', $result->pageTitle);
        $this->assertEquals('OB12345', $result->pageSubtitle);
        $this->assertEquals(ViewController::USER_TYPE_ANONYMOUS, $result->userType);
        $this->assertEquals('otherLicencesTableResult', $content->relatedOperatorLicencesTable);
        $this->assertEquals('transportManagersTableResult', $content->transportManagerTable);
        $this->assertEquals($content->operatingCentresTable, $mockOperatingCentresTableBuilder);
    }

    /**
     * Tests index details action for licence entity for Partner, mixed with lgv
     */
    public function testIndexActionPartnerMixedWithLgv(): void
    {
        $entity = 'licence';
        $entityId = 7;

        $mockResult = [
            'organisation' => [
                'name' => 'MYCOMPANY',
                'companyOrLlpNo' => '12345'
            ],
            'licNo' => 'OB12345',
            'otherLicences' => [],
            'transportManagers' => [],
            'operatingCentres' => [],
            'vehicles' => [],
            'currentApplications' => [],
            'conditionUndertakings' => [],
            'applications' => [],
            'status' => ['id' => 'foo'],
            'vehicleType' => ['id' => RefData::APP_VEHICLE_TYPE_MIXED],
            'totAuthLgvVehicles' => 0,
        ];

        //  mock plugins
        $response = m::mock(Response::class);
        $response->expects('isClientError')->withNoArgs()->andReturn(false);
        $response->expects('isServerError')->withNoArgs()->andReturn(false);
        $response->expects('isOk')->withNoArgs()->andReturn(true);
        $response->expects('getResult')->withNoArgs()->andReturn($mockResult);
        $mockQueryHandler = $this->mockPluginManager->get('handleQuery');
        $mockQueryHandler->expects('__invoke')
            ->with(m::on(fn (SearchLicence $query): bool => $query->getId() === $entityId))
            ->andReturn($response);

        $mockParams = $this->mockPluginManager->get('params');
        $mockParams->expects('fromRoute')->with('entity')->andReturn($entity);
        $mockParams->expects('fromRoute')->with('entityId')->andReturn($entityId);

        $this->mockTable->expects('buildTable')
            ->with('entity-view-related-operator-licences', $mockResult['otherLicences'])
            ->andReturn('otherLicencesTableResult');

        $this->mockTable->expects('buildTable')
            ->with('entity-view-transport-managers', $mockResult['transportManagers'])
            ->andReturn('transportManagersTableResult');

        $operatingCentresColumns = [
            'noOfVehiclesRequired' => [
                'title' => [
                    'translation-key-vehicles',
                ]
            ]
        ];

        $expectedUpdatedOperatingCentresColumns = [
            'noOfVehiclesRequired' => [
                'title' => [
                    'translation-key-hgvs',
                ]
            ]
        ];

        $mockOperatingCentresTableBuilder = m::mock(TableBuilder::class);
        $mockOperatingCentresTableBuilder->expects('getColumns')
            ->withNoArgs()
            ->andReturn($operatingCentresColumns);
        $mockOperatingCentresTableBuilder->shouldReceive('setColumns')
            ->with($expectedUpdatedOperatingCentresColumns)
            ->once()
            ->andReturnNull();

        $this->mockTable->expects('buildTable')
            ->with('entity-view-operating-centres-partner', $mockResult['operatingCentres'], [], false)
            ->andReturn($mockOperatingCentresTableBuilder);

        $this->mockTable->expects('buildTable')
            ->with('entity-view-oppositions-partner', $mockResult['operatingCentres'])
            ->andReturn('operatingCentresTableResult2');

        $this->mockTable->expects('buildTable')
            ->with('entity-view-vehicles-partner', $mockResult['vehicles'])
            ->andReturn('vehiclesTableResult');

        $this->mockTable->expects('buildTable')
            ->with('entity-view-current-applications-partner', $mockResult['currentApplications'])
            ->andReturn('currentApplicationsTableResult');

        $this->mockTable->expects('buildTable')
            ->with('entity-view-conditions-undertakings-partner', $mockResult['conditionUndertakings'])
            ->andReturn('conditionsUndertakingsTableResult');

        //  mock permissions
        $this->mockIsGrantedPlgn->expects('__invoke')
            ->with(\Hamcrest\Matchers::anyOf([RefData::PERMISSION_SELFSERVE_PARTNER_ADMIN, RefData::PERMISSION_SELFSERVE_PARTNER_USER]))
            ->andReturn(true);

        //  call & check
        /** @var ViewModel $result */
        $result = $this->sut->detailsAction();
        $children = $result->getChildren();

        $content = reset($children);

        $this->assertInstanceOf(ViewModel::class, $result);
        $this->assertInstanceOf(ViewModel::class, $content);

        $this->assertEquals('MYCOMPANY', $result->pageTitle);
        $this->assertEquals('OB12345', $result->pageSubtitle);
        $this->assertEquals(ViewController::USER_TYPE_PARTNER, $result->userType);
        $this->assertEquals('otherLicencesTableResult', $content->relatedOperatorLicencesTable);
        $this->assertEquals('transportManagersTableResult', $content->transportManagerTable);
        $this->assertEquals($content->operatingCentresTable, $mockOperatingCentresTableBuilder);
        $this->assertEquals('vehiclesTableResult', $content->vehiclesTable);
        $this->assertEquals('currentApplicationsTableResult', $content->currentApplicationsTable);
        $this->assertEquals('conditionsUndertakingsTableResult', $content->conditionsUndertakingsTable);
    }

    /**
     * Tests index details action for licence entity for Partner, mixed without lgv
     */
    public function testIndexActionPartnerMixedWithoutLgv(): void
    {
        $entity = 'licence';
        $entityId = 7;

        $mockResult = [
            'organisation' => [
                'name' => 'MYCOMPANY',
                'companyOrLlpNo' => '12345'
            ],
            'licNo' => 'OB12345',
            'otherLicences' => [],
            'transportManagers' => [],
            'operatingCentres' => [],
            'vehicles' => [],
            'currentApplications' => [],
            'conditionUndertakings' => [],
            'applications' => [],
            'status' => ['id' => 'foo'],
            'vehicleType' => ['id' => RefData::APP_VEHICLE_TYPE_MIXED],
            'totAuthLgvVehicles' => null,
        ];

        //  mock plugins
        $response = m::mock(Response::class);
        $response->expects('isClientError')->withNoArgs()->andReturn(false);
        $response->expects('isServerError')->withNoArgs()->andReturn(false);
        $response->expects('isOk')->withNoArgs()->andReturn(true);
        $response->expects('getResult')->withNoArgs()->andReturn($mockResult);
        $mockQueryHandler = $this->mockPluginManager->get('handleQuery');
        $mockQueryHandler->expects('__invoke')
            ->with(m::on(fn (SearchLicence $query): bool => $query->getId() === $entityId))
            ->andReturn($response);

        $mockParams = $this->mockPluginManager->get('params');
        $mockParams->expects('fromRoute')->with('entity')->andReturn($entity);
        $mockParams->expects('fromRoute')->with('entityId')->andReturn($entityId);

        //  mock table
        $this->mockTable->expects('buildTable')
            ->with('entity-view-related-operator-licences', $mockResult['otherLicences'])
            ->andReturn('otherLicencesTableResult');

        $this->mockTable->expects('buildTable')
            ->with('entity-view-transport-managers', $mockResult['transportManagers'])
            ->andReturn('transportManagersTableResult');

        $mockOperatingCentresTableBuilder = m::mock(TableBuilder::class);

        $this->mockTable->expects('buildTable')
            ->with('entity-view-operating-centres-partner', $mockResult['operatingCentres'], [], false)
            ->andReturn($mockOperatingCentresTableBuilder);

        $this->mockTable->expects('buildTable')
            ->with('entity-view-oppositions-partner', $mockResult['operatingCentres'])
            ->andReturn('operatingCentresTableResult2');

        $this->mockTable->expects('buildTable')
            ->with('entity-view-vehicles-partner', $mockResult['vehicles'])
            ->andReturn('vehiclesTableResult');

        $this->mockTable->expects('buildTable')
            ->with('entity-view-current-applications-partner', $mockResult['currentApplications'])
            ->andReturn('currentApplicationsTableResult');

        $this->mockTable->expects('buildTable')
            ->with('entity-view-conditions-undertakings-partner', $mockResult['conditionUndertakings'])
            ->andReturn('conditionsUndertakingsTableResult');

        //  mock permissions
        $this->mockIsGrantedPlgn->expects('__invoke')
            ->with(\Hamcrest\Matchers::anyOf([RefData::PERMISSION_SELFSERVE_PARTNER_ADMIN, RefData::PERMISSION_SELFSERVE_PARTNER_USER]))
            ->andReturn(true);

        //  call & check
        /** @var ViewModel $result */
        $result = $this->sut->detailsAction();
        $children = $result->getChildren();

        $content = reset($children);

        $this->assertInstanceOf(ViewModel::class, $result);
        $this->assertInstanceOf(ViewModel::class, $content);

        $this->assertEquals('MYCOMPANY', $result->pageTitle);
        $this->assertEquals('OB12345', $result->pageSubtitle);
        $this->assertEquals(ViewController::USER_TYPE_PARTNER, $result->userType);
        $this->assertEquals('otherLicencesTableResult', $content->relatedOperatorLicencesTable);
        $this->assertEquals('transportManagersTableResult', $content->transportManagerTable);
        $this->assertEquals($content->operatingCentresTable, $mockOperatingCentresTableBuilder);
        $this->assertEquals('vehiclesTableResult', $content->vehiclesTable);
        $this->assertEquals('currentApplicationsTableResult', $content->currentApplicationsTable);
        $this->assertEquals('conditionsUndertakingsTableResult', $content->conditionsUndertakingsTable);
    }
}
