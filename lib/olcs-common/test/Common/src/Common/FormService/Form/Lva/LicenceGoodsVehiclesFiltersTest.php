<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\FormService\Form\Lva\LicenceGoodsVehiclesFilters;

#[\PHPUnit\Framework\Attributes\CoversClass(\Common\FormService\Form\Lva\LicenceGoodsVehiclesFilters::class)]
final class LicenceGoodsVehiclesFiltersTest extends MockeryTestCase
{
    /** @var  LicenceGoodsVehiclesFilters */
    protected $sut;

    /** @var  \Common\Service\Helper\FormHelperService | m\MockInterface */
    protected $formHelper;

    #[\Override]
    protected function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);

        $this->sut = new LicenceGoodsVehiclesFilters($this->formHelper);
    }

    public function testGetForm(): void
    {
        // Mocks
        $mockForm = m::mock();

        // Expectations
        $this->formHelper->expects('createForm')
            ->with('Lva\VehicleFilter', false)
            ->andReturn($mockForm);

        $options = [
            'All' => 'All',
            'A' => 'A',
            'B' => 'B',
            'C' => 'C',
            'D' => 'D',
            'E' => 'E',
            'F' => 'F',
            'G' => 'G',
            'H' => 'H',
            'I' => 'I',
            'J' => 'J',
            'K' => 'K',
            'L' => 'L',
            'M' => 'M',
            'N' => 'N',
            'O' => 'O',
            'P' => 'P',
            'Q' => 'Q',
            'R' => 'R',
            'S' => 'S',
            'T' => 'T',
            'U' => 'U',
            'V' => 'V',
            'W' => 'W',
            'X' => 'X',
            'Y' => 'Y',
            'Z' => 'Z',
        ];

        $mockForm->expects('get')
            ->with('vrm')
            ->andReturn(
                m::mock()
                ->expects('setValueOptions')
                ->with($options)
                ->andReturnNull()
                ->getMock()
            );

        // <<-- START SUT::getForm
        $this->formHelper->expects('remove')
            ->with($mockForm, 'specified')
            ->andReturnNull();
        // <<-- END SUT::getForm

        $form = $this->sut->getForm();

        $this->assertSame($mockForm, $form);
    }
}
