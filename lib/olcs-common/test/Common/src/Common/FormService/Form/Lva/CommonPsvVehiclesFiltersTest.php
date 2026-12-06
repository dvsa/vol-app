<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\FormService\Form\Lva\CommonPsvVehiclesFilters;

#[\PHPUnit\Framework\Attributes\CoversClass(\Common\FormService\Form\Lva\CommonPsvVehiclesFilters::class)]
final class CommonPsvVehiclesFiltersTest extends MockeryTestCase
{
    /** @var CommonPsvVehiclesFilters  */
    protected $sut;

    /** @var  \Common\Service\Helper\FormHelperService | m\MockInterface */
    protected $formHelper;

    #[\Override]
    protected function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);

        $this->sut = new CommonPsvVehiclesFilters($this->formHelper);
    }

    public function testGetForm(): void
    {
        $mockForm = m::mock();

        $this->formHelper
            ->expects('createForm')->with('Lva\PsvVehicleFilter', false)->andReturn($mockForm)
            ->shouldReceive('remove')->once()->with($mockForm, 'vrm')->andReturnNull()
            ->shouldReceive('remove')->once()->with($mockForm, 'specified')->andReturnNull()
            ->shouldReceive('remove')->once()->with($mockForm, 'disc')->andReturnNull()
            ->shouldReceive('remove')->once()->with($mockForm, 'limit')->andReturnNull();

        $form = $this->sut->getForm();

        $this->assertSame($mockForm, $form);
    }
}
