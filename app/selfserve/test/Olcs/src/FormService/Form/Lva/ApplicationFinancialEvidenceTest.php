<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Common\Service\Helper\FormHelperService;
use Common\Service\Helper\TranslationHelperService;
use Common\Service\Helper\UrlHelperService;
use Common\Validator\ValidateIf;
use Laminas\Form\ElementInterface;
use Laminas\Form\Form;
use Laminas\Http\Request;
use Laminas\InputFilter\InputFilterInterface;
use Laminas\Validator\ValidatorChain;
use Laminas\Validator\ValidatorPluginManager;
use LmcRbacMvc\Service\AuthorizationService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\ApplicationFinancialEvidence;
use OlcsTest\FormService\Form\Lva\Traits\ButtonsAlterations;

final class ApplicationFinancialEvidenceTest extends MockeryTestCase
{
    use ButtonsAlterations;

    private ApplicationFinancialEvidence $sut;
    private FormHelperService&m\MockInterface $fh;
    private UrlHelperService&m\MockInterface $urlHelper;
    private TranslationHelperService&m\MockInterface $translator;

    private ValidatorPluginManager&m\MockInterface $vpm;

    #[\Override]
    public function setUp(): void
    {
        $this->fh = m::mock(FormHelperService::class)->makePartial();
        $fsm = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();
        $this->urlHelper = m::mock(UrlHelperService::class);
        $this->translator = m::mock(TranslationHelperService::class);
        $this->vpm = m::mock(ValidatorPluginManager::class);

        $this->sut = new ApplicationFinancialEvidence($this->fh, m::mock(AuthorizationService::class), $this->translator, $this->urlHelper, $this->vpm);
    }

    public function testAlterForm(): void
    {
        $this->translator
            ->shouldReceive('translateReplace')
            ->with('lva-financial-evidence-evidence.hint', ['FOO'])
            ->andReturn('BAR')
            ->once()
            ->getMock();

        $this->urlHelper
            ->shouldReceive('fromRoute')
            ->with('guides/guide', ['guide' => 'financial-evidence'], [], true)
            ->andReturn('FOO')
            ->once()
            ->getMock();

        $mockSaveButton = m::mock(ElementInterface::class)
            ->shouldReceive('setLabel')
            ->with('lva.external.save_and_return.link')
            ->once()
            ->andReturnNull()
            ->getMock()->shouldAllowMockingMethod('removeAttribute')->shouldReceive('removeAttribute')
            ->with('class')
            ->once()
            ->andReturnNull()
            ->shouldReceive('setAttribute')
            ->with('class', 'govuk-button govuk-button--secondary')
            ->once()
            ->andReturnNull()
            ->getMock();

        $mockFormActions = m::mock(ElementInterface::class)
            ->shouldAllowMockingMethod('get')->shouldReceive('get')
            ->with('save')
            ->andReturn($mockSaveButton)
            ->once()
            ->getMock()->shouldAllowMockingMethod('get')->shouldReceive('get')
            ->with('saveAndContinue')
            ->andReturn(
                m::mock()
                ->shouldReceive('setLabel')
                ->with('lva.external.save_and_continue.button')
                ->once()
                ->andReturnNull()
                ->getMock()
            )
            ->once()
            ->getMock()->shouldAllowMockingMethod('remove')->shouldReceive('remove')
            ->with('cancel')
            ->once()
            ->andReturnNull()
            ->getMock();

        $mockForm = m::mock(Form::class)
            ->shouldReceive('get')
            ->with('form-actions')
            ->andReturn($mockFormActions)
            ->once()
            ->shouldReceive('get')
            ->with('evidence')
            ->andReturn(
                m::mock(ElementInterface::class)
                    ->shouldAllowMockingMethod('get')->shouldReceive('get')
                    ->with('uploadNowRadio')
                    ->andReturn(
                        m::mock(ElementInterface::class)
                            ->shouldReceive('setName')
                            ->with('uploadNow')
                            ->once()
                            ->andReturnNull()
                            ->getMock()
                    )
                    ->once()
                    ->getMock()->shouldAllowMockingMethod('get')->shouldReceive('get')
                    ->with('uploadLaterRadio')
                    ->andReturn(
                        m::mock(ElementInterface::class)
                            ->shouldReceive('setName')
                            ->with('uploadNow')
                            ->once()
                            ->andReturnNull()
                            ->getMock()
                    )
                    ->once()
                    ->shouldReceive('setOption')
                    ->with('hint', 'BAR')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $mockRequest = m::mock(Request::class);

        $mockInputFilter = m::mock(InputFilterInterface::class);
        $mockEvidenceInputFilter = m::mock(InputFilterInterface::class);
        $mockUploadedFileCountInput = m::mock(ElementInterface::class);
        $mockValidatorChain = m::mock(ValidatorChain::class);

        $mockForm->expects('getInputFilter')->withNoArgs()->andReturn($mockInputFilter);
        $mockInputFilter->expects('get')->with('evidence')->andReturn($mockEvidenceInputFilter);

        $mockEvidenceInputFilter->shouldReceive('get')->with('uploadNowRadio')->andReturn(m::mock(ElementInterface::class)->shouldAllowMockingMethod('setRequired')->shouldReceive('setRequired')->with(false)->getMock());
        $mockEvidenceInputFilter->shouldReceive('get')->with('uploadLaterRadio')->andReturn(m::mock(ElementInterface::class)->shouldAllowMockingMethod('setRequired')->shouldReceive('setRequired')->with(false)->getMock());

        $mockEvidenceInputFilter->expects('get')->with('uploadedFileCount')->andReturn($mockUploadedFileCountInput);
        $mockUploadedFileCountInput->shouldAllowMockingMethod('getValidatorChain')->expects('getValidatorChain')->withNoArgs()->andReturn($mockValidatorChain);

        $mockValidateIfValidator = m::mock(ValidateIf::class);
        $this->vpm->expects('get')->with(ValidateIf::class)->andReturn($mockValidateIfValidator);
        $mockValidateIfValidator->shouldReceive('setOptions')->once()->andReturnNull();
        $mockValidatorChain->shouldReceive('attach')->with($mockValidateIfValidator)->once()->andReturnNull();

        $this->fh->shouldReceive('createFormWithRequest')
            ->once()
            ->with('Lva\FinancialEvidence', $mockRequest)
            ->andReturn($mockForm)
            ->shouldReceive('remove')
            ->with($mockForm, 'evidence->uploadNow')
            ->once()
            ->andReturnNull()
            ->getMock();

        $form = $this->sut->getForm($mockRequest);

        $this->assertSame($mockForm, $form);
    }
}
