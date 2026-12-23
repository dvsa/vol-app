<?php

declare(strict_types=1);

namespace CommonTest\Form\View\Helper;

use Common\Form\Elements\Validators\Messages\FormElementMessageFormatter;
use Common\Form\View\Helper\FormElement;
use Common\Form\View\Helper\FormElementErrors;
use Common\Form\View\Helper\FormPassword;
use Common\Form\View\Helper\FormRow;
use Common\Preference\Language;
use Common\View\Helper\LanguageNavigation;
use DOMDocument;
use DOMXPath;
use Laminas\Form\Element\Password;
use Laminas\Form\View\Helper\FormLabel;
use Laminas\I18n\Translator\Translator;
use Laminas\I18n\Translator\TranslatorInterface;
use Laminas\I18n\View\Helper\Translate;
use Laminas\ServiceManager\Factory\InvokableFactory;
use Laminas\ServiceManager\ServiceManager;
use Laminas\View\HelperPluginManager;
use Laminas\View\Renderer\PhpRenderer;
use Laminas\View\Resolver\TemplateMapResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FormPasswordTest extends TestCase
{
    #[DataProvider('passwordFields')]
    public function testFormRowRendersEachPasswordAsOneComponent(string $name, string $autocomplete): void
    {
        $view = $this->view();
        $element = new Password($name);
        $element->setLabel('Password label');
        $element->setAttribute('autocomplete', $autocomplete);
        $element->setAttribute('class', 'long');
        $element->setValue('must not be rendered');

        $xpath = $this->parse($view->formRow($element));
        self::assertSame(1, $xpath->query('//div[@data-module="govuk-password-input"]')->length);
        self::assertSame(1, $xpath->query('//label[@for="' . $name . '"]')->length);
        self::assertSame(1, $xpath->query('//div[contains(@class, "govuk-input__wrapper")]/input[@type="password" and @id="' . $name . '" and @name="' . $name . '" and @autocomplete="' . $autocomplete . '" and @value="" and contains(@class, "long")]')->length);
        self::assertSame(1, $xpath->query('//button[@hidden and @aria-controls="' . $name . '"]')->length);
        self::assertSame(0, $xpath->query('//label//input | //label//button')->length);
    }

    public static function passwordFields(): array
    {
        return [
            'login' => ['password', 'current-password'],
            'change old' => ['oldPassword', 'current-password'],
            'change new' => ['newPassword', 'new-password'],
            'change confirmation' => ['confirmPassword', 'new-password'],
            'reset new' => ['resetNew', 'new-password'],
            'reset confirmation' => ['resetConfirm', 'new-password'],
            'expired new' => ['expiredNew', 'new-password'],
            'expired confirmation' => ['expiredConfirm', 'new-password'],
        ];
    }

    public function testErrorsHintsAndExistingDescriptionsAreRenderedOnce(): void
    {
        $view = $this->view();
        $element = new Password('newPassword');
        $element->setLabel('New password');
        $element->setAttributes(['aria-describedby' => 'external-description', 'autocomplete' => 'new-password']);
        $element->setLabelAttributes(['class' => 'custom-label', 'aria-label' => 'New password']);
        $element->setOptions(['hint' => 'Password hint', 'hint-below' => 'Below hint']);
        $element->setMessages(['missing' => 'Enter a password']);

        $xpath = $this->parse($view->formRow($element));
        self::assertSame(1, $xpath->query('//div[@data-module="govuk-password-input" and contains(@class, "govuk-form-group--error")]')->length);
        self::assertSame(1, $xpath->query('//input[contains(@class, "govuk-input--error") and @aria-describedby="external-description newPassword-hint newPassword-hint-below newPassword-error"]')->length);
        self::assertSame(1, $xpath->query('//label[contains(@class, "custom-label") and contains(@class, "govuk-label") and @aria-label="New password"]')->length);
        self::assertSame(1, $xpath->query('//*[@id="newPassword-error"]/p[contains(., "Enter a password")]')->length);
        self::assertSame(1, $xpath->query('//*[@id="newPassword-hint" and contains(., "Password hint")]')->length);
        self::assertSame(1, $xpath->query('//*[@id="newPassword-hint-below" and contains(., "Below hint")]')->length);
        self::assertSame(0, $xpath->query('//div[@class="validation-wrapper"]')->length);

        $element->setMessages([]);
        $xpath = $this->parse($view->formElement($element));
        self::assertSame(0, $xpath->query('//*[contains(@class, "govuk-input--error") or @id="newPassword-error"]')->length);
    }

    public function testWelshIsUsedOutsideLogin(): void
    {
        $view = $this->view('cy');
        $element = new Password('newPassword');
        $element->setLabel('Password');
        $xpath = $this->parse($view->formRow($element));

        self::assertSame(1, $xpath->query('//div[@data-i18n.show-password="Datguddia" and @data-i18n.hide-password="Cuddio" and @data-i18n.show-password-aria-label="Datguddia" and @data-i18n.hide-password-aria-label="Cuddio"]')->length);
        self::assertSame(1, $xpath->query('//button[@aria-label="Datguddia" and normalize-space()="Datguddia"]')->length);
    }

    public function testDelegatedInputUsesHelperConfiguration(): void
    {
        $view = $this->view();
        $helper = $view->plugin('formPassword');
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('translate')->willReturnCallback(
            static fn ($message, $domain = 'default') => $domain . ':' . $message
        );
        $helper->setTranslator($translator, 'passwords');
        $helper->addValidAttribute('custom');
        $helper->addValidAttributePrefix('extra-');
        $helper->addTranslatableAttribute('custom');
        $helper->addTranslatableAttributePrefix('extra-');

        $element = new Password('password');
        $element->setAttributes([
            'type' => 'text',
            'placeholder' => 'placeholder',
            'custom' => 'custom-value',
            'extra-label' => 'extra-value',
        ]);
        $element->setValue('must not be rendered');

        self::assertSame($helper, $helper());
        $xpath = $this->parse($helper($element, ['language' => 'en']));
        self::assertSame(
            1,
            $xpath->query('//input[@type="password" and @value="" and @placeholder="passwords:placeholder" and @custom="passwords:custom-value" and @extra-label="passwords:extra-value"]')->length
        );
        self::assertSame('text', $element->getAttribute('type'));
        self::assertSame('must not be rendered', $element->getValue());

        $helper->setTranslatorTextDomain('updated');
        $xpath = $this->parse($helper->render($element, ['language' => 'en']));
        self::assertSame(1, $xpath->query('//input[@placeholder="updated:placeholder"]')->length);

        $helper->setTranslatorEnabled(false);
        $xpath = $this->parse($helper->render($element, ['language' => 'en']));
        self::assertSame(1, $xpath->query('//input[@placeholder="placeholder" and @custom="custom-value" and @extra-label="extra-value"]')->length);
    }

    public function testEncodingCanBeConfiguredBeforeAttachingTheView(): void
    {
        $helper = new FormPassword();
        $helper->setEncoding('ISO-8859-1');
        $view = $this->view();
        $view->plugin('escapeHtml')('already used');
        $view->plugin('escapeHtmlAttr')('already used');
        $helper->setView($view);

        $xpath = $this->parse($helper->render(new Password('password'), ['language' => 'en']));
        self::assertSame(1, $xpath->query('//input[@type="password" and @name="password"]')->length);
    }

    public function testEncodingCanBeConfiguredAfterAttachingTheView(): void
    {
        $view = $this->view();
        $helper = $view->plugin('formPassword');
        $helper->setEncoding('UTF-8');

        $element = new Password('password');
        $helper->render($element, ['language' => 'en']);
        $xpath = $this->parse($helper->render($element, ['language' => 'en']));
        self::assertSame(1, $xpath->query('//input[@type="password" and @name="password"]')->length);
    }

    private function view(string $language = 'en'): PhpRenderer
    {
        $config = require __DIR__ . '/../../../../../../../Common/config/module.config.php';
        $translator = new Translator();
        $translate = new Translate();
        $translate->setTranslator($translator);
        $preference = $this->createStub(Language::class);
        $preference->method('getPreference')->willReturn($language);
        $helpers = new HelperPluginManager(new ServiceManager(), [
            'factories' => [
                FormPassword::class => InvokableFactory::class,
                FormElement::class => InvokableFactory::class,
                FormRow::class => InvokableFactory::class,
            ],
            'aliases' => array_intersect_key($config['view_helpers']['aliases'], array_flip([
                'formPassword', 'FormPassword', 'form_password', 'formpassword', 'formElement', 'form_element', 'formRow',
            ])),
        ]);
        self::assertSame(FormPassword::class, $config['view_helpers']['invokables'][FormPassword::class]);
        $helpers->setService('translate', $translate);
        $helpers->setService('formLabel', new FormLabel());
        $helpers->setService('languageNavigation', new LanguageNavigation($preference));
        $helpers->setService('formElementErrors', new FormElementErrors(
            new FormElementMessageFormatter($translator),
            $translator
        ));

        $view = new PhpRenderer();
        $view->setHelperPluginManager($helpers);
        $view->setResolver(new TemplateMapResolver([
            'partials/auth/password-input' => __DIR__ . '/../../../../../../../Common/view/partials/auth/password-input.phtml',
        ]));
        self::assertSame($view->plugin('formPassword'), $view->plugin('formpassword'));
        self::assertSame($view->plugin('formPassword'), $view->plugin('form_password'));
        self::assertSame($view->plugin('formPassword'), $view->plugin('FormPassword'));
        return $view;
    }

    private function parse(string $html): DOMXPath
    {
        $document = new DOMDocument();
        $document->loadHTML($html);
        return new DOMXPath($document);
    }
}
