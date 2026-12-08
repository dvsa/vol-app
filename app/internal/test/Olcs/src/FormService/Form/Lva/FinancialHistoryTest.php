<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva;

use Common\Form\Form;
use Common\Service\Helper\TranslationHelperService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\FinancialHistory;
use Laminas\Form\ElementInterface;

#[\PHPUnit\Framework\Attributes\CoversClass(\Olcs\FormService\Form\Lva\FinancialHistory::class)]
final class FinancialHistoryTest extends MockeryTestCase
{
    /** @var  FinancialHistory */
    protected $sut;

    /** @var  m\MockInterface|\Common\Service\Helper\FormHelperService */
    protected $formHelper;


    #[\Override]
    public function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);
        $translator = m::mock(TranslationHelperService::class);
        $this->sut = new FinancialHistory($this->formHelper, $translator);
    }

    public function testGetForm(): void
    {
        /** @var \Laminas\Http\Request $request */
        $request = m::mock(\Laminas\Http\Request::class);

        // Mocks
        $mockForm = m::mock(Form::class);

        $formActions = m::mock(Form::class);
        $get = m::mock(ElementInterface::class);
        $formActions->expects('get')->with('save')->andReturn($get);
        $get->shouldReceive('setLabel')->with('internal.save.button')->once()->andReturnNull();

        $mockForm->expects('get')->with('form-actions')->andReturn($formActions);

        $this->formHelper->expects('createFormWithRequest')
            ->with('Lva\FinancialHistory', $request)
            ->andReturn($mockForm);

        $form = $this->sut->getForm($request, []);

        $this->assertSame($mockForm, $form);
    }
}
