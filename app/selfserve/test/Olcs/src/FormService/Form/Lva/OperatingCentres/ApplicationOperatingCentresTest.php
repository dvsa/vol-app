<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva\OperatingCentres;

use Common\Form\Elements\Validators\TableRequiredValidator;
use Common\Service\Table\TableFactory;
use Laminas\Form\ElementInterface;
use Laminas\InputFilter\InputFilterInterface;
use Laminas\InputFilter\InputInterface;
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
use OlcsTest\FormService\Form\Lva\Traits\ButtonsAlterations;
use Common\RefData;
use LmcRbacMvc\Service\AuthorizationService;

final class ApplicationOperatingCentresTest extends MockeryTestCase
{
    use ButtonsAlterations;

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

        $this->form = m::mock(Form::class);

        $lvaApplication = m::mock(Form::class);
        $lvaApplication->shouldReceive('alterForm')
            ->once()
            ->with($this->form)
            ->andReturnNull();

        $fsm = m::mock(FormServiceManager::class);

        $fsm->expects('get')
            ->with('lva-application')
            ->andReturn($lvaApplication);

        $this->mockFormHelper = m::mock(FormHelperService::class);
        $this->mockFormHelper->shouldReceive('createForm')
            ->once()
            ->with('Lva\OperatingCentres')
            ->andReturn($this->form);

        $authService = m::mock(AuthorizationService::class);
        $this->tableBuilder = m::mock(TableFactory::class);

        $this->sut = new ApplicationOperatingCentres($this->mockFormHelper, $authService, $this->tableBuilder, $fsm);
    }

    public function testGetForm(): void
    {
        $params = [
            'operatingCentres' => [],
            'canHaveSchedule41' => false,
            'canHaveCommunityLicences' => true,
            'isPsv' => false,
            'licenceType' => ['id' => RefData::LICENCE_TYPE_STANDARD_INTERNATIONAL],
            'vehicleType' => ['id' => RefData::APP_VEHICLE_TYPE_MIXED],
            'totAuthLgvVehicles' => 0,
        ];

        $tableElement = $this->mockPopulateFormTable([]);

        $this->mockFormHelper->shouldReceive('getValidator->setMessage')
            ->with('OperatingCentreNoOfOperatingCentres.required', 'required');

        $this->mockFormHelper->shouldReceive('remove')
            ->once()
            ->with($this->form, 'dataTrafficArea')
            ->andReturnNull();

        $tableElement->shouldReceive('get->getTable->removeColumn')
            ->with('noOfComplaints');

        $totCommunityLicences = m::mock(ElementInterface::class);

        $data = m::mock(ElementInterface::class);
        $data->expects('has')
            ->with('totCommunityLicencesFieldset')
            ->andReturn(true)
            ->shouldReceive('get')
            ->with('totCommunityLicencesFieldset')->once()
            ->andReturn(m::mock(ElementInterface::class)->expects('get')->with('totCommunityLicences')->andReturn($totCommunityLicences)->getMock());

        $this->form->shouldReceive('get')
            ->with('data')->twice()
            ->andReturn($data);

        $this->mockFormHelper->shouldReceive('alterElementLabel')
            ->once()
            ->with($totCommunityLicences, '-external-app', FormHelperService::ALTER_LABEL_APPEND)
            ->andReturnNull();

        $this->form->expects('has')
            ->with('dataTrafficArea')
            ->andReturn(true);

        $this->form->expects('get')
            ->with('dataTrafficArea')
            ->andReturn(
                m::mock(ElementInterface::class)
                ->expects('remove')
                ->with('enforcementArea')
                ->andReturnNull()
                ->getMock()
            );

        $rowsInput = m::mock(InputInterface::class);
        $validatorChain = m::mock(ValidatorChain::class);
        $rowsInput->shouldReceive('getValidatorChain')->withNoArgs()->twice()->andReturn($validatorChain);

        // Simulate the getValidators method to return an array without the TableRequiredValidator initially
        $validatorChain->expects('getValidators')->withNoArgs()->andReturn([]);

        // Expect the attach method to be called with TableRequiredValidator
        $validatorChain->shouldReceive('attach')->with(m::type(TableRequiredValidator::class))->twice()
            ->andReturnNull();

        // Mock the 'table' input filter to return the mocked 'rows' input
        $tableInputFilter = m::mock(InputFilterInterface::class);
        $tableInputFilter->shouldReceive('get')->with('rows')->twice()->andReturn($rowsInput);

        // Mock the main form's input filter to return the mocked 'table' input filter
        $formInputFilter = m::mock(InputFilterInterface::class);
        $formInputFilter->shouldReceive('get')->with('table')->twice()->andReturn($tableInputFilter);

        // Attach this input filter to the form
        $this->form->shouldReceive('getInputFilter')->withNoArgs()->twice()->andReturn($formInputFilter);

        $this->mockAlterButtons($this->form, $this->mockFormHelper);

        $form = $this->sut->getForm($params);
        $this->assertSame($this->form, $form);
    }

    protected function mockPopulateFormTable(array $data): m\LegacyMockInterface
    {
        $columns = [
            'noOfVehiclesRequired' => [
                'title' => 'vehicles',
            ]
        ];

        $table = m::mock(TableBuilder::class);
        $table->shouldReceive('removeColumn')
            ->with('noOfComplaints')
            ->once()
            ->andReturnNull()
            ->shouldReceive('removeAction')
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
        $tableElement->shouldReceive('getTable')
            ->withNoArgs()->twice()
            ->andReturn($table);

        $fieldset = m::mock(Fieldset::class);
        $fieldset->shouldReceive('get')
            ->with('table')->twice()
            ->andReturn($tableElement);

        $this->form->shouldReceive('has')
            ->with('table')->twice()
            ->andReturnTrue();

        $this->form->shouldReceive('get')
            ->with('table')->times(3)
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
