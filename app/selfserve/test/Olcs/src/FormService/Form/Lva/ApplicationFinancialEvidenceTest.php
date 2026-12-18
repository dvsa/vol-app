<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Common\Service\Helper\FormHelperService;
use Common\Service\Helper\TranslationHelperService;
use Common\Service\Helper\UrlHelperService;
use Common\RefData;
use Common\Validator\ValidateIf;
use Laminas\Form\ElementInterface;
use Laminas\Form\Form;
use Laminas\Http\Request;
use Laminas\InputFilter\InputFilterInterface;
use Laminas\Validator\ValidatorChain;
use Laminas\Validator\NotEmpty;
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

        $uploadNowRadioElement = m::mock(\Laminas\Form\Element\Radio::class)
            ->shouldReceive('setName')->with('uploadNow')->once()->andReturnSelf()
            ->shouldReceive('getValueOptions')->withNoArgs()->once()->andReturn([
                RefData::AD_UPLOAD_NOW => 'lva-financial-evidence-upload-now.yes',
            ])
            ->shouldReceive('setValueOptions')->with([
                RefData::AD_UPLOAD_NOW => 'lva-financial-evidence-upload-now.yes',
                RefData::AD_UPLOAD_LATER => 'lva-financial-evidence-upload-now.later',
            ])->once()->andReturnSelf()
            ->shouldReceive('setOption')->with('single-radio', false)->once()->andReturnSelf()
            ->shouldReceive('setAttribute')->with('required', true)->once()->andReturnSelf()
            ->getMock();
        $uploadLaterRadioElement = m::mock(\Laminas\Form\Element\Radio::class)
            ->shouldReceive('getValueOptions')->once()->withNoArgs()->andReturn([
                RefData::AD_UPLOAD_LATER => 'lva-financial-evidence-upload-now.later',
            ])
            ->getMock();
        $evidenceFieldset = m::mock(\Laminas\Form\Fieldset::class)
            ->shouldReceive('get')->with('uploadNowRadio')->andReturn($uploadNowRadioElement)->once()
            ->shouldReceive('get')->with('uploadLaterRadio')->andReturn($uploadLaterRadioElement)->once()
            ->shouldReceive('remove')->with('uploadLaterRadio')->once()->andReturnSelf()
            ->shouldReceive('setOption')->with('hint', 'BAR')->once()->andReturnSelf()
            ->getMock();

        $mockForm = m::mock(Form::class)
            ->shouldReceive('get')
            ->with('form-actions')
            ->andReturn($mockFormActions)
            ->once()
            ->shouldReceive('get')
            ->with('evidence')
            ->andReturn($evidenceFieldset)
            ->once()
            ->getMock();

        $mockRequest = m::mock(Request::class);

        $mockInputFilter = m::mock(InputFilterInterface::class);
        $mockEvidenceInputFilter = m::mock(InputFilterInterface::class);
        $mockUploadedFileCountInput = m::mock(\Laminas\InputFilter\Input::class);
        $mockValidatorChain = m::mock(ValidatorChain::class);
        $mockUploadNowInput = m::mock(\Laminas\InputFilter\Input::class);

        $mockForm->expects('getInputFilter')->withNoArgs()->andReturn($mockInputFilter);
        $mockInputFilter->expects('get')->with('evidence')->andReturn($mockEvidenceInputFilter);

        $mockEvidenceInputFilter->expects('get')->with('uploadNowRadio')->andReturn($mockUploadNowInput);
        $mockUploadNowInput->shouldReceive('setRequired')->with(false)->once()->andReturnSelf();
        $mockUploadNowInput->shouldReceive('setContinueIfEmpty')->with(true)->once()->andReturnSelf();
        $mockUploadNowInput->expects('getValidatorChain')->withNoArgs()->andReturn($mockValidatorChain);

        $mockEvidenceInputFilter->expects('get')->with('uploadedFileCount')->andReturn($mockUploadedFileCountInput);
        $mockUploadedFileCountInput->expects('getValidatorChain')->withNoArgs()->andReturn($mockValidatorChain);

        $mockValidateIfValidator = m::mock(ValidateIf::class);
        $mockRequiredChoiceValidator = m::mock(NotEmpty::class);
        $this->vpm->shouldReceive('get')
            ->with(NotEmpty::class)
            ->andReturn($mockRequiredChoiceValidator)
            ->once();
        $this->vpm->shouldReceive('get')
            ->with(ValidateIf::class)
            ->andReturn($mockValidateIfValidator)
            ->once();
        $mockRequiredChoiceValidator->shouldReceive('setOptions')->once()->andReturnSelf();
        $mockValidatorChain->shouldReceive('attach')->with($mockRequiredChoiceValidator)->once()->andReturnSelf();
        $mockValidateIfValidator->shouldReceive('setOptions')->with([
            'context_field' => 'uploadNowRadio',
            'context_values' => ['1'],
            'validators' => [
                [
                    'name' => \Common\Validator\FileUploadCount::class,
                    'options' => [
                        'min' => 1,
                        'message' => 'lva-financial-evidence-upload.required',
                    ],
                ],
            ],
        ])->once()->andReturnSelf();
        $mockValidatorChain->shouldReceive('attach')->with($mockValidateIfValidator)->once()->andReturnSelf();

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
