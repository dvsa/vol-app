<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Common\Form\Form;
use Common\RefData;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\VariationBusinessDetails;
use Common\FormService\FormServiceManager;
use Common\Service\Helper\FormHelperService;

/**
 * Variation Business Details Form Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class VariationBusinessDetailsTest extends MockeryTestCase
{
    private VariationBusinessDetails $sut;

    private FormServiceManager&m\MockInterface $fsm;

    private FormHelperService&m\MockInterface $fh;

    #[\Override]
    public function setUp(): void
    {
        $this->fsm = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();

        $this->fh = m::mock(\Common\Service\Helper\FormHelperService::class)->makePartial();
        $this->sut = new VariationBusinessDetails($this->fh, $this->fsm);
    }

    public function testAlterForm(): void
    {
        // Params
        $form = m::mock();
        $params = [
            'orgId' => 111,
            'orgType' => RefData::ORG_TYPE_LLP,
            'isLicenseApplicationPsv' => false
        ];

        // Mocks
        $mockApplicationFormService = m::mock(Form::class);
        $mockLockBusinessDetailsFormService = m::mock(Form::class);

        $this->fsm->setService('lva-variation', $mockApplicationFormService);
        $this->fsm->setService('lva-lock-business_details', $mockLockBusinessDetailsFormService);

        // Expectations
        $mockApplicationFormService->shouldAllowMockingMethod('alterForm')->shouldReceive('alterForm')
            ->once()
            ->with($form)
            ->andReturnNull();

        $this->fh->shouldReceive('remove')
            ->with($form, 'allow-email')
            ->once()
            ->andReturnNull()
            ->shouldReceive('remove')
            ->with($form, 'form-actions->cancel')
            ->once()
            ->andReturnNull()
            ->getMock();

        $mockLockBusinessDetailsFormService->shouldAllowMockingMethod('alterForm')->shouldReceive('alterForm')
            ->once()
            ->with($form)
            ->andReturnNull();

        $this->sut->alterForm($form, $params);
    }
}
