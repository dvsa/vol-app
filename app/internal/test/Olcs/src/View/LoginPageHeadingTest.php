<?php

declare(strict_types=1);

namespace OlcsTest\View;

use Common\Form\Elements\Validators\Messages\FormElementMessageFormatter;
use Common\Form\View\Helper\FormElementErrors;
use Common\Form\View\Helper\FormPassword;
use DOMDocument;
use DOMXPath;
use Laminas\Form\ConfigProvider;
use Laminas\Form\Element\Password;
use Laminas\Form\Form;
use Laminas\I18n\Translator\Translator;
use Laminas\I18n\View\Helper\Translate;
use Laminas\ServiceManager\ServiceManager;
use Laminas\View\Helper\AbstractHelper;
use Laminas\View\HelperPluginManager;
use Laminas\View\Renderer\PhpRenderer;
use Laminas\View\Resolver\TemplateMapResolver;
use PHPUnit\Framework\TestCase;

final class LoginPageHeadingTest extends TestCase
{
    public function testRendersHeadingAndLoginForm(): void
    {
        $translator = new Translator();
        $translate = new Translate();
        $translate->setTranslator($translator);
        $helpers = new HelperPluginManager(new ServiceManager(), (new ConfigProvider())->getViewHelperConfig());
        $helpers->setService('translate', $translate);
        $passwordHelper = new FormPassword();
        $helpers->setService('formPassword', $passwordHelper);
        $helpers->setService('formElementErrors', new FormElementErrors(
            new FormElementMessageFormatter($translator),
            $translator
        ));
        $helpers->setService('flashMessengerAll', new class extends AbstractHelper {
            public function __invoke(): string
            {
                return '';
            }
        });
        $helpers->setService('formErrors', new class extends AbstractHelper {
            public function __invoke(Form $form): string
            {
                return '';
            }
        });
        $helpers->setService('url', new class extends AbstractHelper {
            public function __invoke(string $route): string
            {
                return '/' . $route;
            }
        });

        $view = new PhpRenderer();
        $passwordHelper->setView($view);
        $view->setHelperPluginManager($helpers);
        $view->setResolver(new TemplateMapResolver([
            'login' => __DIR__ . '/../../../../module/Olcs/view/pages/auth/login.phtml',
            'partials/auth/login-password' => __DIR__ . '/../../../../vendor/olcs/olcs-common/Common/view/partials/auth/login-password.phtml',
            'partials/auth/password-input' => __DIR__ . '/../../../../vendor/olcs/olcs-common/Common/view/partials/auth/password-input.phtml',
        ]));

        $form = new Form();
        foreach (['username', 'declarationRead', 'submit', 'security'] as $field) {
            $form->add(['name' => $field]);
        }
        $password = new Password('password');
        $password->setAttribute('id', 'auth.login.password');
        $password->setLabel('Password');
        $form->add($password);

        $document = new DOMDocument();
        self::assertTrue($document->loadHTML($view->render('login', [
            'form' => $form,
            'failed' => true,
            'failureReason' => 'invalid',
        ])));
        $xpath = new DOMXPath($document);

        self::assertSame(1, $xpath->query('//h1[@class="sign-in__heading" and normalize-space()="auth.login.title" and following-sibling::*[1][self::form]]')->length);
        self::assertSame(0, $xpath->query('//legend')->length);
        self::assertSame(1, $xpath->query('//form/fieldset')->length);
        self::assertSame(1, $xpath->query('//div[@class="validation-summary"]/h2[normalize-space()="auth.login.failed.title"]')->length);
        self::assertSame(1, $xpath->query('//form//input[@name="password"]')->length);
        self::assertSame(1, $xpath->query('//form//a[@href="/auth/forgot-password"]')->length);
        foreach (['username', 'declarationRead', 'submit', 'security'] as $field) {
            self::assertSame(1, $xpath->query('//form//*[@name="' . $field . '"]')->length);
        }
    }
}
