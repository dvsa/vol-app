<?php

declare(strict_types=1);

namespace CommonTest\Form\View\Helper;

use Common\Form\Elements\Types\AttachFilesButton;
use Common\Form\Elements\Validators\Messages\FormElementMessageFormatter;
use Common\Form\Elements\Validators\Messages\FormElementMessageFormatterFactory;
use Common\Form\View\Helper as CommonHelper;
use Common\Form\View\Helper\FormRow;
use Common\Test\MockeryTestCase;
use Common\Test\MocksServicesTrait;
use Laminas\Form\Element;
use Laminas\Form\View\Helper as LaminasHelper;
use Laminas\I18n\Translator\Translator;
use Laminas\I18n\Translator\TranslatorInterface;
use Laminas\I18n\View\Helper\Translate;
use Laminas\ServiceManager\ServiceManager;
use Laminas\Validator\ValidatorPluginManager;
use Laminas\View\Helper\Doctype;
use Laminas\View\HelperPluginManager;
use Laminas\View\Renderer\PhpRenderer;
use Mockery\MockInterface;
use Mockery as m;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Container\ContainerInterface;

#[\PHPUnit\Framework\Attributes\CoversClass(\Common\Form\View\Helper\FormRow::class)]
#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
final class FormRowTest extends MockeryTestCase
{
    use MocksServicesTrait;

    protected const string VALIDATOR_MANAGER = 'ValidatorManager';

    protected const string AN_ELEMENT_NAME = 'AN ELEMENT NAME';

    protected const string AN_EMPTY_FIELD = '<div class="field "></div>';

    protected const string AN_EMPTY_STRING = '';

    /**
     * @var FormRow|null
     */
    protected $sut;

    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeIsCallable(): void
    {
        // Setup
        $this->setUpSut();

        // Assert
        $this->assertIsCallable([$this->sut, '__invoke']);
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeClassicNoLabel(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement('Text', ['label' => null]);
        $element->setMessages(['Message']);

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertMatchesRegularExpression(
            '/^<div class="validation-wrapper"><div class="field ">(.*)<\/div><\/div>$/',
            $result
        );
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeClassicWithId(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement();
        $element->setAttribute('id', 'test');

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertMatchesRegularExpression('/^<div class="field "><label(.*)>(.*)<\/label>(.*)<\/div>$/', $result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeClassicWithPartial(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement();

        // Execute
        $result = $this->sut->__invoke($element, null, null, 'partial');

        // Assert
        $this->assertMatchesRegularExpression('/^<div class="field "><\/div>$/', $result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Group('questionable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersActionButton(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement(\Common\Form\Elements\InputFilters\ActionButton::class);

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertMatchesRegularExpression('/^$/', $result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Group('questionable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersNoRender(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement(\Common\Form\Elements\InputFilters\NoRender::class);

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertMatchesRegularExpression('/^$/', $result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersTable(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement(\Common\Form\Elements\Types\Table::class);
        $mockTable = $this->getMockBuilder(\Common\Service\Table\TableBuilder::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['render'])
            ->getMock();
        $mockTable
            ->method('render')
            ->willReturn('<table></table>');
        $element->setTable($mockTable);

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertMatchesRegularExpression('/^<div class="field "><table><\/table><\/div>$/', $result);
    }

    public function testTrafficAreaSetHasHeadingAndTextWithoutLabel(): void
    {
        $this->setUpSut();
        $element = $this->setUpElement(
            \Common\Form\Elements\Types\TrafficAreaSet::class,
            [
                'label' => 'Traffic area',
                'hint' => null,
                'label-as-heading' => true,
                'supplementary-content' => '<p>More about traffic areas</p>',
                'supplementary-content-position' => 'below',
            ]
        );
        $element->setValue('Eastern &amp; Western');
        $this->viewHelperPluginManager()->get('form_element')->setView($this->phpRenderer());

        $result = $this->sut->__invoke($element);

        $this->assertStringContainsString('<h2 class="legend">Traffic area</h2>', $result);
        $this->assertStringContainsString(
            '<div class="label">Eastern &amp;amp; Western</div><p>More about traffic areas</p>',
            $result
        );
        $this->assertStringNotContainsString('<label', $result);
        $this->assertStringNotContainsString('aria-describedby', $result);
        $this->assertStringNotContainsString('-hint', $result);
    }

    public function testTrafficAreaSelectHasLabelAndSupplementaryContent(): void
    {
        $this->setUpSut();
        $element = $this->setUpElement('Select', [
            'label' => 'Traffic area',
            'hint' => null,
            'supplementary-content' => '<p>More about traffic areas</p>',
            'value_options' => ['E' => 'Eastern'],
        ]);
        $element->setAttribute('id', 'trafficArea');
        $this->viewHelperPluginManager()->setService('formselect', new LaminasHelper\FormSelect());
        $this->viewHelperPluginManager()->get('form_element')->setView($this->phpRenderer());

        $result = $this->sut->__invoke($element);

        $this->assertStringContainsString('<label for="trafficArea">Traffic area</label>', $result);
        $this->assertStringContainsString('<p>More about traffic areas</p><select', $result);
        $this->assertStringNotContainsString('aria-describedby', $result);
        $this->assertStringNotContainsString('-hint', $result);
    }

    public function testLabelAsHeadingIsReusableAndEscapesHtml(): void
    {
        $this->setUpSut();
        $element = $this->setUpElement('Text', ['label' => 'A & B', 'hint' => null, 'label-as-heading' => true]);
        $this->viewHelperPluginManager()->setService('formtext', new LaminasHelper\FormText());
        $this->viewHelperPluginManager()->get('form_element')->setView($this->phpRenderer());

        $result = $this->sut->__invoke($element);

        $this->assertStringContainsString('<h2 class="legend">A &amp; B</h2>', $result);
        $this->assertStringContainsString('<input', $result);
        $this->assertStringNotContainsString('<label', $result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersSingleCheckbox(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement(\Common\Form\Elements\InputFilters\SingleCheckbox::class);
        $element->setLabelOption('always_wrap', true);
        $this->viewHelperPluginManager()->setService(
            'formcheckbox',
            static fn() => '<div class="govuk-form-group"><div class="govuk-checkboxes govuk-checkboxes--small"></div></div>'
        );
        $this->viewHelperPluginManager()->get('form_element')->setView($this->phpRenderer());

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertSame(
            '<div class="field "><p id="test-hint" class="hint govuk-hint">Hint</p>' .
            '<div class="govuk-form-group"><div class="govuk-checkboxes govuk-checkboxes--small"></div></div></div>',
            $result
        );
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersCheckbox(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement(
            \Common\Form\Elements\InputFilters\Checkbox::class,
            [
                'label_options' => [
                    'label_position' => 'append',
                ],
            ]
        );
        $this->viewHelperPluginManager()->setService(
            'formcheckbox',
            static fn() => '<div class="govuk-form-group"><div class="govuk-checkboxes"></div></div>'
        );
        $this->viewHelperPluginManager()->get('form_element')->setView($this->phpRenderer());

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertSame(
            '<div class="field "><p id="test-hint" class="hint govuk-hint">Hint</p>' .
            '<div class="govuk-form-group"><div class="govuk-checkboxes"></div></div></div>',
            $result
        );
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendesrRadioNoAttribute(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement('Radio');

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertMatchesRegularExpression('/^<fieldset><legend>(.*)<\/legend><\/fieldset>$/', $result);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('choiceFieldsetDescriptionsProvider')]
    public function testChoiceFieldsetPreservesDescriptions(
        string $type,
        ?string $hint,
        array $messages,
        string $configuredDescription,
        string $expectedDescription
    ): void {
        $this->setUpSut();
        $renderer = $this->phpRenderer();
        $helpers = $this->viewHelperPluginManager();
        $helpers->get(Doctype::class)->shouldReceive('isXhtml')->once()->withNoArgs()->andReturn(false);
        $helpers->get('form_element')->setView($renderer);
        $choiceHelper = $type === 'Radio' ? new CommonHelper\FormRadio() : new LaminasHelper\FormMultiCheckbox();
        $choiceHelper->setView($renderer);
        $helpers->setService($type === 'Radio' ? 'formradio' : 'formmulticheckbox', $choiceHelper);
        $element = $this->setUpElement($type, [
            'hint' => $hint,
            'fieldset-attributes' => [
                'class' => 'choice-group',
                'aria-describedby' => $configuredDescription,
            ],
            'value_options' => [
                [
                    'value' => 'A',
                    'label' => 'First option',
                    'hint' => 'Option hint',
                    'attributes' => ['id' => 'first-option'],
                ],
                ['value' => 'B', 'label' => 'Second option', 'attributes' => ['id' => 'second-option']],
            ],
        ], ['id' => 'choice']);
        $element->setMessages($messages);

        $markup = $this->sut->__invoke($element);
        $document = new \DOMDocument();
        $document->loadHTML($markup);
        $xpath = new \DOMXPath($document);

        $this->assertSame(
            $expectedDescription,
            $xpath->evaluate('string(//fieldset/@aria-describedby)')
        );
        $this->assertSame('choice-group', $xpath->evaluate('string(//fieldset/@class)'));
        if ($messages !== []) {
            $this->assertSame(1, $xpath->query('//*[@id="choice-error"]')->length);
            foreach ($xpath->query('//input[@type="radio" or @type="checkbox"]') as $input) {
                $this->assertContains('choice-error', explode(' ', $input->getAttribute('aria-describedby')));
            }
        } else {
            $this->assertStringNotContainsString('choice-error', $markup);
        }
    }

    public static function choiceFieldsetDescriptionsProvider(): \Iterator
    {
        foreach (['Radio', 'MultiCheckbox'] as $type) {
            yield $type . ' hint and error' => [$type, 'Hint', ['Required'], '', 'choice-hint choice-error'];
            yield $type . ' error without hint' => [$type, null, ['Required'], '', 'choice-error'];
            yield $type . ' configured description' => [
                $type, 'Hint', ['Required'], 'custom-description', 'custom-description choice-hint choice-error',
            ];
            yield $type . ' no duplicate descriptions' => [
                $type, 'Hint', ['Required'], 'choice-hint choice-error', 'choice-hint choice-error',
            ];
            yield $type . ' hint without error' => [$type, 'Hint', [], '', 'choice-hint'];
            yield $type . ' no descriptions' => [$type, null, [], '', ''];
        }
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersRadioLegendAttribute(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement(
            'Radio',
            [
                "legend-attributes" => [
                    'class' => 'A_CLASS',
                ],
            ]
        );

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertMatchesRegularExpression('/^<fieldset><legend class="A_CLASS">(.*)<\/legend><\/fieldset>$/', $result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersRadioWithDataGroupAttribute(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement(
            'Radio',
            [
                "fieldset-data-group" => 'data-group',
            ]
        );

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertMatchesRegularExpression('/^<fieldset data-group="data-group"><legend>(.*)<\/legend><\/fieldset>$/', $result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersRadioWithInlineAttribute(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement(
            'Radio',
            [
                "fieldset-attributes" => [
                    "class"      => "inline",
                    "data-group" => "data-group",
                ],
            ]
        );

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertMatchesRegularExpression('/^<fieldset class="inline" data-group="data-group"><legend>(.*)<\/legend><\/fieldset>$/', $result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Group('formRow')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersCsrfElement(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement(
            'Csrf',
            [
                'csrf_options' => [
                    'messageTemplates' => [
                        'notSame' => 'csrf-message',
                    ],
                    'timeout'          => 600,
                ],
                'name'         => 'security',
            ],
            ['id' => 'security']
        );

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertSame('<label for="security">Label</label>', $result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Group('formRow')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersVisuallyHiddenElement(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement(
            'Text',
            [
                'name' => 'text',
            ],
            ['class' => 'govuk-visually-hidden']
        );

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertMatchesRegularExpression('/^<div class="field govuk-visually-hidden">(.*)<\/div>$/', $result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Group('formRow')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersHiddenElement(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement(
            'Hidden',
            [
                'name' => 'hidden',
            ],
            ['class' => 'govuk-visually-hidden']
        );

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertSame('<label for="test">Label</label>', $result);
    }

    public function renderRadioProvider(): array
    {
        return [
            [null],
            [["class" => ""]],
        ];
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersWithRenderAsFieldset(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement();
        $element->setOption('render_as_fieldset', true);

        // Execute
        $markup = $this->sut->__invoke($element);

        // Assert
        $this->assertSame(
            '<fieldset class="fieldset--primary" aria-describedby="test-hint"><legend>Label</legend>'
            . '<p id="test-hint" class="hint govuk-hint">Hint</p></fieldset>',
            $markup
        );
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function invokePreservesExistingDescribedByForFieldsetHint(): void
    {
        $this->setUpSut();
        $element = $this->setUpElement();
        $element->setAttribute('aria-describedby', 'existing-description');
        $element->setOption('render_as_fieldset', true);

        $markup = $this->sut->__invoke($element);

        $this->assertStringContainsString('aria-describedby="existing-description"', $markup);
        $this->assertStringContainsString('<p id="test-hint" class="hint govuk-hint">Hint</p>', $markup);
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersReadonlyElement(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement(
            \Common\Form\Elements\Types\ReadonlyElement::class,
            [
                'name'  => 'readonly',
                'label' => 'Foo',
            ],
            []
        );
        $element->setValue('Bar');

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertSame('<div class="field read-only "><p>Foo<br><b>Bar</b></p></div>', $result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersDateSelectElement(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement(
            'DateSelect',
            [
                'name'         => 'date',
                'label'        => 'Foo',
                'label-suffix' => 'unit_LabelSfx',
            ],
            []
        );

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertSame(
            '<div class="field "><fieldset class="date" aria-describedby="test-hint"><legend>Foo unit_LabelSfx</legend>'
            . '<p id="test-hint" class="hint govuk-hint">Hint</p></fieldset></div>',
            $result
        );
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersDateSelectWithFieldsetClass(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement(
            'DateSelect',
            [
                'name'          => 'date',
                'label'         => 'Foo',
                'fieldsetClass' => 'user',
                'hint'          => null,
            ],
            []
        );

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertSame('<div class="field "><fieldset class="user"><legend>Foo</legend></fieldset></div>', $result);
    }

    public function testDateErrorUsesFieldsetLabelAndRestoresIt(): void
    {
        $this->setUpSut();
        $this->viewHelperPluginManager()->get('form_element')->setView($this->phpRenderer());
        $dateHelper = new CommonHelper\FormDateSelect();
        $dateHelper->setView($this->phpRenderer());
        $dateHelper->setTranslator($this->translator());
        $this->viewHelperPluginManager()->setService('formdateselect', $dateHelper);
        $this->viewHelperPluginManager()->setService('forminput', new LaminasHelper\FormInput());
        $element = $this->setUpElement('DateSelect', ['label' => 'Date of birth', 'short-label' => 'DOB'], ['id' => 'dob']);
        $element->setMessages(['dateIncomplete' => '{{fieldLabel}} must include a month']);
        $form = new \Common\Form\Form('person');
        $form->add($element);
        $summary = new CommonHelper\FormErrors(new FormElementMessageFormatter($this->translator()), $this->translator());
        $summary->setView($this->phpRenderer());

        $markup = $this->sut->__invoke($element);

        self::assertStringContainsString('Date of birth must include a month', $markup);
        self::assertStringContainsString('Date of birth must include a month', $summary->render($form));
        self::assertSame('Date of birth', $element->getLabel());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dateErrorPartsProvider')]
    public function testDateSummaryAndInputsUseRelevantParts(array $values, array $expectedParts, string $firstPart): void
    {
        $this->setUpSut();
        $this->viewHelperPluginManager()->get('form_element')->setView($this->phpRenderer());
        $dateHelper = new CommonHelper\FormDateSelect();
        $dateHelper->setView($this->phpRenderer());
        $dateHelper->setTranslator($this->translator());
        $this->viewHelperPluginManager()->setService('formdateselect', $dateHelper);
        $this->viewHelperPluginManager()->setService('forminput', new LaminasHelper\FormInput());

        $input = new \Common\InputFilter\PersonDateOfBirth('birthDate');
        $input->setValue($values);
        self::assertFalse($input->isValid());

        $element = $this->setUpElement('DateSelect', ['label' => 'Date of birth'], ['id' => 'dob']);
        $element->setValue($values);
        $element->setMessages($input->getMessages());
        $form = new \Common\Form\Form('person');
        $form->add($element);
        $summary = new CommonHelper\FormErrors(new FormElementMessageFormatter($this->translator()), $this->translator());
        $summary->setView($this->phpRenderer());

        // The summary is rendered before the form row on the page.
        $summaryMarkup = $summary->render($form);
        $rowMarkup = $this->sut->__invoke($element);
        $document = new \DOMDocument();
        $document->loadHTML($rowMarkup);
        $xpath = new \DOMXPath($document);

        self::assertStringContainsString('href="#dob_' . $firstPart . '"', $summaryMarkup);
        foreach (['day', 'month', 'year'] as $part) {
            $inputClass = $xpath->evaluate('string(//input[@id="dob_' . $part . '"]/@class)');
            self::assertSame(in_array($part, $expectedParts, true), str_contains($inputClass, 'govuk-input--error'));
            self::assertSame($values[$part], $xpath->evaluate('string(//input[@id="dob_' . $part . '"]/@value)'));
        }

        $inlineMessage = trim($xpath->evaluate('string(//p[contains(@class, "govuk-error-message")])'));
        $inlineMessage = preg_replace('/^Error:\s*/', '', $inlineMessage);
        self::assertStringContainsString($inlineMessage, $summaryMarkup);
    }

    public static function dateErrorPartsProvider(): array
    {
        return [
            'missing month' => [['day' => '1', 'month' => '', 'year' => '1990'], ['month'], 'month'],
            'missing year' => [['day' => '1', 'month' => '2', 'year' => ''], ['year'], 'year'],
            'missing day and year' => [['day' => '', 'month' => '2', 'year' => ''], ['day', 'year'], 'day'],
            'blank date' => [['day' => '', 'month' => '', 'year' => ''], ['day', 'month', 'year'], 'day'],
            'impossible date' => [['day' => '31', 'month' => '2', 'year' => '1990'], ['day', 'month', 'year'], 'day'],
            'invalid month' => [['day' => '1', 'month' => '13', 'year' => '1990'], ['month'], 'month'],
            'invalid year and day' => [['day' => 'ab', 'month' => '2', 'year' => '99'], ['day', 'year'], 'day'],
        ];
    }

    public function testSoleTraderDateValidationRendersMatchingSummaryAndInlineError(): void
    {
        $this->setUpSut();
        $this->viewHelperPluginManager()->get('form_element')->setView($this->phpRenderer());
        $dateHelper = new CommonHelper\FormDateSelect();
        $dateHelper->setView($this->phpRenderer());
        $dateHelper->setTranslator($this->translator());
        $this->viewHelperPluginManager()->setService('formdateselect', $dateHelper);
        $this->viewHelperPluginManager()->setService('forminput', new LaminasHelper\FormInput());

        $builder = new \Laminas\Form\Annotation\AttributeBuilder();
        $spec = \Laminas\Stdlib\ArrayUtils::iteratorToArray(
            $builder->getFormSpecification(\Common\Form\Model\Form\Lva\SoleTrader::class)
        );
        $spec['fieldsets'][0]['spec']['elements'] = array_values(array_filter(
            $spec['fieldsets'][0]['spec']['elements'],
            static fn(array $element): bool => $element['spec']['name'] === 'birthDate'
        ));
        $spec['fieldsets'] = [$spec['fieldsets'][0]];
        $spec['input_filter']['data'] = [
            'birthDate' => $spec['input_filter']['data']['birthDate'],
            'type' => $spec['input_filter']['data']['type'],
        ];
        $elements = new \Laminas\Form\FormElementManager(new ServiceManager());
        $elements->setAlias('DateSelect', \Common\Form\Elements\Custom\DateSelect::class);
        $elements->setInvokableClass(\Common\Form\Elements\Custom\DateSelect::class, \Common\Form\Elements\Custom\DateSelect::class);
        $factory = new \Laminas\Form\Factory($elements);
        $filters = new \Laminas\Filter\FilterPluginManager(new ServiceManager());
        $filters->setAlias('DateSelectNullifier', \Common\Filter\DateSelectNullifier::class);
        $filters->setInvokableClass(\Common\Filter\DateSelectNullifier::class, \Common\Filter\DateSelectNullifier::class);
        $factory->getInputFilterFactory()->getDefaultFilterChain()->setPluginManager($filters);
        $form = $factory->createForm($spec);
        $form->setData(['data' => ['birthDate' => ['day' => '1', 'month' => '', 'year' => '1990']]]);

        self::assertFalse($form->isValid());
        $form->prepare();
        $element = $form->get('data')->get('birthDate');
        $summary = new CommonHelper\FormErrors(new FormElementMessageFormatter($this->translator()), $this->translator());
        $summary->setView($this->phpRenderer());
        $summaryMarkup = $summary->render($form);
        $rowMarkup = $this->sut->__invoke($element);

        $document = new \DOMDocument();
        $document->loadHTML($rowMarkup);
        $xpath = new \DOMXPath($document);
        $inlineMessage = trim($xpath->evaluate('string(//p[contains(@class, "govuk-error-message")])'));
        $inlineMessage = preg_replace('/^Error:\s*/', '', $inlineMessage);

        self::assertStringContainsString('href="#dob_month"', $summaryMarkup);
        self::assertStringContainsString('must include a month', $inlineMessage);
        self::assertStringContainsString($inlineMessage, $summaryMarkup);
        self::assertStringContainsString('govuk-input--error', $xpath->evaluate('string(//input[@id="dob_month"]/@class)'));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dateFieldsetDescriptionsProvider')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeDescribesDateFieldsetErrors(
        ?string $hint,
        ?string $existingDescription,
        ?string $configuredDescription,
        array $messages,
        string $expectedDescription
    ): void {
        $this->setUpSut();
        $this->viewHelperPluginManager()->get('form_element')->setView($this->phpRenderer());
        $dateHelper = new CommonHelper\FormDateSelect();
        $dateHelper->setView($this->phpRenderer());
        $dateHelper->setTranslator($this->translator());
        $this->viewHelperPluginManager()->setService('formdateselect', $dateHelper);
        $this->viewHelperPluginManager()->setService('forminput', new LaminasHelper\FormInput());
        $element = $this->setUpElement('DateSelect', [
            'hint' => $hint,
            'fieldset-attributes' => ['aria-describedby' => $configuredDescription],
        ], ['id' => 'dob']);
        $element->setAttribute('aria-describedby', $existingDescription);
        $element->setMessages($messages);

        $markup = $this->sut->__invoke($element);

        $this->assertStringContainsString(
            '<fieldset class="date" aria-describedby="' . $expectedDescription . '">',
            html_entity_decode($markup, ENT_QUOTES, 'UTF-8')
        );
        if ($messages !== []) {
            $this->assertSame(1, substr_count($markup, 'id="dob-error"'));
        } else {
            $this->assertStringNotContainsString('dob-error', $markup);
        }
    }

    public static function dateFieldsetDescriptionsProvider(): array
    {
        return [
            'hint only' => ['Hint', null, null, [], 'dob-hint'],
            'hint and error' => ['Hint', null, null, ['Invalid date'], 'dob-hint dob-error'],
            'multiple errors' => ['Hint', null, null, ['Invalid date', 'Required date'], 'dob-hint dob-error'],
            'error without hint' => [null, null, null, ['Invalid date'], 'dob-error'],
            'existing description' => ['Hint', 'existing-description', null, ['Invalid date'], 'existing-description dob-error'],
            'configured description' => ['Hint', null, 'configured-description', ['Invalid date'], 'configured-description dob-error'],
            'no duplicate error ID' => ['Hint', 'dob-hint dob-error', null, ['Invalid date'], 'dob-hint dob-error'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersDateTimeSelectElement(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement(
            'DateTimeSelect',
            [
                'name'  => 'date',
                'label' => 'Foo',
            ],
            []
        );

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertSame(
            '<div class="field "><fieldset class="date" aria-describedby="test-hint"><legend>Foo</legend>'
            . '<p id="test-hint" class="hint govuk-hint">Hint</p></fieldset></div>',
            $result
        );
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersAttachFilesButtonElement(): void
    {
        // Setup
        $this->setUpSut();
        $element = new AttachFilesButton('files');
        $element->setOptions(
            [
                'type'  => AttachFilesButton::class,
                'label' => 'Label',
                'hint'  => 'Hint',
            ]
        );
        $element->setAttributes(
            ['class' => 'fileUploadTest']
        );

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertSame('<div class=""><label for="files">Label</label></div>', $result);
    }

    public function testAttachFilesButtonErrorHasVisibleValidationWrapper(): void
    {
        $this->setUpSut();
        $helpers = $this->viewHelperPluginManager();
        $helpers->setService('formfile', new LaminasHelper\FormFile());
        $helpers->get('form_element')->setView($this->phpRenderer());
        $element = new AttachFilesButton('files');
        $element->setOptions(['value' => 'Choose file', 'hint' => 'File hint']);
        $element->setAttribute('class', 'js-visually-hidden');
        $element->setMessages(['fileCountTooFew' => 'Upload the advert']);

        $markup = $this->sut->__invoke($element);
        self::assertStringContainsString('class="validation-wrapper"', $markup);
        self::assertStringContainsString('Upload the advert', $markup);
        self::assertStringContainsString('id="files-error"', $markup);
        self::assertStringContainsString('aria-describedby="files-hint&#x20;files-error"', $markup);
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Group('questionable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeRendersSingleRadio(): void
    {
        // Setup
        $this->setUpSut();
        $element = $this->setUpElement('Radio', ['single-radio' => true]);

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertMatchesRegularExpression('/^$/', $result);
    }

    public static function allowWrapValuesThatCauseMarkupToBeWrappedDataProvider(): \Iterator
    {
        yield 'an empty string' => [''];
        yield 'a string true' => ['true'];
        yield 'a string false' => ['false'];
        yield 'a zero integer' => [0];
        yield 'a zero float' => [0.0];
        yield 'a integer string with the value one' => ['1'];
        yield 'a integer string with the value zero' => ['0'];
        yield 'an empty array' => [[]];
        yield 'an empty object' => [(object) []];
        yield 'null' => [null];
        yield 'true' => [true];
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\DataProvider('allowWrapValuesThatCauseMarkupToBeWrappedDataProvider')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeWrapsMarkupInAField($allowWrapAttributeValue): void
    {
        // Setup
        $this->setUpSut();
        $element = new Element(static::AN_ELEMENT_NAME);
        $element->setAttribute('allowWrap', $allowWrapAttributeValue);

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertSame(static::AN_EMPTY_FIELD, $result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('invokeIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function invokeDoesNotWrapMarkupInAFieldIfAllowWrapAttributeIsFalse(): void
    {
        // Setup
        $this->setUpSut();
        $element = new Element(static::AN_ELEMENT_NAME);
        $element->setAttribute('allowWrap', false);

        // Execute
        $result = $this->sut->__invoke($element);

        // Assert
        $this->assertSame(static::AN_EMPTY_STRING, $result);
    }

    private function setUpElement(string $type = 'Text', array $options = [], array $attributes = ['class' => 'class']): Element
    {
        if (!str_contains($type, '\\')) {
            $type = '\Laminas\Form\Element\\' . ucfirst($type);
        }

        $options = array_merge(
            [
                'type'  => $type,
                'label' => 'Label',
                'hint'  => 'Hint',
            ],
            $options
        );

        $element = new $type('test');
        $element->setOptions($options);
        $element->setAttributes($attributes);

        return $element;
    }

    #[\Override]
    protected function setUp(): void
    {
        $this->setUpServiceManager();
    }

    protected function setUpSut(): void
    {
        $this->sut = new CommonHelper\FormRow([]);
        $this->sut->setView($this->phpRenderer());
        $this->sut->setTranslator($this->translator());
    }

    protected function setUpFormElementErrors(ContainerInterface $serviceLocator): CommonHelper\FormElementErrors
    {
        return new CommonHelper\FormElementErrorsFactory()->__invoke($serviceLocator, CommonHelper\FormElementErrors::class);
    }

    #[\Override]
    protected function setUpDefaultServices(ServiceManager $serviceManager): ServiceManager
    {
        $serviceManager->setFactory(FormElementMessageFormatter::class, new FormElementMessageFormatterFactory());
        $serviceManager->setService(static::VALIDATOR_MANAGER, $this->setUpValidatorPluginManager());
        $serviceManager->setService('translator', $this->translator());
        $this->phpRenderer();
        return $serviceManager;
    }

    protected function phpRenderer(): MockObject|PhpRenderer
    {
        if (! $this->serviceManager->has(PhpRenderer::class)) {
            $instance = $this->createPartialMock(PhpRenderer::class, ['render']);
            $instance->method('render')->willReturn('');
            $this->serviceManager->setService(PhpRenderer::class, $instance);
            $instance->setHelperPluginManager($this->viewHelperPluginManager());
        }

        return $this->serviceManager->get(PhpRenderer::class);
    }

    protected function viewHelperPluginManager(): HelperPluginManager
    {
        if (! $this->serviceManager->has(HelperPluginManager::class)) {
            $container = m::mock(ContainerInterface::class);
            $instance = new HelperPluginManager($container);
            $translateHelper = new Translate();
            $translateHelper->setTranslator($this->translator());
            $instance->setService('translate', $translateHelper);
            $instance->setService('addTags', new \Common\View\Helper\AddTags());
            $instance->setService('form_label', new LaminasHelper\FormLabel());
            $instance->setService('form_element', new CommonHelper\FormElement());
            $instance->setService('form_text', new LaminasHelper\FormText());
            $instance->setService(Doctype::class, m::mock(Doctype::class));
            $formElementErrors = $this->setUpFormElementErrors($this->serviceManager);
            $formElementErrors->setView($this->phpRenderer());
            $instance->setService('form_element_errors', $formElementErrors);

            $this->serviceManager->setService(HelperPluginManager::class, $instance);
        }

        return $this->serviceManager->get(HelperPluginManager::class);
    }

    protected function translator(): Translator
    {
        if (! $this->serviceManager->has(TranslatorInterface::class)) {
            $instance = new Translator();
            $this->serviceManager->setService(TranslatorInterface::class, $instance);
        }

        return $this->serviceManager->get(TranslatorInterface::class);
    }

    protected function setUpValidatorPluginManager(): ValidatorPluginManager
    {
        return m::mock(ValidatorPluginManager::class);
    }
}
