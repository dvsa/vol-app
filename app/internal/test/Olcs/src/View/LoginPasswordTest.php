<?php

declare(strict_types=1);

namespace OlcsTest\View;

use Common\Form\Elements\Validators\Messages\FormElementMessageFormatter;
use Common\Form\View\Helper\FormElementErrors;
use Common\Form\View\Helper\FormPassword;
use Common\Preference\Language;
use Common\View\Helper\LanguageNavigation;
use DOMDocument;
use DOMXPath;
use Laminas\Form\Element\Password;
use Laminas\Form\View\Helper\FormLabel;
use Laminas\I18n\Translator\Translator;
use Laminas\I18n\View\Helper\Translate;
use Laminas\ServiceManager\ServiceManager;
use Laminas\View\HelperPluginManager;
use Laminas\View\Renderer\PhpRenderer;
use Laminas\View\Resolver\TemplateMapResolver;
use PHPUnit\Framework\TestCase;

final class LoginPasswordTest extends TestCase
{
    public function testRendersPasswordInputAndForgottenPasswordLink(): void
    {
        $element = $this->password();
        $element->setValue('previously-entered-password');
        $xpath = $this->renderPassword($element);

        self::assertSame(1, $xpath->query('//div[@data-module="govuk-password-input"]')->length);
        self::assertSame(1, $xpath->query('//label[@for="auth.login.password" and normalize-space()="Password"]')->length);
        self::assertSame(1, $xpath->query('//input[@id="auth.login.password" and @name="password" and @type="password" and @autocomplete="current-password" and @spellcheck="false" and @autocapitalize="none" and @value=""]')->length);
        self::assertSame(1, $xpath->query('//button[@type="button" and @hidden and @aria-controls="auth.login.password" and @aria-label="Show" and normalize-space()="Show"]')->length);
        self::assertSame(1, $xpath->query('//div[@data-i18n.show-password="Show" and @data-i18n.hide-password="Hide" and @data-i18n.show-password-aria-label="Show" and @data-i18n.hide-password-aria-label="Hide"]')->length);
        self::assertSame(1, $xpath->query('//div[@data-module="govuk-password-input"]/div[contains(@class, "govuk-input__wrapper")]/following-sibling::p[contains(@class, "govuk-body")]/a[@href="/auth/forgot-password" and contains(@class, "govuk-link") and normalize-space()="auth.forgot-password.label"]')->length);
        self::assertSame(0, $xpath->query('//a[@href="/auth/forgot-password" and @tabindex]')->length);
        self::assertSame(0, $xpath->query('//*[@aria-describedby]')->length);
    }

    public function testRendersAccessibleValidationErrors(): void
    {
        $element = $this->password();
        $element->setMessages(['missing' => 'Enter a password']);
        $xpath = $this->renderPassword($element);

        self::assertSame(1, $xpath->query('//div[contains(@class, "govuk-form-group--error")]')->length);
        self::assertSame(1, $xpath->query('//input[contains(@class, "govuk-input--error") and @aria-describedby="auth.login.password-error"]')->length);
        self::assertSame(1, $xpath->query('//div[@id="auth.login.password-error"]/p[contains(@class, "govuk-error-message") and contains(., "Enter a password")]')->length);
    }

    public function testRendersWelshToggleTranslations(): void
    {
        $xpath = $this->renderPassword($this->password(), 'cy');

        self::assertSame(1, $xpath->query('//div[@data-i18n.show-password="Datguddia" and @data-i18n.hide-password="Cuddio" and @data-i18n.show-password-aria-label="Datguddia" and @data-i18n.hide-password-aria-label="Cuddio" and @data-i18n.password-hidden-announcement="Mae eich cyfrinair wedi\'i guddio."]')->length);
        self::assertSame(1, $xpath->query('//button[@aria-label="Datguddia" and normalize-space()="Datguddia"]')->length);
    }

    private function password(): Password
    {
        $element = new Password('password');
        $element->setAttribute('id', 'auth.login.password');
        $element->setLabel('Password');
        return $element;
    }

    private function renderPassword(Password $element, string $language = 'en'): DOMXPath
    {
        $translator = new Translator();
        $translate = new Translate();
        $translate->setTranslator($translator);

        $helpers = new HelperPluginManager(new ServiceManager());
        $helpers->setService('translate', $translate);
        $helpers->setService('formLabel', new FormLabel());
        $passwordHelper = new FormPassword();
        $helpers->setService('formPassword', $passwordHelper);
        $preference = $this->createStub(Language::class);
        $preference->method('getPreference')->willReturn($language);
        $helpers->setService('languageNavigation', new LanguageNavigation($preference));
        $helpers->setService('formElementErrors', new FormElementErrors(
            new FormElementMessageFormatter($translator),
            $translator
        ));

        $view = new PhpRenderer();
        $passwordHelper->setView($view);
        $view->setHelperPluginManager($helpers);
        $view->setResolver(new TemplateMapResolver([
            'login-password' => __DIR__ . '/../../../../vendor/olcs/olcs-common/Common/view/partials/auth/login-password.phtml',
            'partials/auth/password-input' => __DIR__ . '/../../../../vendor/olcs/olcs-common/Common/view/partials/auth/password-input.phtml',
        ]));

        $document = new DOMDocument();
        $document->loadHTML($view->render('login-password', [
            'element' => $element,
            'forgotPasswordUrl' => '/auth/forgot-password',
        ]));
        return new DOMXPath($document);
    }
}
