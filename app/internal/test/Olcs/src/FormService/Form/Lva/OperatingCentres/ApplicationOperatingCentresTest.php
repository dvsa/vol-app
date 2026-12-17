<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva\OperatingCentres;

use Laminas\Form\ElementInterface;
use Laminas\ServiceManager\ServiceLocatorInterface;
use Olcs\FormService\Form\Lva\OperatingCentres\ApplicationOperatingCentres;
use Common\Form\Elements\Types\Table;
use Common\FormService\FormServiceManager;
use Common\Service\Table\TableBuilder;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Form\Fieldset;
use Laminas\Form\Form;
use Common\Service\Helper\FormHelperService;
use Common\RefData;

/**
 * Application Operating Centres Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ApplicationOperatingCentresTest extends MockeryTestCase
{
    protected $form;

    /**
     * @var ApplicationOperatingCentres
     */
    protected $sut;

    protected $mockFormHelper;

    protected $tableBuilder;

    #[\Override]
    public function setUp(): void
    {
        $this->tableBuilder = m::mock(TableBuilder::class);

        $serviceManager = $this->createStub(ServiceLocatorInterface::class);
        $serviceManager
            ->method('get')
            ->willReturnMap([['Table', $this->tableBuilder]]);

        $fsm = m::mock(FormServiceManager::class)->makePartial();
        $fsm->shouldReceive('getServiceLocator')
            ->andReturn($serviceManager);

        $this->form = m::mock(Form::class);

        $lvaApplication = m::mock(\Common\Form\Form::class);
        $lvaApplication->shouldReceive('alterForm')
            ->once()
            ->with($this->form);

        $fsm->setService('lva-application', $lvaApplication);

        $this->mockFormHelper = m::mock(FormHelperService::class);
        $this->mockFormHelper->shouldReceive('createForm')
            ->once()
            ->with('Lva\OperatingCentres')
            ->andReturn($this->form);

        $this->sut = new ApplicationOperatingCentres($this->mockFormHelper, m::mock(\LmcRbacMvc\Service\AuthorizationService::class), $this->tableBuilder, $fsm);
    }

    public function testGetForm(): void
    {
        $params = [
            'operatingCentres' => [],
            'canHaveSchedule41' => false,
            'canHaveCommunityLicences' => true,
            'isPsv' => false,
            'trafficArea' => null,
            'niFlag' => null,
            'possibleTrafficAreas' => 'POSSIBLE_TRAFFIC_AREAS',
            'possibleEnforcementAreas' => 'POSSIBLE_ENFORCEMENT_AREAS',
            'licenceType' => ['id' => RefData::LICENCE_TYPE_STANDARD_INTERNATIONAL],
            'vehicleType' => ['id' => RefData::APP_VEHICLE_TYPE_MIXED],
            'totAuthLgvVehicles' => 0,
        ];

        $this->mockPopulateFormTable([]);

        $mockTaElement = m::mock(ElementInterface::class);
        $this->form->shouldReceive('get')->with('dataTrafficArea')->once()->andReturn($mockTaElement);

        $mockTaElement->shouldReceive('get->setValueOptions')->with('POSSIBLE_TRAFFIC_AREAS')->once();
        $mockTaElement->shouldReceive('remove')->with('trafficAreaSet')->once();

        $mockTaElement->shouldReceive('get->setValueOptions')->with('POSSIBLE_ENFORCEMENT_AREAS')->once();

        $form = $this->sut->getForm($params);
        $this->assertSame($this->form, $form);
    }

    public function testNorthernIrelandSetTrafficAreaHasNoSupplementaryContent(): void
    {
        $params = [
            'operatingCentres' => [],
            'canHaveSchedule41' => false,
            'canHaveCommunityLicences' => true,
            'isPsv' => false,
            'trafficArea' => ['id' => RefData::NORTHERN_IRELAND_TRAFFIC_AREA_CODE, 'name' => 'Northern Ireland'],
            'niFlag' => 'Y',
            'possibleEnforcementAreas' => ['N' => 'Northern Ireland'],
            'licenceType' => ['id' => RefData::LICENCE_TYPE_STANDARD_INTERNATIONAL],
            'vehicleType' => ['id' => RefData::APP_VEHICLE_TYPE_MIXED],
            'totAuthLgvVehicles' => 0,
        ];
        $this->mockPopulateFormTable([]);

        $trafficAreaSet = m::mock(ElementInterface::class);
        $trafficAreaSet->shouldReceive('setOption')->with('supplementary-content', null)->once();
        $trafficAreaSet->shouldReceive('setValue')->with('Northern Ireland')->once();
        $enforcementArea = m::mock(\Laminas\Form\Element\Select::class);
        $enforcementArea->shouldReceive('setValueOptions')->with(['N' => 'Northern Ireland'])->once();

        $fieldset = m::mock(Fieldset::class);
        $fieldset->shouldReceive('get')->with('trafficAreaSet')->twice()->andReturn($trafficAreaSet);
        $fieldset->shouldReceive('get')->with('enforcementArea')->once()->andReturn($enforcementArea);
        $this->form->shouldReceive('get')->with('dataTrafficArea')->twice()->andReturn($fieldset);
        $this->mockFormHelper->shouldReceive('remove')->with($this->form, 'dataTrafficArea->trafficArea')->once();

        $trafficAreaFilter = m::mock(\Laminas\InputFilter\InputFilter::class);
        $trafficAreaFilter->shouldReceive('getInputs')->once()->andReturn([]);
        $inputFilter = m::mock(\Laminas\InputFilter\InputFilter::class);
        $inputFilter->shouldReceive('get')->with('dataTrafficArea')->once()->andReturn($trafficAreaFilter);
        $this->form->shouldReceive('getInputFilter')->once()->andReturn($inputFilter);

        $this->assertSame($this->form, $this->sut->getForm($params));
    }

    protected function mockPopulateFormTable(mixed $data): m\MockInterface
    {
        $columns = [
            'noOfVehiclesRequired' => [
                'title' => 'vehicles',
            ]
        ];

        $table = m::mock(TableBuilder::class);
        $table->shouldReceive('removeAction')
            ->with('schedule41')
            ->once()
            ->shouldReceive('getColumns')
            ->withNoArgs()
            ->andReturn($columns)
            ->shouldReceive('setColumns')
            ->with(
                [
                    'noOfVehiclesRequired' => [
                        'title' => 'application_operating-centres_authorisation.table.hgvs',
                    ]
                ]
            )
            ->once();

        $tableElement = m::mock(Table::class);
        $tableElement->shouldReceive('getTable')
            ->withNoArgs()
            ->andReturn($table);

        $fieldset = m::mock(Fieldset::class);
        $fieldset->shouldReceive('get')
            ->with('table')
            ->andReturn($tableElement);

        $this->form->shouldReceive('has')
            ->with('table')
            ->andReturnTrue();

        $this->form->shouldReceive('get')
            ->with('table')
            ->andReturn($fieldset);

        $this->tableBuilder->shouldReceive('prepareTable')
            ->with('lva-operating-centres', $data, [])
            ->andReturn($table);

        $this->mockFormHelper->shouldReceive('populateFormTable')
            ->with($fieldset, $table);

        return $tableElement;
    }
}
