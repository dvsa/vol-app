<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\FormService\Form\Lva\LicenceVariationVehicles;
use Common\Service\Helper\FormHelperService;

/**
 * Licence Variation Vehicles Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class LicenceVariationVehiclesTest extends MockeryTestCase
{
    private LicenceVariationVehicles $sut;

    private FormHelperService&m\MockInterface $formHelper;

    #[\Override]
    protected function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);

        $this->sut = new LicenceVariationVehicles($this->formHelper);
    }

    public function testAlterForm(): void
    {
        $mockForm = m::mock();

        $this->formHelper->shouldReceive('remove')
            ->once()
            ->with($mockForm, 'data->hasEnteredReg')
            ->andReturnNull()
            ->shouldReceive('remove')
            ->once()
            ->with($mockForm, 'data->notice')
            ->andReturnNull();

        $this->sut->alterForm($mockForm);
    }
}
