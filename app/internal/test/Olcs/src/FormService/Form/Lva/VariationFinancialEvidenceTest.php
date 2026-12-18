<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Common\Form\Form;
use Common\RefData;
use Common\Service\Helper\TranslationHelperService;
use Common\Service\Helper\UrlHelperService;
use Common\Validator\ValidateIf;
use Laminas\Form\ElementInterface;
use Laminas\InputFilter\InputFilter;
use Laminas\ServiceManager\ServiceLocatorInterface;
use Laminas\Validator\ValidatorChain;
use Laminas\Validator\NotEmpty;
use Laminas\Validator\ValidatorPluginManager;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\VariationFinancialEvidence;
use Common\Service\Helper\FormHelperService;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
#[\PHPUnit\Framework\Attributes\CoversClass(\Olcs\FormService\Form\Lva\VariationFinancialEvidence::class)]
final class VariationFinancialEvidenceTest extends MockeryTestCase
{
    private VariationFinancialEvidence $sut;

    private FormHelperService&m\MockInterface $formHelper;
    private UrlHelperService&m\MockInterface $urlHelper;
    private TranslationHelperService&m\MockInterface $translator;

    #[\Override]
    public function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);
        $fsm = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();
        $this->urlHelper = m::mock(UrlHelperService::class);
        $this->translator = m::mock(TranslationHelperService::class);
        $validatorPluginManager = m::mock(ValidatorPluginManager::class);
        $validatorPluginManager->shouldReceive('get')
            ->with(NotEmpty::class)
            ->andReturn($this->createMock(NotEmpty::class))
            ->once();
        $validatorPluginManager->shouldReceive('get')
            ->with(ValidateIf::class)
            ->andReturn($this->createMock(ValidateIf::class))
            ->once();

        $serviceManager = $this->createMock(ServiceLocatorInterface::class);
        $serviceManager->method('get')->willReturnMap([
            ['Helper\Url', $this->urlHelper],
            ['Helper\Translation', $this->translator],
        ]);

        $this->sut = new VariationFinancialEvidence(
            $this->formHelper,
            m::mock(\LmcRbacMvc\Service\AuthorizationService::class),
            $this->translator,
            $this->urlHelper,
            $validatorPluginManager
        );
    }

    public function testGetForm(): void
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

        /** @var \Laminas\Http\Request $request */
        $request = m::mock(\Laminas\Http\Request::class);

        // Mocks
        $mockForm = m::mock(Form::class);

        $validatorChain = m::mock(ValidatorChain::class);
        $validatorChain->expects('attach')->with(m::type(NotEmpty::class))->andReturnSelf();
        $validatorChain->expects('attach')->with(m::type(ValidateIf::class))->andReturnSelf();

        $inputFilter = m::mock(InputFilter::class);
        $evidenceInputFilter = m::mock(InputFilter::class);
        $inputFilter->expects('get')->with('evidence')->andReturn($evidenceInputFilter);
        $uploadNowInput = m::mock(\Laminas\InputFilter\Input::class);
        $uploadNowInput->expects('setRequired')->once()->with(false)->andReturnSelf();
        $uploadNowInput->expects('setContinueIfEmpty')->once()->with(true)->andReturnSelf();
        $uploadNowInput->expects('getValidatorChain')->withNoArgs()->andReturn($validatorChain);
        $uploadedFileCountInput = m::mock(\Laminas\InputFilter\Input::class);
        $uploadedFileCountInput->expects('getValidatorChain')->withNoArgs()->andReturn($validatorChain);
        $evidenceInputFilter->expects('get')->with('uploadNowRadio')->andReturn($uploadNowInput);
        $evidenceInputFilter->expects('get')->with('uploadedFileCount')->andReturn($uploadedFileCountInput);

        $mockForm->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);

        $formActions = m::mock(ElementInterface::class);
        $formActions->shouldAllowMockingMethod('has')->expects('has')->with('saveAndContinue')->andReturn(true);
        $formActions->shouldAllowMockingMethod('remove')->shouldReceive('remove')->once()->with('saveAndContinue')->andReturnNull();
        $get = m::mock();
        $formActions->shouldAllowMockingMethod('get')->expects('get')->with('save')->andReturn($get);
        $get->shouldReceive('setLabel')->with('internal.save.button')->once()->andReturnNull();

        $mockForm->expects('has')->with('form-actions')->andReturn(true);
        $mockForm->shouldReceive('get')->with('form-actions')->twice()->andReturn($formActions);
        $uploadNowRadioElement = m::mock(\Laminas\Form\Element\Radio::class)
            ->shouldReceive('setName')->with('uploadNow')->once()->andReturnSelf()
            ->shouldReceive('getValueOptions')->once()->withNoArgs()->andReturn([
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

        $mockForm->shouldReceive('get')
            ->with('evidence')
            ->andReturn($evidenceFieldset)
            ->once();

        $this->formHelper->expects('createFormWithRequest')
            ->with('Lva\FinancialEvidence', $request)
            ->andReturn($mockForm)
            ->shouldReceive('remove')
            ->with($mockForm, 'evidence->uploadNow')
            ->once()
            ->andReturnNull();

        $form = $this->sut->getForm($request);

        $this->assertSame($mockForm, $form);
    }
}
