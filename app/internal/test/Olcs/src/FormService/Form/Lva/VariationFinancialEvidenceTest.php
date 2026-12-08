<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Common\Form\Form;
use Common\Service\Helper\TranslationHelperService;
use Common\Service\Helper\UrlHelperService;
use Common\Validator\ValidateIf;
use Laminas\Form\ElementInterface;
use Laminas\InputFilter\InputFilter;
use Laminas\ServiceManager\ServiceLocatorInterface;
use Laminas\Validator\ValidatorChain;
use Laminas\Validator\ValidatorPluginManager;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\VariationFinancialEvidence;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
#[\PHPUnit\Framework\Attributes\CoversClass(\Olcs\FormService\Form\Lva\VariationFinancialEvidence::class)]
final class VariationFinancialEvidenceTest extends MockeryTestCase
{
    /** @var  VariationFinancialEvidence */
    protected $sut;

    /** @var  m\MockInterface|\Common\Service\Helper\FormHelperService */
    protected $formHelper;
    /** @var  m\MockInterface */
    protected $urlHelper;
    /** @var  m\MockInterface */
    protected $translator;

    #[\Override]
    public function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);
        $fsm = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();
        $this->urlHelper = m::mock(UrlHelperService::class);
        $this->translator = m::mock(TranslationHelperService::class);
        $validatorPluginManager = m::mock(ValidatorPluginManager::class);
        $validatorPluginManager->expects('get')->with(ValidateIf::class)->andReturn($this->createMock(ValidateIf::class));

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
        $validatorChain->expects('attach')->andReturnNull();

        $inputFilter = m::mock(InputFilter::class);
        $inputFilter->shouldReceive('get')->times(4)->andReturnSelf();
        $inputFilter->shouldAllowMockingMethod('setRequired')->shouldReceive('setRequired')->with(false)->twice()->andReturnNull();
        $inputFilter->shouldAllowMockingMethod('getValidatorChain')->expects('getValidatorChain')->withNoArgs()->andReturn($validatorChain);

        $mockForm->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);

        $formActions = m::mock(ElementInterface::class);
        $formActions->shouldAllowMockingMethod('has')->expects('has')->with('saveAndContinue')->andReturn(true);
        $formActions->shouldAllowMockingMethod('remove')->shouldReceive('remove')->once()->with('saveAndContinue')->andReturnNull();
        $get = m::mock();
        $formActions->shouldAllowMockingMethod('get')->expects('get')->with('save')->andReturn($get);
        $get->shouldReceive('setLabel')->with('internal.save.button')->once()->andReturnNull();

        $mockForm->expects('has')->with('form-actions')->andReturn(true);
        $mockForm->shouldReceive('get')->with('form-actions')->twice()->andReturn($formActions);
        $mockForm->shouldReceive('get')
            ->with('evidence')
            ->andReturn(
                m::mock(ElementInterface::class)
                    ->shouldAllowMockingMethod('get')->shouldReceive('get')
                    ->with('uploadNowRadio')
                    ->andReturn(
                        m::mock()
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
