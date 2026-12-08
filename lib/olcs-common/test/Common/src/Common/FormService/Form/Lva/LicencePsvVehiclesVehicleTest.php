<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\FormService\Form\Lva\LicencePsvVehiclesVehicle;
use Laminas\Form\FieldsetInterface;
use Common\FormService\Form\Lva\GenericVehiclesVehicle;
use Laminas\Form\Element\DateTimeSelect;
use Laminas\Form\Element\DateSelect;
use Common\Service\Helper\FormHelperService;
use Common\FormService\FormServiceManager;

/**
 * Licence Psv Vehicles Vehicle Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class LicencePsvVehiclesVehicleTest extends MockeryTestCase
{
    private LicencePsvVehiclesVehicle $sut;

    private FormHelperService&m\MockInterface $formHelper;

    private FormServiceManager&m\MockInterface $formService;

    #[\Override]
    protected function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);
        $this->formService = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();

        $this->sut = new LicencePsvVehiclesVehicle($this->formHelper, $this->formService);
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
        $mockForm = m::mock(\Common\Form\Form::class);
        $mockPsvVehiclesVehicle = m::mock();
        $mockGenericVehiclesVehicle = m::mock(GenericVehiclesVehicle::class);

        $this->formService->setService('lva-psv-vehicles-vehicle', $mockPsvVehiclesVehicle);
        $this->formService->setService('lva-generic-vehicles-vehicle', $mockGenericVehiclesVehicle);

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
        $mockSpecifiedDate = m::mock(DateTimeSelect::class);

        // Expectations
        $this->formHelper->expects('createFormWithRequest')
            ->with('Lva\PsvVehiclesVehicle', $mockRequest)
            ->andReturn($mockForm)
            ->shouldReceive('remove')
            ->with($mockForm, 'licence-vehicle->discNo')->once()->andReturnNull()
            ->shouldReceive('enableDateTimeElement')
            ->with($mockSpecifiedDate)
            ->once()
            ->andReturnNull()
            ->getMock();

        $mockForm->expects('get')
            ->with('licence-vehicle')
            ->andReturn($mockLicenceVehicle);

        $mockLicenceVehicle->expects('get')
            ->with('specifiedDate')
            ->andReturn($mockSpecifiedDate);

        // <<-- END SUT::alterForm

        $this->formHelper->expects('remove')
            ->with($mockForm, 'vehicle-history-table')
            ->andReturnNull();

        $form = $this->sut->getForm($mockRequest, $params);

        $this->assertSame($mockForm, $form);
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
        $mockForm = m::mock(\Common\Form\Form::class);
        $mockPsvVehiclesVehicle = m::mock();
        $mockGenericVehiclesVehicle = m::mock(GenericVehiclesVehicle::class);

        $this->formService->setService('lva-psv-vehicles-vehicle', $mockPsvVehiclesVehicle);
        $this->formService->setService('lva-generic-vehicles-vehicle', $mockGenericVehiclesVehicle);

        // Expectations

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
        $mockSpecifiedDate = m::mock(DateTimeSelect::class);

        $this->formHelper->expects('createFormWithRequest')
            ->with('Lva\PsvVehiclesVehicle', $mockRequest)
            ->andReturn($mockForm)
            ->shouldReceive('remove')
            ->with($mockForm, 'licence-vehicle->discNo')->once()->andReturnNull()
            ->shouldReceive('enableDateTimeElement')
            ->with($mockSpecifiedDate)
            ->once()
            ->andReturnNull()
            ->getMock();

        $mockForm->shouldReceive('get')
            ->with('licence-vehicle')->twice()
            ->andReturn($mockLicenceVehicle);

        $mockSpecifiedDate->shouldReceive('setShouldCreateEmptyOption')
            ->with(false)
            ->once()
            ->andReturnNull();

        $mockLicenceVehicle->shouldReceive('get')
            ->with('specifiedDate')->twice()
            ->andReturn($mockSpecifiedDate);

        // <<-- END SUT::alterForm

        $form = $this->sut->getForm($mockRequest, $params);

        $this->assertSame($mockForm, $form);
    }

    public function testGetFormRemoved(): void
    {
        $mockRequest = m::mock();
        $params = [
            'mode' => 'edit',
            'location' => 'internal',
            'isRemoved' => true,
        ];

        // Mocks
        $mockForm = m::mock(\Common\Form\Form::class);
        $mockPsvVehiclesVehicle = m::mock();
        $mockGenericVehiclesVehicle = m::mock(GenericVehiclesVehicle::class);

        $this->formService->setService('lva-psv-vehicles-vehicle', $mockPsvVehiclesVehicle);
        $this->formService->setService('lva-generic-vehicles-vehicle', $mockGenericVehiclesVehicle);

        // Expectations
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
        $mockSpecifiedDate = m::mock(DateTimeSelect::class);
        $mockRemovalDate = m::mock(DateSelect::class);

        $this->formHelper->expects('createFormWithRequest')
            ->with('Lva\PsvVehiclesVehicle', $mockRequest)
            ->andReturn($mockForm)
            ->shouldReceive('remove')
            ->with($mockForm, 'licence-vehicle->discNo')->once()->andReturnNull()
            ->shouldReceive('enableDateTimeElement')
            ->with($mockSpecifiedDate)
            ->once()
            ->andReturnNull()
            ->getMock();

        $mockForm->shouldReceive('get')
            ->with('licence-vehicle')->times(5)
            ->andReturn($mockLicenceVehicle);

        $mockSpecifiedDate->shouldReceive('setShouldCreateEmptyOption')
            ->with(false)
            ->once()
            ->andReturnNull();

        $mockRemovalDate->shouldReceive('setShouldCreateEmptyOption')
            ->with(false)
            ->once()
            ->andReturnNull();

        $mockLicenceVehicle->shouldReceive('get')
            ->with('specifiedDate')->twice()
            ->andReturn($mockSpecifiedDate)
            ->shouldReceive('get')
            ->with('removalDate')->twice()
            ->andReturn($mockRemovalDate);

        // <<-- END SUT::alterForm

        $mockData = m::mock(FieldsetInterface::class);

        $mockForm->expects('get')
            ->with('data')
            ->andReturn($mockData);

        $mockData->expects('has')
            ->with('makeModel')
            ->andReturn(true);

        $this->formHelper->expects('disableElement')
            ->with($mockForm, 'data->vrm')
            ->andReturnNull()
            ->shouldReceive('disableElement')
            ->with($mockForm, 'data->makeModel')->once()->andReturnNull()
            ->shouldReceive('disableElements')
            ->with($mockLicenceVehicle)->once()->andReturnNull()
            ->shouldReceive('enableDateElement')
            ->with($mockRemovalDate)->once()->andReturnNull();

        $form = $this->sut->getForm($mockRequest, $params);

        $this->assertSame($mockForm, $form);
    }
}
