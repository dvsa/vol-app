<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\FormService\Form\Lva\ApplicationPsvVehiclesVehicle;
use Laminas\Form\FieldsetInterface;
use Common\FormService\Form\Lva\GenericVehiclesVehicle;
use Laminas\Form\Element\DateTimeSelect;
use Laminas\Form\Element\DateSelect;
use Laminas\Form\Element\Select;
use Common\Service\Helper\FormHelperService;
use Common\FormService\FormServiceManager;

/**
 * Application Psv Vehicles Vehicle Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ApplicationPsvVehiclesVehicleTest extends MockeryTestCase
{
    private ApplicationPsvVehiclesVehicle $sut;

    private FormHelperService&m\MockInterface $formHelper;

    private FormServiceManager&m\MockInterface $formService;

    #[\Override]
    protected function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);
        $this->formService = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();

        $this->sut = new ApplicationPsvVehiclesVehicle($this->formHelper, $this->formService);
    }

    public function testGetFormEdit(): void
    {
        $mockRequest = m::mock();
        $params = [
            'mode' => 'edit',
            'location' => 'internal',
            'isRemoved' => false,
        ];

        // Mocks
        $mockForm = m::mock(\Laminas\Form\FormInterface::class);
        $mockPsvVehiclesVehicle = m::mock();
        $mockGenericVehiclesVehicle = m::mock(GenericVehiclesVehicle::class);

        $this->formService->setService('lva-psv-vehicles-vehicle', $mockPsvVehiclesVehicle);
        $this->formService->setService('lva-generic-vehicles-vehicle', $mockGenericVehiclesVehicle);

        // Expectations
        $this->formHelper->expects('createFormWithRequest')
            ->with('Lva\PsvVehiclesVehicle', $mockRequest)
            ->andReturn($mockForm)
            ->shouldReceive('remove')
            ->with($mockForm, 'licence-vehicle->discNo')->once()->andReturnNull();

        $mockPsvVehiclesVehicle->shouldReceive('alterForm')
            ->once()
            ->with($mockForm)
            ->andReturnNull();

        $mockGenericVehiclesVehicle->shouldReceive('alterForm')
            ->once()
            ->with($mockForm, $params)
            ->andReturnNull();

        // <<-- START SUT::alterForm

        $mockLicenceVehicle = m::mock(FieldsetInterface::class);
        $mockSpecifiedDate = m::mock(DateTimeSelect::class)
            ->shouldReceive('getYearElement')->withNoArgs()
            ->andReturn(
                m::mock(Select::class)
                ->shouldReceive('setValue')
                ->with('')
                ->once()
                ->andReturnNull()
                ->getMock()
            )
            ->once()
            ->shouldReceive('getMonthElement')->withNoArgs()
            ->andReturn(
                m::mock(Select::class)
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getDayElement')->withNoArgs()
            ->andReturn(
                m::mock(Select::class)
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getHourElement')->withNoArgs()
            ->andReturn(
                m::mock(Select::class)
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getMinuteElement')->withNoArgs()
            ->andReturn(
                m::mock(Select::class)
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->getMock();
        $mockRemovalDate = m::mock(DateSelect::class);

        $mockForm->expects('get')
            ->with('licence-vehicle')
            ->andReturn($mockLicenceVehicle);

        $mockLicenceVehicle->expects('get')
            ->with('specifiedDate')
            ->andReturn($mockSpecifiedDate)
            ->shouldReceive('get')
            ->with('removalDate')->once()
            ->andReturn($mockRemovalDate);

        $this->formHelper->expects('disableDateElement')
            ->with($mockSpecifiedDate)
            ->andReturnNull()
            ->shouldReceive('disableDateElement')
            ->with($mockRemovalDate)->once()->andReturnNull();

        // <<-- END SUT::alterForm

        $form = $this->sut->getForm($mockRequest, $params);

        $this->assertSame($mockForm, $form);
    }

    public function testGetFormAdd(): void
    {
        $mockRequest = m::mock();
        $params = [
            'mode' => 'add',
            'location' => 'internal',
            'isRemoved' => false,
        ];

        // Mocks
        $mockForm = m::mock(\Laminas\Form\FormInterface::class);
        $mockPsvVehiclesVehicle = m::mock();
        $mockGenericVehiclesVehicle = m::mock(GenericVehiclesVehicle::class);

        $this->formService->setService('lva-psv-vehicles-vehicle', $mockPsvVehiclesVehicle);
        $this->formService->setService('lva-generic-vehicles-vehicle', $mockGenericVehiclesVehicle);

        // Expectations
        $this->formHelper->expects('createFormWithRequest')
            ->with('Lva\PsvVehiclesVehicle', $mockRequest)
            ->andReturn($mockForm)
            ->shouldReceive('remove')
            ->with($mockForm, 'licence-vehicle->discNo')->once()->andReturnNull();

        $mockPsvVehiclesVehicle->shouldReceive('alterForm')
            ->once()
            ->with($mockForm)
            ->andReturnNull();

        $mockGenericVehiclesVehicle->shouldReceive('alterForm')
            ->once()
            ->with($mockForm, $params)
            ->andReturnNull();

        // <<-- START SUT::alterForm

        $mockLicenceVehicle = m::mock(FieldsetInterface::class);
        $mockSpecifiedDate = m::mock(DateTimeSelect::class)
            ->shouldReceive('getYearElement')->withNoArgs()
            ->andReturn(
                m::mock(Select::class)
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getMonthElement')->withNoArgs()
            ->andReturn(
                m::mock(Select::class)
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getDayElement')->withNoArgs()
            ->andReturn(
                m::mock(Select::class)
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getHourElement')->withNoArgs()
            ->andReturn(
                m::mock(Select::class)
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getMinuteElement')->withNoArgs()
            ->andReturn(
                m::mock(Select::class)
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->getMock();
        $mockRemovalDate = m::mock(DateSelect::class);

        $mockForm->expects('get')
            ->with('licence-vehicle')
            ->andReturn($mockLicenceVehicle);

        $mockLicenceVehicle->expects('get')
            ->with('specifiedDate')
            ->andReturn($mockSpecifiedDate)
            ->shouldReceive('get')
            ->with('removalDate')->once()
            ->andReturn($mockRemovalDate);

        $this->formHelper->expects('disableDateElement')
            ->with($mockSpecifiedDate)
            ->andReturnNull()
            ->shouldReceive('disableDateElement')
            ->with($mockRemovalDate)->once()->andReturnNull();

        // <<-- END SUT::alterForm

        $this->formHelper->expects('remove')
            ->with($mockForm, 'vehicle-history-table')
            ->andReturnNull();

        $form = $this->sut->getForm($mockRequest, $params);

        $this->assertSame($mockForm, $form);
    }

    public function testGetFormRemoved(): void
    {
        $mockRequest = m::mock();
        $params = [
            'mode' => 'add',
            'location' => 'internal',
            'isRemoved' => true,
        ];

        // Mocks
        $mockForm = m::mock(\Laminas\Form\FormInterface::class);
        $mockPsvVehiclesVehicle = m::mock();
        $mockGenericVehiclesVehicle = m::mock(GenericVehiclesVehicle::class);

        $this->formService->setService('lva-psv-vehicles-vehicle', $mockPsvVehiclesVehicle);
        $this->formService->setService('lva-generic-vehicles-vehicle', $mockGenericVehiclesVehicle);

        // Expectations
        $this->formHelper->expects('createFormWithRequest')
            ->with('Lva\PsvVehiclesVehicle', $mockRequest)
            ->andReturn($mockForm)
            ->shouldReceive('remove')
            ->with($mockForm, 'licence-vehicle->discNo')->once()->andReturnNull();

        $mockPsvVehiclesVehicle->shouldReceive('alterForm')
            ->once()
            ->with($mockForm)
            ->andReturnNull();

        $mockGenericVehiclesVehicle->shouldReceive('alterForm')
            ->once()
            ->with($mockForm, $params)
            ->andReturnNull();

        // <<-- START SUT::alterForm

        $mockLicenceVehicle = m::mock(FieldsetInterface::class);
        $mockSpecifiedDate = m::mock(DateTimeSelect::class)
            ->shouldReceive('getYearElement')->withNoArgs()
            ->andReturn(
                m::mock(Select::class)
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getMonthElement')->withNoArgs()
            ->andReturn(
                m::mock(Select::class)
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getDayElement')->withNoArgs()
            ->andReturn(
                m::mock(Select::class)
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getHourElement')->withNoArgs()
            ->andReturn(
                m::mock(Select::class)
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getMinuteElement')->withNoArgs()
            ->andReturn(
                m::mock(Select::class)
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->getMock();
        $mockRemovalDate = m::mock(DateSelect::class);
        $mockFormActions = m::mock(FieldsetInterface::class);

        $mockForm->shouldReceive('get')
            ->with('licence-vehicle')->twice()
            ->andReturn($mockLicenceVehicle)
            ->shouldReceive('get')
            ->with('form-actions')->once()
            ->andReturn($mockFormActions);

        $mockLicenceVehicle->expects('get')
            ->with('specifiedDate')
            ->andReturn($mockSpecifiedDate)
            ->shouldReceive('get')
            ->with('removalDate')->once()
            ->andReturn($mockRemovalDate);

        $this->formHelper->expects('disableDateElement')
            ->with($mockSpecifiedDate)
            ->andReturnNull()
            ->shouldReceive('disableDateElement')
            ->with($mockRemovalDate)->once()->andReturnNull();

        $mockFormActions->shouldReceive('remove')
            ->with('submit')
            ->once()
            ->andReturnNull();
        // <<-- END SUT::alterForm

        $mockData = m::mock(FieldsetInterface::class);

        $mockForm->expects('get')
            ->with('data')
            ->andReturn($mockData);

        $mockData->expects('has')
            ->with('makeModel')
            ->andReturn(true);

        $this->formHelper->expects('remove')
            ->with($mockForm, 'vehicle-history-table')
            ->andReturnNull()
            ->shouldReceive('disableElement')
            ->with($mockForm, 'data->vrm')->once()->andReturnNull()
            ->shouldReceive('disableElement')
            ->with($mockForm, 'data->makeModel')->once()->andReturnNull()
            ->shouldReceive('disableElements')
            ->with($mockLicenceVehicle)->once()->andReturnNull();

        $form = $this->sut->getForm($mockRequest, $params);

        $this->assertSame($mockForm, $form);
    }
}
