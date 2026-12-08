<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\FormService\Form\Lva\GenericVehiclesVehicle;
use Common\Service\Helper\FormHelperService;

/**
 * Generic Vehicles Vehicle Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class GenericVehiclesVehicleTest extends MockeryTestCase
{
    private GenericVehiclesVehicle $sut;

    private FormHelperService&m\MockInterface $formHelper;

    #[\Override]
    protected function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);

        $this->sut = new GenericVehiclesVehicle($this->formHelper);
    }

    public function testAlterFormNoOp(): void
    {
        $mockForm = m::mock();
        $params = [
            'mode' => 'add',
            'isPost' => false,
            'canAddAnother' => true
        ];

        $this->assertNull($this->sut->alterForm($mockForm, $params));
    }

    public function testAlterFormAddCantAddAnother(): void
    {
        $mockForm = m::mock();
        $params = [
            'mode' => 'add',
            'isPost' => false,
            'canAddAnother' => false
        ];

        $mockForm->expects('get')
            ->with('form-actions')
            ->andReturn(
                m::mock()
                ->expects('remove')
                ->with('addAnother')
                ->andReturnNull()
                ->getMock()
            );

        $this->assertNull($this->sut->alterForm($mockForm, $params));
    }

    public function testAlterFormEdit(): void
    {
        $mockForm = m::mock();
        $params = [
            'mode' => 'edit',
            'isPost' => false,
            'canAddAnother' => false
        ];

        $this->formHelper->expects('disableElement')
            ->with($mockForm, 'data->vrm')
            ->andReturnNull();

        $mockForm->expects('get')
            ->with('form-actions')
            ->andReturn(
                m::mock()
                ->expects('remove')
                ->with('addAnother')
                ->andReturnNull()
                ->getMock()
            );

        $this->assertNull($this->sut->alterForm($mockForm, $params));
    }
}
