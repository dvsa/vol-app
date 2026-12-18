<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva\People\SoleTrader;

use Common\Form\Element\DynamicMultiCheckbox;
use Common\Form\Element\DynamicRadio;
use Common\Form\Element\DynamicSelect;
use Common\Form\Form;
use Common\FormService\FormServiceManager;
use Common\Service\Helper\FormHelperService;
use Common\Service\Lva\PeopleLvaService;
use Common\Service\Translator\TranslationLoader;
use Laminas\Form\ElementInterface;
use Laminas\I18n\Translator\LoaderPluginManager;
use Laminas\Mvc\Service\ServiceManagerConfig;
use Laminas\ServiceManager\ServiceManager;
use Olcs\FormService\Form\Lva\People\SoleTrader\ApplicationSoleTrader;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\People\SoleTrader\ApplicationSoleTrader as Sut;
use OlcsTest\FormService\Form\Lva\Traits\ButtonsAlterations;
use Laminas\ServiceManager\ServiceLocatorInterface;
use LmcRbacMvc\Service\AuthorizationService;
use Laminas\Form\Element;

final class ApplicationSoleTraderTest extends MockeryTestCase
{
    use ButtonsAlterations;
    use AutocompleteAssertions;

    private ApplicationSoleTrader $sut;

    private FormHelperService&m\MockInterface $formHelper;

    private PeopleLvaService&m\MockInterface $peopleLvaService;

    #[\Override]
    public function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);

        /** @var FormServiceManager fsm */
        $fsm = m::mock(\Common\FormService\FormServiceManager::class)->makePartial();

        $this->peopleLvaService = m::mock(PeopleLvaService::class);

        $this->sut = new Sut($this->formHelper, m::mock(AuthorizationService::class), $this->peopleLvaService);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('noDisqualifyProvider')]
    public function testGetFormNoDisqualify(array $params): void
    {
        $params['canModify'] = true;

        $formActions = m::mock(ElementInterface::class);
        $formActions->shouldAllowMockingMethod('has')->expects('has')->with('disqualify')->andReturn(true);
        $formActions->shouldAllowMockingMethod('remove')->shouldReceive('remove')->once()->with('disqualify')->andReturnNull();

        $form = m::mock(Form::class);
        if ($params['location'] === 'external') {
            $person = $this->createPersonFieldset();
            $form->shouldReceive('get')->once()->with('data')->andReturn($person);
        }

        $form->expects('has')->with('form-actions')->andReturn(true);
        $form->shouldReceive('get')->with('form-actions')->times(5)->andReturn($formActions);

        $this->formHelper->shouldReceive('createForm')->once()
            ->with('Lva\SoleTrader')
            ->andReturn($form);

        $this->mockAlterButtons($form, $this->formHelper, $formActions);

        $this->sut->getForm($params);
        if (isset($person)) {
            $this->assertPersonAutocomplete($person);
        }
    }

    public function testGetForm(): void
    {
        $params = [
            'location' => 'internal',
            'personId' => 123,
            'isDisqualified' => false,
            'canModify' => true,
            'disqualifyUrl' => 'foo'
        ];

        $formActions = m::mock(ElementInterface::class)
            ->shouldAllowMockingMethod('get')->expects('get')
            ->with('disqualify')
            ->andReturn(
                m::mock()
                    ->shouldReceive('setValue')
                    ->with('foo')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->getMock();

        $form = m::mock(Form::class);

        $form->shouldReceive('get')->with('form-actions')->times(5)->andReturn($formActions);

        $this->formHelper->shouldReceive('createForm')->once()
            ->with('Lva\SoleTrader')
            ->andReturn($form);

        $this->mockAlterButtons($form, $this->formHelper, $formActions);

        $this->sut->getForm($params);
    }

    public function testGetFormCantModify(): void
    {
        $params = [
            'location' => 'internal',
            'personId' => 123,
            'isDisqualified' => false,
            'canModify' => false,
            'disqualifyUrl' => 'foo',
            'orgType' => 'bar'
        ];

        $formActions = m::mock(ElementInterface::class)
            ->shouldAllowMockingMethod('get')->expects('get')
            ->with('disqualify')
            ->andReturn(
                m::mock()
                    ->shouldReceive('setValue')
                    ->with('foo')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->getMock();

        $formActions->shouldAllowMockingMethod('has')->expects('has')->with('cancel')->andReturn(true);
        $formActions->shouldAllowMockingMethod('remove')->shouldReceive('remove')->once()->with('cancel')->andReturnNull();
        $formActions->shouldAllowMockingMethod('get')->shouldReceive('get')
            ->with('save')
            ->andReturn(
                m::mock(Element::class)
                    ->shouldReceive('setLabel')
                    ->with('lva.external.return.link')
                    ->once()
                    ->andReturnNull()
                    ->shouldReceive('removeAttribute')
                    ->with('class')
                    ->once()
                    ->andReturnNull()
                    ->shouldReceive('setAttribute')
                    ->with('class', 'govuk-button govuk-button--secondary')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->times(3)
            ->getMock();

        $form = m::mock(\Common\Form\Form::class);

        $form->expects('has')->with('form-actions')->andReturn(true);
        $form->shouldReceive('get')->with('form-actions')->times(5)->andReturn($formActions);

        $this->formHelper->shouldReceive('createForm')->once()
            ->with('Lva\SoleTrader')
            ->andReturn($form);

        $this->peopleLvaService->shouldReceive('lockPersonForm')
            ->once()
            ->with($form, 'bar')
            ->andReturnNull();

        $this->sut->getForm($params);
    }

    /**
     * @return \Iterator<(int | string), array<array<(int | string | true | null)>>>
     *
     * @psalm-return list{list{array{location: 'external'}}, list{array{location: 'internal', personId: null}}, list{array{location: 'internal', personId: 123, isDisqualified: true}}}
     */
    public static function noDisqualifyProvider(): \Iterator
    {
        yield [
            ['location' => 'external']
        ];
        yield [
            [
                'location' => 'internal',
                'personId' => null
            ]
        ];
        yield [
            [
                'location' => 'internal',
                'personId' => 123,
                'isDisqualified' => true
            ]
        ];
    }
}
