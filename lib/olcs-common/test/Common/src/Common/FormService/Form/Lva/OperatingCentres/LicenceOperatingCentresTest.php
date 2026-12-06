<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva\OperatingCentres;

use Common\Form\Elements\Types\Table;
use Common\Form\Elements\Validators\TableRequiredValidator;
use Common\Form\Form;
use Common\FormService\Form\Lva\Licence;
use Common\FormService\Form\Lva\OperatingCentres\LicenceOperatingCentres;
use Common\FormService\FormServiceManager;
use Common\Service\Helper\TranslationHelperService;
use Common\Service\Table\TableBuilder;
use Common\Service\Table\TableFactory;
use Laminas\InputFilter\Input;
use Laminas\InputFilter\InputFilter;
use Laminas\Validator\ValidatorChain;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Form\Element;
use Laminas\Form\Fieldset;
use Common\Service\Helper\FormHelperService;
use Common\RefData;
use LmcRbacMvc\Service\AuthorizationService;

final class LicenceOperatingCentresTest extends MockeryTestCase
{
    protected $form;

    /**
     * @var LicenceOperatingCentres
     */
    protected $sut;

    protected $mockFormHelper;

    protected $tableBuilder;

    protected $translator;

    #[\Override]
    protected function setUp(): void
    {
        $this->tableBuilder = m::mock(TableFactory::class);
        $authService = m::mock(AuthorizationService::class);
        $this->translator = m::mock(TranslationHelperService::class);

        $fsm = m::mock(FormServiceManager::class)->makePartial();

        $validators = [
            0 => [
                'instance' => m::mock(TableRequiredValidator::class),
            ],
        ];

        $validatorChain = m::mock(ValidatorChain::class);
        $validatorChain->expects('getValidators')->withNoArgs()->andReturn($validators);
        $rowsInput = m::mock(Input::class);
        $rowsInput->expects('getValidatorChain')->withNoArgs()->andReturn($validatorChain);

        $tableElement = m::mock(Table::class);
        $tableElement->expects('get')->with('rows')->andReturn($rowsInput);

        $inputFilter = m::mock(InputFilter::class);
        $inputFilter->expects('get')->with('table')->andReturn($tableElement);

        $this->form = m::mock(Form::class);
        $this->form->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);

        $lvaLicence = m::mock(Licence::class);
        $lvaLicence->expects('alterForm')
            ->with($this->form)
            ->andReturnNull();

        $fsm->setService('lva-licence', $lvaLicence);

        $this->mockFormHelper = m::mock(FormHelperService::class);
        $this->mockFormHelper->shouldReceive('createForm')
            ->once()
            ->with('Lva\OperatingCentres')
            ->andReturn($this->form);

        $this->sut = new LicenceOperatingCentres($this->mockFormHelper, $authService, $this->tableBuilder, $fsm);
    }

    public function testGetForm(): void
    {
        $params = [
            'operatingCentres' => [],
            'canHaveSchedule41' => false,
            'canHaveCommunityLicences' => true,
            'isPsv' => false,
            'licence' => [
                'totAuthHgvVehicles' => 11,
                'totAuthLgvVehicles' => 10,
                'totAuthTrailers' => 12
            ],
            'licenceType' => ['id' => RefData::LICENCE_TYPE_STANDARD_INTERNATIONAL],
            'vehicleType' => ['id' => RefData::APP_VEHICLE_TYPE_MIXED],
            'totAuthLgvVehicles' => 0,
        ];

        $this->mockPopulateFormTable([]);

        $this->mockFormHelper->shouldReceive('getValidator->setMessage')
            ->with('OperatingCentreNoOfOperatingCentres.required', 'required');

        $this->mockFormHelper->shouldReceive('remove')
            ->once()
            ->with($this->form, 'dataTrafficArea')
            ->andReturnNull();

        $data = m::mock(Form::class);
        $data->shouldReceive('has')
            ->with('totCommunityLicencesFieldset')->once()
            ->andReturn(true);

        $lockedElement = m::mock(Element::class);

        $data->expects('get')
            ->with('totCommunityLicencesFieldset')
            ->andReturn(
                m::mock(Fieldset::class)
                    ->expects('get')
                    ->with('totCommunityLicences')
                    ->andReturn(
                        $lockedElement
                    )
                    ->getMock()
            );

        $this->mockFormHelper->shouldReceive('lockElement')
            ->with($lockedElement, 'community-licence-changes-contact-office')
            ->once()
            ->andReturnNull();

        $this->form->shouldReceive('get')
            ->with('data')->twice()
            ->andReturn($data);

        $this->mockFormHelper->expects('disableElement')
            ->with($this->form, 'data->totCommunityLicencesFieldset->totCommunityLicences')
            ->andReturnNull();

        $form = $this->sut->getForm($params);
        $this->assertSame($this->form, $form);
    }

    protected function mockPopulateFormTable(array $data): Table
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
