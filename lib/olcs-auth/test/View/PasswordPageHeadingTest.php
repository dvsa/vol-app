<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Auth\View;

use DOMDocument;
use DOMXPath;
use Laminas\Form\ConfigProvider;
use Laminas\Form\Form;
use Laminas\I18n\Translator\Translator;
use Laminas\I18n\View\Helper\Translate;
use Laminas\ServiceManager\ServiceManager;
use Laminas\View\Helper\AbstractHelper;
use Laminas\View\HelperPluginManager;
use Laminas\View\Renderer\PhpRenderer;
use Laminas\View\Resolver\TemplateMapResolver;
use PHPUnit\Framework\TestCase;

final class PasswordPageHeadingTest extends TestCase
{
    public function testPasswordPagesRenderHeadingsAndForms(): void
    {
        $translate = new Translate();
        $translate->setTranslator(new Translator());
        $helpers = new HelperPluginManager(new ServiceManager(), (new ConfigProvider())->getViewHelperConfig());
        $helpers->setService('translate', $translate);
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

        $view = new PhpRenderer();
        $view->setHelperPluginManager($helpers);
        $view->setResolver(new TemplateMapResolver([
            'forgot-password' => __DIR__ . '/../../view/auth/forgot-password.phtml',
            'expired-password' => __DIR__ . '/../../view/auth/expired-password.phtml',
            'reset-password' => __DIR__ . '/../../view/auth/reset-password.phtml',
        ]));

        $pages = [
            'forgot-password' => ['username', 'submit', 'cancel', 'security'],
            'expired-password' => ['newPassword', 'confirmPassword', 'submit', 'security'],
            'reset-password' => ['newPassword', 'confirmPassword', 'submit', 'security'],
        ];
        foreach ($pages as $page => $fields) {
            $form = new Form();
            foreach ($fields as $field) {
                $form->add(['name' => $field]);
            }

            $html = $view->render($page, ['form' => $form, 'failed' => true, 'failureReason' => 'failure.reason']);
            $document = new DOMDocument();
            self::assertTrue($document->loadHTML($html));
            $xpath = new DOMXPath($document);

            self::assertSame(1, $xpath->query('//h1[@class="sign-in__heading" and normalize-space()="auth.' . $page . '.title" and following-sibling::*[1][self::form]]')->length);
            self::assertSame(0, $xpath->query('//legend')->length);
            self::assertSame(1, $xpath->query('//form/fieldset')->length);
            self::assertSame(1, $xpath->query('//div[@class="validation-summary"]/h2[normalize-space()="auth.' . $page . '.failed.title"]')->length);
            foreach ($fields as $field) {
                self::assertSame(1, $xpath->query('//form//*[@name="' . $field . '"]')->length);
            }
        }
    }
}
