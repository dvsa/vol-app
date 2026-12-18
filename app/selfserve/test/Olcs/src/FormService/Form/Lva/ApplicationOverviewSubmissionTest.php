<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Laminas\I18n\View\Helper\Translate;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use OlcsTest\Bootstrap;
use OlcsTest\FormService\Form\Lva\Stub\ApplicationOverviewSubmissionStub;
use Laminas\Form\FormInterface;
use Common\Service\Helper\FormHelperService;

#[\PHPUnit\Framework\Attributes\CoversClass(\Olcs\FormService\Form\Lva\ApplicationOverviewSubmission::class)]
final class ApplicationOverviewSubmissionTest extends MockeryTestCase
{
    private ApplicationOverviewSubmissionStub $sut;

    private FormInterface&m\MockInterface $mockForm;
    private FormHelperService&m\MockInterface $mockFormHlp;

    #[\Override]
    public function setUp(): void
    {
        $this->mockForm = m::mock(\Laminas\Form\FormInterface::class);

        $this->mockFormHlp = m::mock(\Common\Service\Helper\FormHelperService::class);

        $mockTranslationHelper = m::mock(Translate::class);

        $this->sut = new ApplicationOverviewSubmissionStub($mockTranslationHelper, $this->mockFormHlp);
    }

    public function testAlterFormReadySubmit(): void
    {
        $data = [
            'outstandingFeeTotal' => -1,
            'disableCardPayments' => false,
        ];
        $params = [
            'actionUrl' => 'unit_ActionUrl',
            'isReadyToSubmit' => true,
        ];

        //  mock expected parent call
        $this->mockParentCall();

        //  call’
        $this->sut->alterForm($this->mockForm, $data, $params);
    }

    public function testAlterFormNotReadyNoFee(): void
    {
        $data = [
            'outstandingFeeTotal' => -1,
            'disableCardPayments' => false,
        ];
        $params = [
            'isReadyToSubmit' => false,
        ];

        //  mock expected parent call
        $this->mockParentCall();

        //  expect
        $mockDescElm = m::mock(\Laminas\Form\ElementInterface::class)
            ->shouldReceive('setLabel')->once()->with('application.overview.submission.desc.notcomplete')
            ->andReturnNull()
            ->getMock();

        $this->mockForm
            ->shouldReceive('get')->with('description')->once()->andReturn($mockDescElm);

        $this->mockFormHlp
            ->shouldReceive('remove')->with($this->mockForm, 'description')->never();

        //  call
        $this->sut->alterForm($this->mockForm, $data, $params);
    }

    private function mockParentCall(): void
    {
        //  mock expected parent call
        $mockElm = m::mock(\Laminas\Form\Element::class)->makePartial();

        $this->mockForm
            ->shouldReceive('get')->with('submitPay')->once()->andReturn($mockElm)
            ->shouldReceive('setAttribute')->with('action', 'unit_ActionUrl')->zeroOrMoreTimes()->andReturnNull();

        $this->mockFormHlp
            ->shouldReceive('remove')->with($this->mockForm, 'amount')->once()->andReturnNull()
            ->shouldReceive('remove')->once()->andReturnNull();
    }
}
