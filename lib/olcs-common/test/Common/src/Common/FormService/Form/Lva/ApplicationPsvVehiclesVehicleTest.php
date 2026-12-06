<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\FormService\Form\Lva\ApplicationPsvVehiclesVehicle;

/**
 * Application Psv Vehicles Vehicle Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ApplicationPsvVehiclesVehicleTest extends MockeryTestCase
{
    protected $sut;

    protected $formHelper;

    protected $formService;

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
        $mockPsvVehiclesVehicle = m::mock('\Common\FormService\FormServiceInterface');
        $mockGenericVehiclesVehicle = m::mock('\Common\FormService\FormServiceInterface');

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

        $mockLicenceVehicle = m::mock(\Laminas\Form\ElementInterface::class);
        $mockSpecifiedDate = m::mock()
            ->shouldReceive('getYearElement')->withNoArgs()
            ->andReturn(
                m::mock()
                ->shouldReceive('setValue')
                ->with('')
                ->once()
                ->andReturnNull()
                ->getMock()
            )
            ->once()
            ->shouldReceive('getMonthElement')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getDayElement')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getHourElement')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getMinuteElement')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->getMock();
        $mockRemovalDate = m::mock();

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
        $mockPsvVehiclesVehicle = m::mock('\Common\FormService\FormServiceInterface');
        $mockGenericVehiclesVehicle = m::mock('\Common\FormService\FormServiceInterface');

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

        $mockLicenceVehicle = m::mock(\Laminas\Form\ElementInterface::class);
        $mockSpecifiedDate = m::mock()
            ->shouldReceive('getYearElement')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getMonthElement')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getDayElement')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getHourElement')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getMinuteElement')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->getMock();
        $mockRemovalDate = m::mock();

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
        $mockPsvVehiclesVehicle = m::mock('\Common\FormService\FormServiceInterface');
        $mockGenericVehiclesVehicle = m::mock('\Common\FormService\FormServiceInterface');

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

        $mockLicenceVehicle = m::mock(\Laminas\Form\ElementInterface::class);
        $mockSpecifiedDate = m::mock()
            ->shouldReceive('getYearElement')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getMonthElement')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getDayElement')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getHourElement')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('getMinuteElement')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('setValue')
                    ->with('')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->getMock();
        $mockRemovalDate = m::mock();
        $mockFormActions = m::mock(\Laminas\Form\ElementInterface::class);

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

        $mockData = m::mock(\Laminas\Form\ElementInterface::class);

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
