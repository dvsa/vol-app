<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\ApplicationBusinessDetails;
use Common\Service\Helper\FormHelperService;
use Common\FormService\FormServiceManager;

final class ApplicationBusinessDetailsTest extends MockeryTestCase
{
    private ApplicationBusinessDetails $sut;

    private FormHelperService&m\MockInterface $formHelper;

    private FormServiceManager&m\MockInterface $fsm;

    #[\Override]
    public function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class)->makePartial();
        $this->fsm = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();

        $this->sut = new ApplicationBusinessDetails($this->formHelper, $this->fsm);
    }

    public function testAlterForm(): void
    {
        $mockForm = m::mock();

        $params = [
            'orgType' => 'foo',
            'isLicenseApplicationPsv' => false,
        ];

        $this->fsm->expects('get')
            ->with('lva-application')
            ->andReturn(
                m::mock()
                ->shouldReceive('alterForm')
                ->with($mockForm)
                ->once()
                ->andReturnNull()
                ->getMock()
            );

        $this->formHelper->shouldReceive('remove')
            ->with($mockForm, 'allow-email')
            ->once()
            ->andReturnNull();

        $this->sut->alterForm($mockForm, $params);
    }
}
