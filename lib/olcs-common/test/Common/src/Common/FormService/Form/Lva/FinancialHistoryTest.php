<?php

declare(strict_types=1);

namespace CommonTest\Common\FormService\Form\Lva;

use Common\Form\Elements\InputFilters\SingleCheckbox;
use Common\Form\Elements\Types\HtmlTranslated;
use Common\Form\Form;
use Common\FormService\Form\Lva\FinancialHistory;
use Common\FormService\FormServiceManager;
use Common\RefData;
use Common\Service\Helper\FormHelperService;
use Common\Service\Helper\TranslationHelperService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Form\Fieldset;
use Laminas\Http\Request;
use Laminas\Form\FieldsetInterface;

final class FinancialHistoryTest extends MockeryTestCase
{
    public TranslationHelperService&m\MockInterface $translator;
    private FinancialHistory $sut;

    private FormHelperService&m\MockInterface $formHelper;

    #[\Override]
    protected function setUp(): void
    {
        $this->formHelper = m::mock(FormHelperService::class);
        $this->translator = m::mock(TranslationHelperService::class);
        $fsm = m::mock(FormServiceManager::class)->makePartial();

        $this->sut = new FinancialHistory($this->formHelper, $this->translator);
    }

    public function testGetForm(): void
    {
        /** @var Request|m\Mock $request */
        $request = m::mock(Request::class);

        $mockForm = m::mock(Form::class);

        $this->formHelper->expects('createFormWithRequest')
            ->with('Lva\FinancialHistory', $request)
            ->andReturn($mockForm);

        $form = $this->sut->getForm($request, []);

        $this->assertSame($mockForm, $form);
    }

    /**
     * @param $lva
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('lvaDataProvider')]
    public function testGetFormWithNiFlagSetToY($lva): void
    {
        /** @var Request|m\Mock $request */
        $request = m::mock(Request::class);

        // Mocks
        $mockConfirmationLabel = m::mock(SingleCheckbox::class);
        $mockConfirmationLabel->expects('setLabel')
            ->with('application_previous-history_financial-history.insolvencyConfirmation.title.ni')
            ->andReturnSelf();

        $mockDataFieldset = m::mock(Fieldset::class);
        $mockDataFieldset->expects('get')->with('financialHistoryConfirmation')->andReturn(
            m::mock(FieldsetInterface::class)->expects('get')->with('insolvencyConfirmation')->andReturn($mockConfirmationLabel)
                ->getMock()
        );

        $mockForm = m::mock(Form::class);
        $mockForm->expects('get')
            ->with('data')
            ->andReturn($mockDataFieldset);

        $this->formHelper->expects('createFormWithRequest')
            ->with('Lva\FinancialHistory', $request)
            ->andReturn($mockForm);

        $form = $this->sut->getForm(
            $request,
            [
                'lva' => $lva,
                'niFlag' => 'Y',
            ]
        );

        $this->assertSame($mockForm, $form);
    }

    /**
     * @return \Iterator<(int | string), mixed>
     */
    public static function lvaDataProvider(): \Iterator
    {
        yield ['variation'];
        yield ['application'];
    }

    /**
     *
     * @param string $organisationType one of RefData::ORG_TYPE_*
     * @param string $personDescription the type of person ("Person", "Director", "Partner")
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideDirectorChangeWordingVariations')]
    public function testGetFormForDirectorChange($organisationType, $personDescription): void
    {
        /** @var Request|m\Mock $request */
        $request = m::mock(Request::class);

        /** @var Form|m\Mock $mockForm */
        $mockForm = m::mock(Form::class);

        /** @var Fieldset|m\Mock $mockDataFieldset */
        $mockDataFieldset = m::mock(Fieldset::class);

        /** @var HtmlTranslated|m\Mock $mockHasAnyPersonElement */
        $mockHasAnyPersonElement = m::mock(HtmlTranslated::class);

        $this->formHelper->expects('createFormWithRequest')
            ->with('Lva\FinancialHistory', $request)
            ->andReturn($mockForm);

        $this->formHelper->shouldReceive('remove')->once()->with($mockForm, 'data->financeHint')->andReturnNull();
        $this->formHelper->shouldReceive('remove')->once()->with($mockForm, 'data->financialHistoryConfirmation')
            ->andReturnNull();

        $mockForm->expects('get')->with('data')->andReturn($mockDataFieldset);
        $mockDataFieldset->expects('get')->with('hasAnyPerson')->andReturn($mockHasAnyPersonElement);
        $mockHasAnyPersonElement
            ->shouldReceive('setTokens')
            ->with([[sprintf('Has the new %s been:', $personDescription)]])
            ->once()
            ->andReturnNull();

        $this->translator->expects('translate')->andReturn([sprintf('Has the new %s been:', $personDescription)]);

        $form = $this->sut->getForm(
            $request,
            ['variationType' => RefData::VARIATION_TYPE_DIRECTOR_CHANGE, 'organisationType' => $organisationType]
        );

        $this->assertSame($mockForm, $form);
    }

    /**
     * @return \Iterator<(int | string), array<string>>
     *
     * @psalm-return list{list{'org_t_rc', 'director'}, list{'org_t_st', 'person'}, list{'org_t_llp', 'partner'}, list{'org_t_p', 'partner'}, list{'org_t_pa', 'person'}, list{'org_t_ir', 'person'}, list{'anything-else', 'person'}}
     */
    public static function provideDirectorChangeWordingVariations(): \Iterator
    {
        yield [RefData::ORG_TYPE_REGISTERED_COMPANY, 'director'];
        yield [RefData::ORG_TYPE_SOLE_TRADER, 'person'];
        yield [RefData::ORG_TYPE_LLP, 'partner'];
        yield [RefData::ORG_TYPE_PARTNERSHIP, 'partner'];
        yield [RefData::ORG_TYPE_OTHER, 'person'];
        yield [RefData::ORG_TYPE_IRFO, 'person'];
        yield ['anything-else', 'person'];
    }
}
