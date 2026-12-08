<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva\OperatingCentres;

use Laminas\Form\ElementInterface;
use Laminas\InputFilter\InputFilter;
use Laminas\ServiceManager\ServiceLocatorInterface;
use Laminas\Validator\ValidatorChain;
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
    private Form&m\MockInterface $form;

    private ApplicationOperatingCentres $sut;

    private FormHelperService&m\MockInterface $mockFormHelper;

    private TableBuilder&m\MockInterface $tableBuilder;

    #[\Override]
    public function setUp(): void
    {
        $this->tableBuilder = m::mock(TableBuilder::class);

        $serviceManager = $this->createStub(ServiceLocatorInterface::class);
        $serviceManager
            ->method('get')
            ->willReturnMap([['Table', $this->tableBuilder]]);

        $fsm = m::mock(FormServiceManager::class)->makePartial();

        $this->form = m::mock(Form::class);

        $lvaApplication = m::mock(\Common\Form\Form::class);
        $lvaApplication->shouldAllowMockingMethod('alterForm')->shouldReceive('alterForm')
            ->once()
            ->with($this->form)
            ->andReturnNull();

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

        $validatorChain = m::mock(ValidatorChain::class);
        $validatorChain->expects('attach')->andReturnNull();
        $validatorChain->expects('getValidators')->withNoArgs()->andReturn([]);

        $inputFilter = m::mock(InputFilter::class);
        $inputFilter->shouldReceive('get')->twice()->andReturnSelf();
        $inputFilter->shouldAllowMockingMethod('getValidatorChain')->expects('getValidatorChain')->withNoArgs()->andReturn($validatorChain);

        $this->form->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);

        $get = m::mock();
        $mockTaElement->shouldAllowMockingMethod('get')->shouldReceive('get')->withAnyArgs()->twice()->andReturn($get);
        $get->shouldReceive('setValueOptions')->with('POSSIBLE_TRAFFIC_AREAS')->once()->andReturnNull();
        $mockTaElement->shouldAllowMockingMethod('remove')->shouldReceive('remove')->with('trafficAreaSet')->once()->andReturnNull();

        $get->shouldReceive('setValueOptions')->with('POSSIBLE_ENFORCEMENT_AREAS')->once()->andReturnNull();

        $form = $this->sut->getForm($params);
        $this->assertSame($this->form, $form);
    }

    private function mockPopulateFormTable(mixed $data): m\MockInterface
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
            ->andReturnNull()
            ->shouldReceive('getColumns')
            ->withNoArgs()->once()
            ->andReturn($columns)
            ->shouldReceive('setColumns')
            ->with(
                [
                    'noOfVehiclesRequired' => [
                        'title' => 'application_operating-centres_authorisation.table.hgvs',
                    ]
                ]
            )
            ->once()
            ->andReturnNull();

        $tableElement = m::mock(Table::class);
        $tableElement->expects('getTable')
            ->withNoArgs()
            ->andReturn($table);

        $fieldset = m::mock(Fieldset::class);
        $fieldset->expects('get')
            ->with('table')
            ->andReturn($tableElement);

        $this->form->expects('has')
            ->with('table')
            ->andReturnTrue();

        $this->form->shouldReceive('get')
            ->with('table')->twice()
            ->andReturn($fieldset);

        $this->tableBuilder->expects('prepareTable')
            ->with('lva-operating-centres', $data, [])
            ->andReturn($table);

        $this->mockFormHelper->expects('populateFormTable')
            ->with($fieldset, $table)
            ->andReturnNull();

        return $tableElement;
    }
}
