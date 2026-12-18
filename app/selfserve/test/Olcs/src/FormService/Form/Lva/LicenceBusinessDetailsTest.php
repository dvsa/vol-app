<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Common\RefData;
use Laminas\Form\Form;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\LicenceBusinessDetails;
use Common\Service\Helper\FormHelperService;
use Common\FormService\FormServiceManager;

final class LicenceBusinessDetailsTest extends MockeryTestCase
{
    private LicenceBusinessDetails $sut;

    private FormServiceManager&m\MockInterface $fsm;

    private FormHelperService&m\MockInterface $formHelper;

    #[\Override]
    public function setUp(): void
    {
        $this->fsm = m::mock(FormServiceManager::class)->makePartial();
        $this->formHelper = m::mock(FormHelperService::class)->makePartial();

        $this->sut = new LicenceBusinessDetails($this->formHelper, $this->fsm);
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

        $this->fsm->setService('lva-licence', $mockApplicationFormService);
        $this->fsm->setService('lva-lock-business_details', $mockLockBusinessDetailsFormService);

        // Expectations
        $mockApplicationFormService->shouldAllowMockingMethod('alterForm')->shouldReceive('alterForm')
            ->once()
            ->with($form)
            ->andReturnNull();

        $mockLockBusinessDetailsFormService->shouldAllowMockingMethod('alterForm')->shouldReceive('alterForm')
            ->once()
            ->with($form)
            ->andReturnNull();

        $this->formHelper->shouldReceive('remove')
            ->with($form, 'form-actions->cancel')
            ->once()
            ->andReturnNull()
            ->getMock();

        $this->sut->alterForm($form, $params);
    }
}
