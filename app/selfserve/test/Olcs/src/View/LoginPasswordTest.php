<?php

declare(strict_types=1);

namespace OlcsTest\View;

use Common\Form\Elements\Validators\Messages\FormElementMessageFormatter;
use Common\Form\View\Helper\FormElement;
use Common\Form\View\Helper\FormElementErrors;
use Common\Form\View\Helper\FormPassword;
use Common\Form\View\Helper\FormRow;
use Common\Preference\Language;
use Common\View\Helper\LanguageNavigation;
use DOMDocument;
use DOMXPath;
use Dvsa\Olcs\Auth\Form\ChangePasswordForm;
use Dvsa\Olcs\Auth\Form\ResetPasswordForm;
use Laminas\Form\Annotation\AttributeBuilder;
use Laminas\Form\Element\Password;
use Laminas\Form\View\Helper\FormLabel;
use Laminas\I18n\Translator\Translator;
use Laminas\I18n\View\Helper\Translate;
use Laminas\ServiceManager\ServiceManager;
use Laminas\View\HelperPluginManager;
use Laminas\View\Renderer\PhpRenderer;
use Laminas\View\Resolver\TemplateMapResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LoginPasswordTest extends TestCase
{
    public function testRendersPasswordInputWithoutRepopulatingIt(): void
    {
        $element = $this->password();
        $element->setValue('previously-entered-password');
        $xpath = $this->renderPassword($element, 'en');

        self::assertSame(1, $xpath->query('//div[contains(@class, "govuk-password-input") and @data-module="govuk-password-input"]')->length);
        self::assertSame(0, $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " login-password-input--with-forgot-password ")]')->length);
        self::assertSame(1, $xpath->query('//label[@for="auth.login.password" and normalize-space()="Password"]')->length);
        self::assertSame(1, $xpath->query('//input[@id="auth.login.password" and @name="password" and @type="password" and @autocomplete="current-password" and @spellcheck="false" and @autocapitalize="none" and @value=""]')->length);
        self::assertSame(1, $xpath->query('//input[contains(concat(" ", normalize-space(@class), " "), " govuk-input ")]')->length);
        self::assertSame(0, $xpath->query('//input[contains(concat(" ", normalize-space(@class), " "), " long ")]')->length);
        self::assertSame(1, $xpath->query('//button[@type="button" and @hidden and @aria-controls="auth.login.password" and @aria-label="Show" and normalize-space()="Show"]')->length);
        self::assertSame(1, $xpath->query('//div[@data-i18n.show-password="Show" and @data-i18n.hide-password="Hide" and @data-i18n.show-password-aria-label="Show" and @data-i18n.hide-password-aria-label="Hide"]')->length);
        self::assertSame(0, $xpath->query('//*[@aria-describedby]')->length);
    }

    public function testRendersAccessibleValidationErrors(): void
    {
        $element = $this->password();
        $element->setMessages(['tooShort' => 'Enter a longer password']);
        $xpath = $this->renderPassword($element, 'en');

        self::assertSame(1, $xpath->query('//div[contains(@class, "govuk-form-group--error")]')->length);
        self::assertSame(1, $xpath->query('//input[contains(@class, "govuk-input--error") and @aria-describedby="auth.login.password-error"]')->length);
        self::assertSame(1, $xpath->query('//div[@id="auth.login.password-error"]/p[contains(@class, "govuk-error-message") and contains(., "Enter a longer password")]')->length);
    }

    public function testRendersWelshToggleTranslations(): void
    {
        $xpath = $this->renderPassword($this->password(), 'cy');

        self::assertSame(1, $xpath->query('//div[@data-i18n.show-password="Datguddia" and @data-i18n.hide-password="Cuddio" and @data-i18n.show-password-aria-label="Datguddia" and @data-i18n.hide-password-aria-label="Cuddio" and @data-i18n.password-hidden-announcement="Mae eich cyfrinair wedi\'i guddio."]')->length);
        self::assertSame(1, $xpath->query('//button[@aria-label="Datguddia" and normalize-space()="Datguddia"]')->length);
    }

    #[DataProvider('authPasswordFields')]
    public function testAuthFormPasswordAutocomplete(string $formClass, string $field, string $autocomplete): void
    {
        $form = new AttributeBuilder()->createForm($formClass);
        $element = $form->get($field);
        self::assertInstanceOf(Password::class, $element);
        $xpath = $this->renderPassword($element, 'en', true);

        self::assertSame(1, $xpath->query('//input[@name="' . $field . '" and @autocomplete="' . $autocomplete . '"]')->length);
        self::assertSame(0, $xpath->query('//input[contains(concat(" ", normalize-space(@class), " "), " long ")]')->length);
        self::assertSame(1, $xpath->query('//button[@aria-controls="' . $element->getAttribute('id') . '"]')->length);
        self::assertSame(1, $xpath->query('//div[@data-module="govuk-password-input"]')->length);
        self::assertSame(0, $xpath->query('//label//input | //label//button')->length);
    }

    public static function authPasswordFields(): array
    {
        return [
            'change old' => [ChangePasswordForm::class, 'oldPassword', 'current-password'],
            'change new' => [ChangePasswordForm::class, 'newPassword', 'new-password'],
            'change confirmation' => [ChangePasswordForm::class, 'confirmPassword', 'new-password'],
            'reset new' => [ResetPasswordForm::class, 'newPassword', 'new-password'],
            'reset confirmation' => [ResetPasswordForm::class, 'confirmPassword', 'new-password'],
        ];
    }

    #[DataProvider('authPasswordToggleLabels')]
    public function testAuthPasswordToggleLabels(
        string $formClass,
        string $field,
        string $language,
        string $showLabel,
        string $hideLabel
    ): void {
        $element = new AttributeBuilder()->createForm($formClass)->get($field);
        $xpath = $this->renderPassword($element, $language, true);

        self::assertSame(1, $xpath->query(
            '//div[@data-i18n.show-password-aria-label="' . $showLabel
            . '" and @data-i18n.hide-password-aria-label="' . $hideLabel
            . '" and @data-i18n.show-password="' . $showLabel
            . '" and @data-i18n.hide-password="' . $hideLabel . '"]'
        )->length);
        self::assertSame(1, $xpath->query('//div[contains(@class, "login-password-input__wrapper--contextual")]')->length);
        self::assertSame(1, $xpath->query(
            '//button[@aria-controls="' . $element->getAttribute('id') . '" and @aria-label="' . $showLabel
            . '" and normalize-space()="' . $showLabel . '"]'
        )->length);
    }

    public static function authPasswordToggleLabels(): array
    {
        return [
            'change current English' => [ChangePasswordForm::class, 'oldPassword', 'en', 'Show current password', 'Hide current password'],
            'change new English' => [ChangePasswordForm::class, 'newPassword', 'en', 'Show new password', 'Hide new password'],
            'change confirmation English' => [ChangePasswordForm::class, 'confirmPassword', 'en', 'Show re-entered password', 'Hide re-entered password'],
            'reset new English' => [ResetPasswordForm::class, 'newPassword', 'en', 'Show new password', 'Hide new password'],
            'reset confirmation English' => [ResetPasswordForm::class, 'confirmPassword', 'en', 'Show re-entered password', 'Hide re-entered password'],
            'change current Welsh' => [ChangePasswordForm::class, 'oldPassword', 'cy', 'Datgelu cyfrinair cyfredol', 'Cuddio cyfrinair cyfredol'],
            'change new Welsh' => [ChangePasswordForm::class, 'newPassword', 'cy', 'Datgelu cyfrinair newydd', 'Cuddio cyfrinair newydd'],
            'change confirmation Welsh' => [ChangePasswordForm::class, 'confirmPassword', 'cy', 'Datgelu cyfrinair a ailgofnodwyd', 'Cuddio cyfrinair a ailgofnodwyd'],
            'reset new Welsh' => [ResetPasswordForm::class, 'newPassword', 'cy', 'Datgelu cyfrinair newydd', 'Cuddio cyfrinair newydd'],
            'reset confirmation Welsh' => [ResetPasswordForm::class, 'confirmPassword', 'cy', 'Datgelu cyfrinair a ailgofnodwyd', 'Cuddio cyfrinair a ailgofnodwyd'],
        ];
    }

    private function password(): Password
    {
        $element = new Password('password');
        $element->setAttribute('id', 'auth.login.password');
        $element->setLabel('Password');
        return $element;
    }

    private function renderPassword(Password $element, string $language, bool $viaRow = false): DOMXPath
    {
        $translator = new Translator();
        $translate = new Translate();
        $translate->setTranslator($translator);

        $helpers = new HelperPluginManager(new ServiceManager());
        $helpers->setService('translate', $translate);
        $helpers->setService('formLabel', new FormLabel());
        $passwordHelper = new FormPassword();
        $helpers->setService('formPassword', $passwordHelper);
        $helpers->setService('formpassword', $passwordHelper);
        $elementHelper = new FormElement();
        $helpers->setService('form_element', $elementHelper);
        $rowHelper = new FormRow();
        $helpers->setService('formRow', $rowHelper);
        $preference = $this->createStub(Language::class);
        $preference->method('getPreference')->willReturn($language);
        $helpers->setService('languageNavigation', new LanguageNavigation($preference));
        $helpers->setService('formElementErrors', new FormElementErrors(
            new FormElementMessageFormatter($translator),
            $translator
        ));

        $view = new PhpRenderer();
        $passwordHelper->setView($view);
        $elementHelper->setView($view);
        $rowHelper->setView($view);
        $view->setHelperPluginManager($helpers);
        $view->setResolver(new TemplateMapResolver([
            'login-password' => __DIR__ . '/../../../../vendor/olcs/olcs-common/Common/view/partials/auth/login-password.phtml',
            'partials/auth/password-input' => __DIR__ . '/../../../../vendor/olcs/olcs-common/Common/view/partials/auth/password-input.phtml',
        ]));

        $document = new DOMDocument();
        $html = $viaRow
            ? $view->formRow($element)
            : $view->render('login-password', compact('element', 'language'));
        $document->loadHTML($html);
        return new DOMXPath($document);
    }
}
