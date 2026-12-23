<?php

declare(strict_types=1);

namespace CommonTest\Form\View\Helper;

use Common\Form\Elements\Validators\Messages\FormElementMessageFormatter;
use Common\Form\Elements\Validators\Messages\FormElementMessageFormatterFactory;
use Common\Form\View\Helper\FormLabelFactory;
use Laminas\Form\View\Helper\FormLabel;
use Common\Form\View\Helper\FormElementErrors;
use Common\Form\View\Helper\FormElementErrorsFactory;
use Common\Test\MockeryTestCase;
use Common\Test\MocksServicesTrait;
use HTMLPurifier;
use Laminas\Form\Element;
use Laminas\I18n\Translator\Translator;
use Laminas\I18n\Translator\TranslatorInterface;
use Laminas\I18n\View\Helper\Translate;
use Laminas\ServiceManager\ServiceManager;
use Laminas\Validator\ValidatorPluginManager;
use Laminas\View\Helper\Doctype;
use Laminas\View\HelperPluginManager;
use Laminas\View\Renderer\PhpRenderer;
use Mockery as m;
use Mockery\MockInterface;
use Psr\Container\ContainerInterface;

/**
 * @see FormElementErrors
 */
final class FormElementErrorsTest extends MockeryTestCase
{
    use MocksServicesTrait;

    protected const string VALIDATOR_MANAGER = 'ValidatorManager';

    #[\PHPUnit\Framework\Attributes\Test]
    public function renderIsCallable(): void
    {
        // Setup
        $serviceLocator = $this->setUpServiceLocator();
        $sut = $this->setUpSut($serviceLocator);

        // Assert
        $this->assertIsCallable(static fn(\Laminas\Form\ElementInterface $element, array $attributes = []): string => $sut->render($element, $attributes));
    }

    #[\PHPUnit\Framework\Attributes\Depends('renderIsCallable')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function renderEscapesHtmlInMessage(): void
    {
        // Setup
        $serviceLocator = $this->setUpServiceLocator();
        $sut = $this->setUpSut($serviceLocator);
        $element = new Element();
        $element->setMessages(['<a>some text</a>']);

        // Execute
        $result = $sut->render($element);

        // Assert
        $this->assertStringNotContainsString('<a>', $result);
    }

    #[\PHPUnit\Framework\Attributes\Depends('renderIsCallable')]
    public function testRender(): void
    {
        $element = new \Laminas\Form\Element\Text('test');
        $element->setLabel('Test');
        $element->setMessages(['Message']);

        $translator = new Translator();
        $translateHelper = new Translate();
        $translateHelper->setTranslator($translator);

        $doctype = m::mock(Doctype::class);

        $container = m::mock(ContainerInterface::class);
        $helpers = new HelperPluginManager($container);
        $helpers->setService('translate', $translateHelper);
        $helpers->setService(Doctype::class, $doctype);

        $view = new PhpRenderer();
        $view->setHelperPluginManager($helpers);

        $serviceLocator = $this->setUpServiceLocator();
        $viewHelper = $this->setUpSut($serviceLocator);
        $viewHelper->setView($view);

        $markup = $viewHelper($element);

        $expectedMarkup = '<p class="govuk-error-message" id="test-error"><span class="govuk-visually-hidden">Error:</span>Message</p>';

        $this->assertSame($expectedMarkup, $markup);
    }

    public function testRenderTranslatesTheErrorPrefix(): void
    {
        $translator = m::mock(TranslatorInterface::class);
        $translator->shouldReceive('translate')
            ->twice()
            ->with(m::on(static fn(string $message): bool => in_array($message, ['Error', 'Message'], true)))
            ->andReturnUsing(static fn(string $message): string => $message === 'Error' ? 'Gwall' : $message);
        $element = new Element('test');
        $element->setMessages(['Message']);
        $sut = new FormElementErrors(new FormElementMessageFormatter($translator), $translator);

        $this->assertStringContainsString(
            '<span class="govuk-visually-hidden">Gwall:</span>',
            $sut->render($element)
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('multipleMessagesProvider')]
    public function testRenderMultipleMessages(array $messages, ?string $elementId, array $attributes, string $expectedId, string $expectedClass): void
    {
        $element = new Element('test');
        if ($elementId !== null) {
            $element->setAttribute('id', $elementId);
        }
        $element->setMessages($messages);

        $viewHelper = $this->setUpSut($this->setUpServiceLocator());

        $markup = $viewHelper->render($element, $attributes);

        $expectedMarkup = sprintf(
            '<div id="%s"><p class="%s"><span class="govuk-visually-hidden">Error:</span>First &lt;error&gt;</p>'
            . '<p class="%s"><span class="govuk-visually-hidden">Error:</span>Second error</p></div>',
            $expectedId,
            $expectedClass,
            $expectedClass
        );
        $this->assertSame($expectedMarkup, $markup);
        $this->assertSame(1, substr_count($markup, ' id='));
    }

    public static function multipleMessagesProvider(): array
    {
        return [
            'element name' => [
                ['First <error>', 'Second error'], null, [], 'test-error', 'govuk-error-message',
            ],
            'element ID and nested messages' => [
                ['group' => ['First <error>', 'Second error']], 'field', [], 'field-error', 'govuk-error-message',
            ],
            'custom attributes' => [
                ['First <error>', 'Second error'], 'field',
                ['id' => 'custom"error', 'class' => 'custom-error'], 'custom&quot;error', 'custom-error',
            ],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('emptyMessagesProvider')]
    public function testRenderEmptyMessages(array $messages): void
    {
        $element = new Element('test');
        $element->setMessages($messages);
        $viewHelper = $this->setUpSut($this->setUpServiceLocator());

        $this->assertSame('', $viewHelper->render($element));
    }

    public static function emptyMessagesProvider(): array
    {
        return [
            'no messages' => [[]],
            'empty nested messages' => [['group' => []]],
        ];
    }

    protected function setUpElement(): Element
    {
        $element = new Element();
        $element->setAttribute('id', 'foo');
        $element->setLabel("foo");
        return $element;
    }

    protected function setUpSut(ContainerInterface $container): FormElementErrors
    {
        return new FormElementErrorsFactory()->__invoke($container, FormElementErrors::class);
    }

    protected function setUpTranslator(): MockInterface
    {
        $instance = $this->setUpMockService(Translator::class);
        $instance->shouldReceive('translate')
            ->with(m::type('string'))
            ->andReturnUsing(static fn(string $key) => $key);
        return $instance;
    }

    protected function setUpFormLabel(ContainerInterface $container): FormLabel
    {
        return new FormLabelFactory()->__invoke($container, \Laminas\Form\View\Helper\FormLabel::class);
    }

    #[\Override]
    protected function setUpDefaultServices(ServiceManager $serviceManager): ServiceManager
    {
        $translator = $this->setUpTranslator();
        $serviceManager->setService(TranslatorInterface::class, $translator);
        $serviceManager->setService('translator', $translator);
        $serviceManager->setService(HTMLPurifier::class, new HTMLPurifier());
        $serviceManager->setFactory(\Laminas\Form\View\Helper\FormLabel::class, new FormLabelFactory());
        $serviceManager->setFactory(FormElementMessageFormatter::class, new FormElementMessageFormatterFactory());
        $serviceManager->setService(static::VALIDATOR_MANAGER, m::mock(ValidatorPluginManager::class));
        return $serviceManager;
    }
}
