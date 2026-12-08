<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva\OperatingCentres;

use Common\Form\Element\DynamicMultiCheckbox;
use Common\Form\Element\DynamicRadio;
use Common\Form\Element\DynamicSelect;
use Common\Form\Elements\Validators\TableRequiredValidator;
use Common\Service\Helper\TranslationHelperService;
use Common\Service\Translator\TranslationLoader;
use Laminas\Form\ElementInterface;
use Laminas\I18n\Translator\LoaderPluginManager;
use Laminas\InputFilter\InputFilterInterface;
use Laminas\InputFilter\InputInterface;
use Laminas\Mvc\Service\ServiceManagerConfig;
use Laminas\ServiceManager\ServiceManager;
use Laminas\Validator\ValidatorChain;
use Olcs\FormService\Form\Lva\OperatingCentres\VariationOperatingCentres;
use Common\FormService\FormServiceManager;
use Common\Service\Table\TableBuilder;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Form\Element;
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

    private m\MockInterface $tableBuilder;

    private TranslationHelperService&m\MockInterface $translator;

    #[\Override]
    public function setUp(): void
    {
        $this->tableBuilder = m::mock();

        $this->translator = m::mock(TranslationHelperService::class);

        $fsm = m::mock(FormServiceManager::class)->makePartial();

        $this->form = m::mock(Form::class);

        $lvaVariation = m::mock(Form::class);
        $lvaVariation->shouldAllowMockingMethod('alterForm')->shouldReceive('alterForm')
            ->once()
            ->with($this->form)
            ->andReturnNull();

        $fsm->setService('lva-variation', $lvaVariation);

        $this->mockFormHelper = m::mock(FormHelperService::class);
        $this->mockFormHelper->shouldReceive('createForm')
            ->once()
            ->with('Lva\OperatingCentres')
            ->andReturn($this->form);

        $this->sut = new VariationOperatingCentres($this->mockFormHelper, m::mock(AuthorizationService::class), $this->tableBuilder, $fsm, $this->translator);
    }

    public function testGetForm(): void
    {
        $params = [
            'operatingCentres' => [],
            'canHaveSchedule41' => true,
            'canHaveCommunityLicences' => true,
            'isPsv' => false,
            'licence' => [
                'totAuthHgvVehicles' => 10,
                'totAuthLgvVehicles' => 11,
                'totAuthTrailers' => 12
            ],
            'licenceType' => ['id' => RefData::LICENCE_TYPE_STANDARD_INTERNATIONAL],
            'vehicleType' => ['id' => RefData::APP_VEHICLE_TYPE_MIXED],
            'totAuthLgvVehicles' => 0,
        ];

        $tableElement = $this->mockPopulateFormTable([]);

        $this->mockFormHelper->shouldReceive('remove')
            ->once()
            ->with($this->form, 'dataTrafficArea')
            ->andReturnNull();

        $this->mockFormHelper->shouldReceive('remove')
            ->once()
            ->with($this->form, 'form-actions->cancel')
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

        $totCommunityLicences = m::mock(Element::class);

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
            ->with('totCommunityLicencesFieldset')->twice()
            ->andReturn(true)
            ->getMock()->shouldAllowMockingMethod('get')->shouldReceive('get')
            ->with('totAuthHgvVehiclesFieldset')->once()
            ->andReturn(
                m::mock()->expects('get')
                    ->with('totAuthHgvVehicles')
                    ->andReturn(
                        m::mock()->expects('setOption')
                        ->with('hint-below', 'current-authorisation-hint-10')
                        ->andReturnNull()
                        ->getMock()
                    )
                    ->getMock()
            )
            ->getMock()->shouldAllowMockingMethod('get')->shouldReceive('get')
            ->with('totAuthLgvVehiclesFieldset')->once()
            ->andReturn(
                m::mock()->expects('get')
                    ->with('totAuthLgvVehicles')
                    ->andReturn(
                        m::mock()->expects('setOption')
                            ->with('hint-below', 'current-authorisation-hint-11')
                            ->andReturnNull()
                            ->getMock()
                    )
                    ->getMock()
            )
            ->getMock()->shouldAllowMockingMethod('get')->shouldReceive('get')
            ->with('totAuthTrailersFieldset')->once()
            ->andReturn(
                m::mock()->expects('get')
                    ->with('totAuthTrailers')
                    ->andReturn(
                        m::mock()
                            ->expects('setOption')
                            ->with('hint-below', 'current-authorisation-hint-12')
                            ->andReturnNull()
                            ->getMock()
                    )
                    ->getMock()
            )
            ->getMock()->shouldAllowMockingMethod('get')->shouldReceive('get')
            ->with('totCommunityLicencesFieldset')->once()
            ->andReturn(
                m::mock()->expects('get')
                    ->with('totCommunityLicences')
                    ->andReturn($totCommunityLicences)
                    ->getMock()
            );

        $this->form->shouldReceive('get')
            ->with('data')->times(9)
            ->andReturn($data);

        $this->mockFormHelper->expects('disableElement')
            ->with($this->form, 'data->totCommunityLicencesFieldset->totCommunityLicences')
            ->andReturnNull();

        $columns = [
            'noOfVehiclesRequired' => [
                'title' => 'unmodified-column-name'
            ]
        ];

        $expectedModifiedColumns = [
            'noOfVehiclesRequired' => [
                'title' => 'application_operating-centres_authorisation.table.hgvs'
            ]
        ];

        $tableBuilder = m::mock(TableBuilder::class);
        $tableBuilder->shouldReceive('removeColumn')
            ->with('noOfComplaints')
            ->once()
            ->andReturnNull();
        $tableBuilder->expects('getColumns')
            ->withNoArgs()
            ->andReturn($columns);
        $tableBuilder->shouldReceive('setColumns')
            ->with($expectedModifiedColumns)
            ->once()
            ->andReturnNull();

        $get = m::mock(ElementInterface::class);
        $tableElement->shouldReceive('get')->with('table')->twice()->andReturn($get);
        $get->shouldAllowMockingMethod('getTable')->shouldReceive('getTable')
            ->withNoArgs()->twice()
            ->andReturn($tableBuilder);

        $this->mockFormHelper->expects('lockElement')
            ->with($totCommunityLicences, 'community-licence-changes-contact-office')
            ->andReturnNull();

        $this->form->expects('has')
            ->with('dataTrafficArea')
            ->andReturn(true);

        $this->form->expects('get')
            ->with('dataTrafficArea')
            ->andReturn(
                m::mock(ElementInterface::class)
                    ->shouldAllowMockingMethod('remove')->expects('remove')
                    ->with('enforcementArea')
                    ->andReturnNull()
                    ->getMock()
            );

        $inputFilterMock = m::mock(InputFilterInterface::class);
        $tableInputMock = m::mock(InputInterface::class);
        $rowsInputMock = m::mock(InputInterface::class);
        $validatorChainMock = m::mock(ValidatorChain::class);

        // Set up the input filter mock to return table input and rows input mocks
        $inputFilterMock->expects('get')->with('table')->andReturn($tableInputMock);
        $tableInputMock->shouldAllowMockingMethod('get')->expects('get')->with('rows')->andReturn($rowsInputMock);

        // Set up the rows input mock to return the validator chain mock
        $rowsInputMock->expects('getValidatorChain')->withNoArgs()->andReturn($validatorChainMock);

        // Mock the behavior of the validator chain
        // For simplicity, assuming no validators are initially present
        $validatorChainMock->expects('getValidators')->withNoArgs()->andReturn([]);

        // Expect the attach method to be called with an instance of TableRequiredValidator
        $validatorChainMock->expects('attach')->with(m::type(TableRequiredValidator::class))->andReturnNull();

        // Mock the form to return the input filter mock
        $this->form->expects('getInputFilter')->withNoArgs()->andReturn($inputFilterMock);

        $form = $this->sut->getForm($params);
        $this->assertSame($this->form, $form);
    }

    private function mockPopulateFormTable(array $data): m\LegacyMockInterface
    {
        $table = m::mock(TableBuilder::class);
        $tableElement = m::mock(Fieldset::class);

        $this->form->shouldReceive('has')
            ->with('table')->twice()
            ->andReturnTrue();

        $this->form->shouldReceive('get')
            ->with('table')->times(3)
            ->andReturn($tableElement);

        $this->tableBuilder->expects('prepareTable')
            ->with('lva-variation-operating-centres', $data, [])
            ->andReturn($table);

        $this->mockFormHelper->expects('populateFormTable')
            ->with($tableElement, $table)
            ->andReturnNull();

        return $tableElement;
    }
}
