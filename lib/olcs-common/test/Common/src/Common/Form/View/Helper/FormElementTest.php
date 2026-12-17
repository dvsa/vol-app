<?php

declare(strict_types=1);

namespace CommonTest\Form\View\Helper;

use Common\Form\Elements\InputFilters\ActionLink;
use Common\Form\Elements\Types\AttachFilesButton;
use Common\Form\Elements\Types\GuidanceTranslated;
use Common\Form\Elements\Types\Html;
use Common\Form\Elements\Types\HtmlTranslated;
use Common\Form\Elements\Types\Table;
use Common\Form\Elements\Types\TermsBox;
use Common\Form\Elements\Types\TrafficAreaSet;
use Common\Form\Elements\Validators\Messages\FormElementMessageFormatter;
use Common\Form\Model\Form\Lva\Fieldset\TrafficArea;
use Common\Form\View\Helper\FormElement;
use Common\Form\View\Helper\FormElementErrors;
use Common\Form\View\Helper\FormPlainText;
use Common\View\Helper\LinkNewWindow;
use CommonTest\Common\Util\DummyTranslator;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Container\ContainerInterface;
use Laminas\I18n\View\Helper\Translate;
use Laminas\View\Helper\Doctype;
use Laminas\View\Helper\Url;
use Laminas\View\Renderer\PhpRenderer;
use Mockery as m;
use Laminas\View\HelperPluginManager;
use Laminas\View\Renderer\JsonRenderer;
use Laminas\Form\View\Helper;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
final class FormElementTest extends m\Adapter\Phpunit\MockeryTestCase
{
    protected const string A_HINT = 'A HINT';

    protected const string A_CUSTOM_CSS_CLASS = 'A_CSS_CLASS';

    /**
     * @var \Laminas\Form\Element
     */
    protected $element;

    /**
     * @param (mixed|string)[] $options
     *
     * @psalm-param array{route?: 'route', 'hint-below'?: 'HINT BELOW'|mixed, 'hint-class'?: mixed, 'hint-below-class'?: mixed} $options
     */
    private function prepareElement(string $type = 'Text', array $options = []): void
    {
        if (!str_contains($type, '\\')) {
            $type = '\Laminas\Form\Element\\' . ucfirst($type);
        }

        $options = array_merge(
            [
                'type' => $type,
                'label' => 'Label',
                'hint' => 'Hint',
            ],
            $options
        );

        $this->element = new $type('test');
        $this->element->setOptions($options);
        $this->element->setAttribute('class', 'class');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderWithNoRendererPlugin(): void
    {
        $this->prepareElement();
        $view = new JsonRenderer();

        $viewHelper = new FormElement();
        $viewHelper->setView($view);
        $viewHelper($this->element, 'formElement', '/');

        $this->expectOutputString('');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForTextElement(): void
    {
        $this->prepareElement();

        $viewHelper = $this->prepareViewHelper();

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputRegex(
            '/^<p id="test-hint" class="hint govuk-hint">(.*)<\/p><input type="text" name="(.*)" class="(.*)" id="(.*)" aria-describedby="test-hint" value="(.*)">$/'
        );
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForPlainTextElement(): void
    {
        $this->prepareElement(\Common\Form\Elements\Types\PlainText::class);

        $viewHelper = $this->prepareViewHelper();
        $this->element->setValue('plain');

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputRegex('/^plain$/');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForActionLinkElementWithRoute(): void
    {
        $options = ['route' => 'route'];
        $this->prepareElement(ActionLink::class, $options);

        $viewHelper = $this->prepareViewHelper();

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputRegex('/^<a href=".*" class="(.*)">(.*)<\/a>$/');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForActionLinkElementWithUrl(): void
    {
        $this->prepareElement(ActionLink::class);
        $this->element->setValue('url');

        $viewHelper = $this->prepareViewHelper();

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputRegex('/^<a href="(.*)" class="(.*)">(.*)<\/a>$/');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForActionLinkElementWithMaliciousUrl(): void
    {
        $this->prepareElement(ActionLink::class);
        $maliciousUrl = '<script>alert("url")</script>';
        $this->element->setValue($maliciousUrl);

        $viewHelper = $this->prepareViewHelper();

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputRegex(
            '/^<a href="' . preg_quote(
                htmlspecialchars($maliciousUrl, ENT_QUOTES, 'utf-8'),
                '/'
            ) . '" class="class">(.*)<\/a>$/'
        );
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForActionLinkElementWithTarget(): void
    {
        $this->prepareElement(ActionLink::class);
        $this->element->setValue('url');
        $this->element->setAttribute('target', '_blank');

        $viewHelper = $this->prepareViewHelper(['link.opens-new-window' => '(opens in new tab)']);

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputString('<a href="url" class="class" target="_blank">Label (opens in new tab)</a>');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForActionLinkElementWithTargetAndNoClass(): void
    {
        $this->prepareElement(ActionLink::class);
        $this->element->setValue('url');
        $this->element->setAttribute('class', null);
        $this->element->setAttribute('target', '_blank');

        $viewHelper = $this->prepareViewHelper(['link.opens-new-window' => '(opens in new tab)']);

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputString('<a href="url" class="govuk-link" target="_blank">Label (opens in new tab)</a>');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForActionLinkElementWithOtherTarget(): void
    {
        $this->prepareElement(ActionLink::class);
        $this->element->setValue('url');
        $this->element->setAttribute('target', '_parent');

        $viewHelper = $this->prepareViewHelper();

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputString('<a href="url" class="class" target="_parent">Label</a>');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForHtmlElement(): void
    {
        $this->prepareElement(Html::class);
        $this->element->setValue('<div></div>');

        $viewHelper = $this->prepareViewHelper();

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputRegex('/^<div><\/div>$/');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForTermsBoxElement(): void
    {
        $this->prepareElement(TermsBox::class);
        $this->element->setValue('foo');

        $viewHelper = $this->prepareViewHelper();

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputRegex('/^<div name="test" class="class&#x20;terms--box" id="test">foo<\/div>$/');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForTermsBoxElementWithoutClass(): void
    {
        $this->prepareElement(TermsBox::class);
        $this->element->setAttribute('class', null);
        $this->element->setValue('foo');

        $viewHelper = $this->prepareViewHelper();

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputRegex('/^<div name="test" class="&#x20;terms--box" id="test">foo<\/div>$/');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForHtmlTranslatedElement(): void
    {
        $this->prepareElement(HtmlTranslated::class);
        $this->element->setValue('some-translation-key');

        $translations = ['some-translation-key' => 'actual translated string'];
        $viewHelper = $this->prepareViewHelper($translations);

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputRegex('/^actual translated string$/');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForHtmlTranslatedElementWithoutValue(): void
    {
        $this->prepareElement(HtmlTranslated::class);

        $viewHelper = $this->prepareViewHelper([]);

        $markup = $viewHelper($this->element, 'formCollection', '/');

        $this->assertEmpty($markup);
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForHtmlTranslatedElementWithTokens(): void
    {
        $this->prepareElement(HtmlTranslated::class);
        $this->element->setValue('<div>%s and then %s</div>');
        $this->element->setTokens(['foo-key', 'bar-key']);

        $translations = [
            'foo-key' => 'foo string',
            'bar-key' => 'bar string'
        ];
        $viewHelper = $this->prepareViewHelper($translations);

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputRegex('/^<div>foo string and then bar string<\/div>$/');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForHtmlTranslatedElementWithTokensViaOptions(): void
    {
        $this->prepareElement(HtmlTranslated::class);
        $this->element->setValue('<div>%s and then %s</div>');
        $this->element->setOptions(['tokens' => ['foo-key', 'bar-key']]);

        $translations = [
            'foo-key' => 'foo string',
            'bar-key' => 'bar string'
        ];
        $viewHelper = $this->prepareViewHelper($translations);

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputRegex('/^<div>foo string and then bar string<\/div>$/');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForTableElement(): void
    {
        $this->prepareElement(Table::class);

        $mockTable = $this->getMockBuilder(\Common\Service\Table\TableBuilder::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['render'])
            ->getMock();

        $mockTable
            ->method('render')
            ->willReturn('<table></table>');

        $this->element->setTable($mockTable);

        $viewHelper = $this->prepareViewHelper();

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputRegex('/^<table><\/table>$/');
    }

    public function testRenderForTrafficAreaSet(): void
    {
        $this->prepareElement(TrafficAreaSet::class);

        $this->element
            ->setValue('<ABC>')
            ->setOption('hint-position', 'below');

        $viewHelper = $this->prepareViewHelper();

        $markup = $viewHelper($this->element, 'formCollection', '/');

        $this->assertSame(
            '<div class="label" aria-describedby="test-hint">&lt;ABC&gt;</div><div id="test-hint" class="hint govuk-hint">Hint</div>',
            $markup
        );
    }

    public function testRenderForTrafficAreaSetWithoutHint(): void
    {
        $this->prepareElement(TrafficAreaSet::class);

        $this->element->setValue('ABC');
        $this->element->setOption('hint', null);

        $viewHelper = $this->prepareViewHelper();

        $markup = $viewHelper($this->element, 'formCollection', '/');

        $this->assertSame(
            '<div class="label">ABC</div>',
            $markup
        );
    }

    public function testRenderForTrafficAreaSetWithSuffix(): void
    {
        $this->prepareElement(TrafficAreaSet::class);

        $this->element->setValue('ABC');
        $this->element->setOption('hint-suffix', '-foo');

        $viewHelper = $this->prepareViewHelper();

        $markup = $viewHelper($this->element, 'formCollection', '/');

        $this->assertSame(
            '<p id="test-hint" class="hint govuk-hint">Hint</p><div class="label" aria-describedby="test-hint">ABC</div>',
            $markup
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('trafficAreaVariants')]
    public function testTrafficAreaSupplementaryContentIsNotAHint(
        string $property,
        string $type,
        string $expectedContent
    ): void {
        $options = (new \ReflectionProperty(TrafficArea::class, $property))
            ->getAttributes(\Laminas\Form\Annotation\Options::class)[0]
            ->newInstance()
            ->getOptions();
        $this->prepareElement($type, array_merge(['hint' => null], $options));
        $this->element->setValue('Eastern');
        if ($property === 'trafficArea') {
            $this->element->setValueOptions(['Eastern' => 'Eastern']);
        }

        $viewHelper = $this->prepareViewHelper(['markup-traffic-area-help' => '<p><a href="/guide">More</a></p>']);
        $markup = $viewHelper($this->element, 'formCollection', '/');

        $this->assertStringContainsString($expectedContent, $markup);
        $this->assertStringNotContainsString('-hint', $markup);
        $this->assertStringNotContainsString('aria-describedby', $markup);
        $this->assertStringNotContainsString('class="hint', $markup);
    }

    public static function trafficAreaVariants(): array
    {
        return [
            'select' => ['trafficArea', 'Select', '<p><a href="/guide">More</a></p><select'],
            'set' => ['trafficAreaSet', TrafficAreaSet::class, '<div class="label">Eastern</div><p><a href="/guide">More</a></p>'],
        ];
    }

    public function testSupplementaryContentDoesNotReplaceErrorDescription(): void
    {
        $this->prepareElement('Select', ['hint' => null, 'supplementary-content' => '<p>More</p>']);
        $this->element->setMessages(['Message 1']);
        $viewHelper = $this->prepareViewHelper();

        $markup = $viewHelper($this->element, 'formCollection', '/');

        $this->assertStringContainsString('<p>More</p>', $markup);
        $this->assertStringContainsString('aria-describedby="test-error"', $markup);
        $this->assertStringNotContainsString('-hint', $markup);
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForGuidanceTranslatedElement(): void
    {
        $this->prepareElement(GuidanceTranslated::class);
        $this->element->setValue('some-translation-key');

        $translations = ['some-translation-key' => 'actual translated string'];
        $viewHelper = $this->prepareViewHelper($translations);

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputRegex('/^<div class="article">actual translated string<\/div>$/');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForGuidanceTranslatedElementWithoutValue(): void
    {
        $this->prepareElement(GuidanceTranslated::class);

        $viewHelper = $this->prepareViewHelper([]);

        $markup = $viewHelper($this->element, 'formCollection', '/');

        $this->assertEmpty($markup);
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForGuidanceTranslatedElementWithTokens(): void
    {
        $this->prepareElement(GuidanceTranslated::class);
        $this->element->setValue('<div>%s and then %s</div>');
        $this->element->setTokens(['foo-key', 'bar-key']);

        $translations = [
            'foo-key' => 'foo string',
            'bar-key' => 'bar string'
        ];
        $viewHelper = $this->prepareViewHelper($translations);

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputRegex('/^<div class="article"><div>foo string and then bar string<\/div><\/div>$/');
    }

    /**
     * @outputBuffering disabled
     */
    public function testRenderForGuidanceTranslatedElementWithTokensViaOptions(): void
    {
        $this->prepareElement(GuidanceTranslated::class);
        $this->element->setValue('<div>%s and then %s</div>');
        $this->element->setOptions(['tokens' => ['foo-key', 'bar-key']]);

        $translations = [
            'foo-key' => 'foo string',
            'bar-key' => 'bar string'
        ];
        $viewHelper = $this->prepareViewHelper($translations);

        echo $viewHelper($this->element, 'formCollection', '/');

        $this->expectOutputRegex('/^<div class="article"><div>foo string and then bar string<\/div><\/div>$/');
    }

    public function testRenderForAttachFilesButton(): void
    {
        $this->prepareElement(AttachFilesButton::class);

        $this->element->setValue('My Button');

        $viewHelper = $this->prepareViewHelper();

        $markup = $viewHelper($this->element, 'formCollection', '/');

        $expected = '<ul class="attach-action__list"><li class="attach-action"><label class="attach-action__label"> '
            . '<input type="file" name="test" class="class&#x20;attach-action__input" id="test" aria-describedby="test-hint">'
            . '</label>'
            . '<p id="test-hint" class="attach-action__hint">Hint</p></li></ul>';

        $this->assertSame(
            $expected,
            $markup
        );
    }

    public function testRenderForAttachFilesButtonWithNoClass(): void
    {
        $this->prepareElement(AttachFilesButton::class);

        $this->element->setValue('My Button');
        $this->element->setAttribute('class', null);

        $viewHelper = $this->prepareViewHelper();

        $markup = $viewHelper($this->element, 'formCollection', '/');

        $expected = '<ul class="attach-action__list"><li class="attach-action"><label class="attach-action__label"> '
            . '<input type="file" name="test" class="&#x20;attach-action__input" id="test" aria-describedby="test-hint">'
            . '</label>'
            . '<p id="test-hint" class="attach-action__hint">Hint</p></li></ul>';

        $this->assertSame(
            $expected,
            $markup
        );
    }

    public function testAttachFilesButtonDisplaysItsError(): void
    {
        $this->prepareElement(AttachFilesButton::class);
        $this->element->setMessages(['missing' => 'Upload the advert']);
        $markup = $this->prepareViewHelper()($this->element, 'formCollection', '/');
        $document = new \DOMDocument();
        $document->loadHTML($markup);
        $xpath = new \DOMXPath($document);

        self::assertSame(1, $xpath->query('//*[@id="test-error" and contains(text(), "Upload the advert")]')->length);
        self::assertSame('test-hint test-error', $xpath->evaluate('string(//input[@id="test"]/@aria-describedby)'));
    }

    public function testRenderHintBelow(): void
    {
        $this->prepareElement('Text', ['hint-below' => 'HINT BELOW']);

        $viewHelper = $this->prepareViewHelper();

        $output = $viewHelper($this->element, 'formCollection', '/');

        $this->assertSame(
            '<p id="test-hint" class="hint govuk-hint">Hint</p><input type="text" name="test" class="class" id="test" aria-describedby="test-hint" value="">'
            . '<div id="test-hint-below" class="hint govuk-hint">HINT BELOW</div>',
            $output
        );
    }

    #[\PHPUnit\Framework\Attributes\Depends('testRenderHintBelow')]
    public function testRenderAddsCustomHintClassToHintsThatArePositionedBelowAnElement(): void
    {
        // Setup
        $this->prepareElement('Text', [
            'hint-below' => static::A_HINT,
            'hint-class' => static::A_CUSTOM_CSS_CLASS,
        ]);
        $viewHelper = $this->prepareViewHelper();

        // Execute
        $output = $viewHelper($this->element, 'formCollection', '/');

        // Assert
        $this->assertSame(
            sprintf(
                '<p id="test-hint" class="A_CSS_CLASS">Hint</p><input type="text" name="test" class="class" id="test" aria-describedby="test-hint" value=""><div id="test-hint-below" class="%s">%s</div>',
                static::A_CUSTOM_CSS_CLASS,
                static::A_HINT
            ),
            $output
        );
    }

    #[\PHPUnit\Framework\Attributes\Depends('testRenderAddsCustomHintClassToHintsThatArePositionedBelowAnElement')]
    public function testRenderAddsCustomBelowHintClassToHintsThatArePositionedBelowAnElement(): void
    {
        // Setup
        $this->prepareElement('Text', [
            'hint-below' => static::A_HINT,
            'hint-below-class' => static::A_CUSTOM_CSS_CLASS,
        ]);
        $viewHelper = $this->prepareViewHelper();

        // Execute
        $output = $viewHelper($this->element, 'formCollection', '/');

        // Assert
        $this->assertSame(
            sprintf(
                '<p id="test-hint" class="hint govuk-hint">Hint</p><input type="text" name="test" class="class" id="test" aria-describedby="test-hint" value=""><div id="test-hint-below" class="%s">%s</div>',
                static::A_CUSTOM_CSS_CLASS,
                static::A_HINT
            ),
            $output
        );
    }

    public function testRenderElementWithError(): void
    {
        $this->prepareElement();
        $this->element->setMessages(['Message 1']);
        $viewHelper = $this->prepareViewHelper();

        $markup = $viewHelper($this->element, 'formCollection', '/');

        $this->assertSame(
            '<p id="test-hint" class="hint govuk-hint">Hint</p><p class="govuk-error-message" id="test-error"><span class="govuk-visually-hidden">Error:</span>Message 1</p><input type="text" name="test" class="class&#x20;error__input" id="test" aria-describedby="test-hint&#x20;test-error" value="">',
            $markup
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('existingDescriptionsProvider')]
    public function testHintAndErrorIdsAreMergedWithExistingDescriptions(?string $existingDescription): void
    {
        $this->prepareElement();
        $this->element->setAttribute('aria-describedby', $existingDescription);
        $this->element->setMessages(['Message 1']);
        $viewHelper = $this->prepareViewHelper();

        $viewHelper($this->element, 'formCollection', '/');
        $markup = $viewHelper($this->element, 'formCollection', '/');

        $expected = $existingDescription === null ? 'test-hint test-error' : 'existing test-hint test-error';
        $this->assertSame($expected, $this->element->getAttribute('aria-describedby'));
        $this->assertStringContainsString(
            'aria-describedby="' . $expected . '"',
            html_entity_decode($markup, ENT_QUOTES, 'UTF-8')
        );
    }

    public static function existingDescriptionsProvider(): array
    {
        return [
            'no existing descriptions' => [null],
            'existing description' => ['existing'],
            'whitespace and duplicates' => [" existing\t existing\n test-hint test-error "],
        ];
    }

    private function prepareViewHelper(array|null $translateMap = null): FormElement
    {
        $translator = new DummyTranslator();
        if (!is_null($translateMap)) {
            $translator->setMap($translateMap);
        }

        $translateHelper = new Translate();
        $translateHelper->setTranslator($translator);

        /** @var PhpRenderer | MockObject $view */
        $view = $this->createPartialMock(PhpRenderer::class, []);

        $plainTextService = new FormPlainText();
        $plainTextService->setTranslator($translator);
        $plainTextService->setView($view);

        $urlHelper = m::mock(Url::class);
        $urlHelper->shouldReceive('__invoke')->with('route', [], [], true)->andReturn('url');

        $docType = m::mock(Doctype::class);

        $formElementErrors = new FormElementErrors(new FormElementMessageFormatter($translator), $translator);
        $formElementErrors->setView($view);

        $container = m::mock(ContainerInterface::class);

        $helpers = new HelperPluginManager($container);
        $helpers->setService('formtext', new Helper\FormText());
        $helpers->setService('formselect', new Helper\FormSelect());
        $helpers->setService('formfile', new Helper\FormFile());
        $helpers->setService('translate', $translateHelper);
        $helpers->setService('form_plain_text', $plainTextService);
        $helpers->setService('form', new Helper\Form());
        $helpers->setService('url', $urlHelper);
        $helpers->setService('form_element_errors', $formElementErrors);
        $helpers->setService('doctype', $docType);
        $helpers->setService('linkNewWindow', (new LinkNewWindow())->setView($view));

        $view->setHelperPluginManager($helpers);

        $viewHelper = new FormElement();
        $viewHelper->setView($view);

        return $viewHelper;
    }
}
