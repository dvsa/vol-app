<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva\OperatingCentres;

use Common\Form\Elements\Types\Table;
use Common\Form\Elements\Validators\TableRequiredValidator;
use Common\FormService\Form\Lva\OperatingCentres\VariationOperatingCentres;
use Common\FormService\FormServiceManager;
use Common\FormService\Form\Lva\Variation as VariationFormService;
use Common\Service\Helper\TranslationHelperService;
use Common\Service\Table\TableBuilder;
use Common\Service\Table\TableFactory;
use Laminas\Form\ElementInterface;
use Laminas\InputFilter\Input;
use Laminas\InputFilter\InputFilter;
use Laminas\Validator\ValidatorChain;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Form\Fieldset;
use Laminas\Form\Form;
use Common\Service\Helper\FormHelperService;
use Common\RefData;
use LmcRbacMvc\Service\AuthorizationService;

final class VariationOperatingCentresTest extends MockeryTestCase
{
    private Form&m\MockInterface $form;

    private VariationOperatingCentres $sut;

    private FormHelperService&m\MockInterface $mockFormHelper;

    private TableFactory&m\MockInterface $tableBuilder;

    private TranslationHelperService&m\MockInterface $translator;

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
        $tableElement->shouldAllowMockingMethod('get')->expects('get')->with('rows')->andReturn($rowsInput);

        $inputFilter = m::mock(InputFilter::class);
        $inputFilter->expects('get')->with('table')->andReturn($tableElement);

        $this->form = m::mock(Form::class);
        $this->form->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);

        $lvaVariation = m::mock(VariationFormService::class);
        $lvaVariation->shouldReceive('alterForm')
            ->once()
            ->with($this->form)
            ->andReturnNull();

        $fsm->setService('lva-variation', $lvaVariation);

        $this->mockFormHelper = m::mock(FormHelperService::class);
        $this->mockFormHelper->shouldReceive('createForm')
            ->once()
            ->with('Lva\OperatingCentres')
            ->andReturn($this->form);

        $this->sut = new VariationOperatingCentres($this->mockFormHelper, $authService, $this->tableBuilder, $fsm, $this->translator);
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

        $this->mockFormHelper->shouldReceive('remove')
            ->once()
            ->with($this->form, 'dataTrafficArea')
            ->andReturnNull();

        $this->translator->expects('translateReplace')
            ->with('current-authorisation-hint', [10])
            ->andReturn('current-authorisation-hint-10')
            ->shouldReceive('translateReplace')
            ->with('current-authorisation-hint', [11])->once()
            ->andReturn('current-authorisation-hint-11')
            ->shouldReceive('translateReplace')
            ->with('current-authorisation-hint', [12])->once()
            ->andReturn('current-authorisation-hint-12');

        $data = m::mock(ElementInterface::class);
        $data->shouldAllowMockingMethod('has')->expects('has')
            ->with('totAuthLgvVehiclesFieldset')
            ->andReturn(true)
            ->getMock()->shouldAllowMockingMethod('has')->shouldReceive('has')
            ->with('totAuthHgvVehiclesFieldset')->once()
            ->andReturn(true)
            ->getMock()->shouldAllowMockingMethod('has')->shouldReceive('has')
            ->with('totAuthTrailersFieldset')->once()
            ->andReturn(true)
            ->getMock()->shouldAllowMockingMethod('has')->shouldReceive('has')
            ->with('totCommunityLicencesFieldset')->once()
            ->andReturn(true)
            ->getMock()->shouldAllowMockingMethod('get')->shouldReceive('get')
            ->with('totAuthLgvVehiclesFieldset')->once()
            ->andReturn(
                m::mock()
                    ->expects('get')
                    ->with('totAuthLgvVehicles')
                    ->andReturn(
                        m::mock()->expects('setOption')->with('hint-below', 'current-authorisation-hint-10')
                            ->andReturnNull()->getMock()
                    )
                    ->getMock()
            )
            ->getMock()->shouldAllowMockingMethod('get')->shouldReceive('get')
            ->with('totAuthHgvVehiclesFieldset')->once()
            ->andReturn(
                m::mock()
                    ->expects('get')
                    ->with('totAuthHgvVehicles')
                    ->andReturn(
                        m::mock()->expects('setOption')->with('hint-below', 'current-authorisation-hint-11')
                            ->andReturnNull()->getMock()
                    )
                    ->getMock()
            )
            ->getMock()->shouldAllowMockingMethod('get')->shouldReceive('get')
            ->with('totAuthTrailersFieldset')->once()
            ->andReturn(
                m::mock()
                    ->expects('get')
                    ->with('totAuthTrailers')
                    ->andReturn(
                        m::mock()->expects('setOption')->with('hint-below', 'current-authorisation-hint-12')
                            ->andReturnNull()->getMock()
                    )
                    ->getMock()
            );

        $this->form->shouldReceive('get')
            ->with('data')->times(7)
            ->andReturn($data);

        $this->mockFormHelper->expects('disableElement')
            ->with($this->form, 'data->totCommunityLicencesFieldset->totCommunityLicences')
            ->andReturnNull();

        $form = $this->sut->getForm($params);
        $this->assertSame($this->form, $form);
    }

    private function mockPopulateFormTable(array $data): Table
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
            ->with('lva-variation-operating-centres', $data, [])
            ->andReturn($table);

        $this->mockFormHelper->expects('populateFormTable')
            ->with($fieldset, $table)
            ->andReturnNull();

        return $tableElement;
    }
}
