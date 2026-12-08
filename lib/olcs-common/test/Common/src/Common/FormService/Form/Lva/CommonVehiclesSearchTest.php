<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\FormService\Form\Lva\CommonVehiclesSearch;
use Common\Service\Helper\FormHelperService;

#[\PHPUnit\Framework\Attributes\CoversClass(\Common\FormService\Form\Lva\CommonVehiclesSearch::class)]
final class CommonVehiclesSearchTest extends MockeryTestCase
{
    private CommonVehiclesSearch $sut;

    private FormHelperService&m\MockInterface $formHelper;

    #[\Override]
    protected function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);

        $this->sut = new CommonVehiclesSearch($this->formHelper);
    }

    public function testGetForm(): void
    {
        $mockForm = m::mock();

        $this->formHelper->expects('createForm')
            ->with('Lva\VehicleSearch', false)
            ->andReturn($mockForm);

        $form = $this->sut->getForm();

        $this->assertSame($mockForm, $form);
    }
}
