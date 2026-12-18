<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva\OperatingCentre;

use Common\FormService\Form\Lva\OperatingCentre\CommonOperatingCentre;
use Laminas\Form\ElementInterface;
use Laminas\Form\Fieldset;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Form\Element;
use Laminas\Form\Form;
use Laminas\Http\Request;
use Common\Service\Helper\FormHelperService;
use Laminas\InputFilter\InputFilterInterface;
use Laminas\Form\FieldsetInterface;
use Laminas\InputFilter\InputInterface;

final class CommonOperatingCentreTest extends MockeryTestCase
{
    private Form&m\MockInterface $form;

    private Request&m\MockInterface $request;

    private CommonOperatingCentre $sut;

    private FormHelperService&m\MockInterface $mockFormHelper;

    #[\Override]
    protected function setUp(): void
    {
        $this->form = m::mock(Form::class);

        $this->request = m::mock(Request::class);

        $this->mockFormHelper = m::mock(FormHelperService::class);
        $this->mockFormHelper->shouldReceive('createFormWithRequest')
            ->once()
            ->with('Lva\OperatingCentre', $this->request)
            ->andReturn($this->form);

        $this->sut = new CommonOperatingCentre($this->mockFormHelper);
    }

    public function testGetForm(): void
    {
        $params = [
            'action' => 'edit',
            'isPsv' => false,
            'canAddAnother' => true,
            'canUpdateAddress' => true,
            'wouldIncreaseRequireAdditionalAdvertisement' => false
        ];

        $this->mockFormHelper->shouldReceive('remove')
            ->never();

        $this->form->expects('get')
            ->with('form-actions')
            ->andReturn(
                m::mock(FieldsetInterface::class)
                ->shouldReceive('remove')
                ->once()
                ->with('addAnother')
                ->andReturnNull()
                ->getMock()
            );

        $this->form->shouldReceive('get')
            ->with('address')
            ->andReturn(
                m::mock(FieldsetInterface::class)
                ->shouldReceive('get')
                ->with('postcode')
                ->andReturn(
                    m::mock(ElementInterface::class)
                    ->shouldReceive('setOption')
                    ->with('shouldEscapeMessages', false)
                    ->once()
                    ->andReturnNull()
                    ->getMock()
                )
                ->once()
                ->getMock()
            )
            ->once()
            ->getMock();

        $inputFilter = m::mock(InputFilterInterface::class);
        $this->form->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);
        $get = m::mock();
        $inputFilter->expects('get')->with('address')->andReturn($get);
        $getMock = m::mock(InputInterface::class);
        $get->expects('get')->with('postcode')->andReturn($getMock);
        $getMock->expects('setRequired')
            ->with(false)
            ->andReturnNull();

        $form = $this->sut->getForm($params, $this->request);
        $this->assertSame($this->form, $form);
    }

    public function testGetFormPsv(): void
    {
        $params = [
            'action' => 'edit',
            'isPsv' => true,
            'canAddAnother' => true,
            'canUpdateAddress' => true,
            'wouldIncreaseRequireAdditionalAdvertisement' => false
        ];

        $permission = m::mock(ElementInterface::class);

        $dataFieldset = m::mock(Fieldset::class);
        $this->form->shouldReceive('get')
            ->once()
            ->with('advertDetails')
            ->andReturn(
                m::mock(Fieldset::class)
                    ->shouldReceive('get')
                    ->once()
                    ->with('permission')
                    ->andReturn(
                        m::mock(Fieldset::class)
                            ->shouldReceive('get')
                            ->with('permission')
                            ->andReturn($permission)
                            ->once()
                            ->getMock()
                    )
                    ->getMock()
            );

        $this->form->shouldReceive('get')
            ->with('data')->once()
            ->andReturn($dataFieldset);

        $this->mockFormHelper->shouldReceive('remove')
            ->once()
            ->with($this->form, 'data->noOfTrailersRequired')
            ->andReturnNull()
            ->shouldReceive('remove')
            ->once()
            ->with($this->form, 'advertisements')
            ->andReturnNull()
            ->shouldReceive('alterElementLabel')
            ->once()
            ->andReturnNull()
            ->shouldReceive('remove')
            ->with($this->form, 'advertDetails->guidance')
            ->once()
            ->andReturnNull()
            ->shouldReceive('alterElementLabel')
            ->once()
            ->with($permission, '-psv', FormHelperService::ALTER_LABEL_APPEND)
            ->andReturnNull();

        $this->form->expects('get')
            ->with('form-actions')
            ->andReturn(
                m::mock(FieldsetInterface::class)
                    ->shouldReceive('remove')
                    ->once()
                    ->with('addAnother')
                    ->andReturnNull()
                    ->getMock()
            );

        $inputFilter = m::mock(InputFilterInterface::class);
        $this->form->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);
        $get = m::mock();
        $inputFilter->expects('get')->with('address')->andReturn($get);
        $getMock = m::mock(InputInterface::class);
        $get->expects('get')->with('postcode')->andReturn($getMock);
        $getMock->expects('setRequired')
            ->with(false)
            ->andReturnNull();

        $this->form->shouldReceive('get')
            ->with('address')
            ->andReturn(
                m::mock(FieldsetInterface::class)
                    ->shouldReceive('get')
                    ->with('postcode')
                    ->andReturn(
                        m::mock(ElementInterface::class)
                            ->shouldReceive('setOption')
                            ->with('shouldEscapeMessages', false)
                            ->once()
                            ->andReturnNull()
                            ->getMock()
                    )
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $form = $this->sut->getForm($params, $this->request);
        $this->assertSame($this->form, $form);
    }

    public function testGetFormAdd(): void
    {
        $params = [
            'action' => 'add',
            'isPsv' => false,
            'canAddAnother' => false,
            'canUpdateAddress' => true,
            'wouldIncreaseRequireAdditionalAdvertisement' => false
        ];

        $this->mockFormHelper->shouldReceive('remove')
            ->never();

        $this->form->shouldReceive('get')
            ->with('form-actions')->twice()
            ->andReturn(
                m::mock(FieldsetInterface::class)
                    ->shouldReceive('has')
                    ->once()
                    ->with('addAnother')
                    ->andReturn(true)
                    ->shouldReceive('remove')
                    ->once()
                    ->with('addAnother')
                    ->andReturnNull()
                    ->getMock()
            );

        $inputFilter = m::mock(InputFilterInterface::class);
        $this->form->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);
        $get = m::mock();
        $inputFilter->expects('get')->with('address')->andReturn($get);
        $getMock = m::mock(InputInterface::class);
        $get->expects('get')->with('postcode')->andReturn($getMock);
        $getMock->expects('setRequired')
            ->with(false)
            ->andReturnNull();

        $this->form->shouldReceive('get')
            ->with('address')
            ->andReturn(
                m::mock(FieldsetInterface::class)
                    ->shouldReceive('get')
                    ->with('postcode')
                    ->andReturn(
                        m::mock(ElementInterface::class)
                            ->shouldReceive('setOption')
                            ->with('shouldEscapeMessages', false)
                            ->once()
                            ->andReturnNull()
                            ->getMock()
                    )
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $form = $this->sut->getForm($params, $this->request);
        $this->assertSame($this->form, $form);
    }

    public function testGetFormCantUpdateAddress(): void
    {
        $params = [
            'action' => 'edit',
            'isPsv' => false,
            'canAddAnother' => true,
            'canUpdateAddress' => false,
            'wouldIncreaseRequireAdditionalAdvertisement' => false
        ];

        $this->mockFormHelper->shouldReceive('remove')
            ->never();

        $this->form->expects('get')
            ->with('form-actions')
            ->andReturn(
                m::mock(FieldsetInterface::class)
                    ->shouldReceive('remove')
                    ->once()
                    ->with('addAnother')
                    ->andReturnNull()
                    ->getMock()
            );

        $addressFilter = m::mock();
        $elem = m::mock(Element::class)
            ->shouldReceive('setOption')
            ->with('shouldEscapeMessages', false)
            ->once()
            ->andReturnNull()
            ->getMock();

        $addressElement = m::mock(FieldsetInterface::class);
        $addressElement->shouldReceive('remove')
            ->once()
            ->with('searchPostcode')
            ->andReturnNull()
            ->shouldReceive('get')->times(5)
            ->andReturn($elem);

        $this->form->shouldReceive('get')
            ->with('address')->twice()
            ->andReturn($addressElement);

        $inputFilter = m::mock(InputFilterInterface::class);
        $this->form->shouldReceive('getInputFilter')->withNoArgs()->twice()->andReturn($inputFilter);
        $inputFilter->shouldReceive('get')
            ->with('address')->twice()
            ->andReturn($addressFilter);

        $this->mockFormHelper->shouldReceive('disableElements')
            ->once()
            ->with($addressElement)
            ->andReturnNull()
            ->shouldReceive('disableValidation')
            ->once()
            ->with($addressFilter)
            ->andReturnNull()
            ->shouldReceive('lockElement')
            ->times(4)
            ->with($elem, 'operating-centre-address-requires-variation')
            ->andReturnNull();

        $get = m::mock(InputInterface::class);
        $addressFilter->expects('get')->with('postcode')->andReturn($get);
        $get->expects('setRequired')
            ->with(false)
            ->andReturnNull();

        $form = $this->sut->getForm($params, $this->request);
        $this->assertSame($this->form, $form);
    }

    public function testGetFormVariation(): void
    {
        $params = [
            'action' => 'edit',
            'isPsv' => false,
            'canAddAnother' => true,
            'canUpdateAddress' => true,
            'wouldIncreaseRequireAdditionalAdvertisement' => true,
            'currentVehiclesRequired' => 10,
            'currentTrailersRequired' => 11
        ];

        $this->mockFormHelper->shouldReceive('remove')
            ->never();

        $this->form->expects('get')
            ->with('form-actions')
            ->andReturn(
                m::mock(FieldsetInterface::class)
                    ->shouldReceive('remove')
                    ->once()
                    ->with('addAnother')
                    ->andReturnNull()
                    ->getMock()
            );

        $inputFilter = m::mock(InputFilterInterface::class);
        $this->form->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);
        $get = m::mock();
        $inputFilter->expects('get')->with('address')->andReturn($get);
        $getMock = m::mock(InputInterface::class);
        $get->expects('get')->with('postcode')->andReturn($getMock);
        $getMock->expects('setRequired')
            ->with(false)
            ->andReturnNull();

        $data = m::mock(FieldsetInterface::class);
        $data->expects('has')
            ->with('noOfTrailersRequired')
            ->andReturn(true);

        $data->expects('get')
            ->with('noOfVehiclesRequired')
            ->andReturn(
                m::mock(ElementInterface::class)
                ->expects('setAttribute')
                ->with('data-current', 10)
                ->andReturnNull()
                ->getMock()
            );

        $data->expects('get')
            ->with('noOfTrailersRequired')
            ->andReturn(
                m::mock(ElementInterface::class)
                    ->expects('setAttribute')
                    ->with('data-current', 11)
                    ->andReturnNull()
                    ->getMock()
            );

        $this->form->shouldReceive('get')
            ->with('data')->times(3)
            ->andReturn($data);

        $this->form->shouldReceive('get')
            ->with('address')
            ->andReturn(
                m::mock(FieldsetInterface::class)
                    ->shouldReceive('get')
                    ->with('postcode')
                    ->andReturn(
                        m::mock(ElementInterface::class)
                            ->shouldReceive('setOption')
                            ->with('shouldEscapeMessages', false)
                            ->once()
                            ->andReturnNull()
                            ->getMock()
                    )
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $form = $this->sut->getForm($params, $this->request);
        $this->assertSame($this->form, $form);
    }
}
