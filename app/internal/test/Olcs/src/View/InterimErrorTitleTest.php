<?php

declare(strict_types=1);

namespace OlcsTest\View;

use Laminas\Form\Form;
use Laminas\View\Helper\AbstractHelper;
use Laminas\View\Renderer\PhpRenderer;
use Laminas\View\Resolver\TemplatePathStack;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InterimErrorTitleTest extends TestCase
{
    #[DataProvider('formStates')]
    public function testLvaFormTitle(string $formErrors, string $expectedTitle): void
    {
        $renderer = new PhpRenderer();
        $renderer->setResolver(new TemplatePathStack([
            'script_paths' => [__DIR__ . '/../../../../module/Olcs/view'],
        ]));
        $renderer->headTitle()->setSeparator(' - ')->append('Olcs');
        $helpers = $renderer->getHelperPluginManager();
        foreach (
            [
            'formErrors' => fn () => $formErrors,
            'form' => fn () => '<form></form>',
            'translate' => fn (string $text) => $text === 'Error' ? 'Translated error' : $text,
            'flashMessengerAll' => fn () => new class {
                public function getMessagesFromNamespace(string $namespace): array
                {
                    return [];
                }
                public function __toString(): string
                {
                    return '';
                }
            },
            'getPlaceholder' => fn () => new class {
                public function asString(): string
                {
                    return '';
                }
                public function asView(): mixed
                {
                    return null;
                }
                public function asObject(): mixed
                {
                    return null;
                }
            },
            'assetPath' => fn (string $path) => $path,
            'applicationName' => fn () => 'internal',
            'pageId' => fn () => 'interim',
            'version' => fn () => '',
            ] as $name => $callback
        ) {
            $helpers->setService($name, new class ($callback) extends AbstractHelper {
                public function __construct(private \Closure $callback)
                {
                }
                public function __invoke(...$args): mixed
                {
                    return ($this->callback)(...$args);
                }
            });
        }
        $content = $renderer->render('sections/lva/lva-details', ['form' => new Form('interim')]);
        $partial = new class extends AbstractHelper {
            public function __invoke(string $template, ?array $values = null): string
            {
                return $template === 'partials/head' ? $this->getView()->render($template, $values) : '';
            }
        };
        $partial->setView($renderer);
        $helpers->setService('partial', $partial);
        $html = $renderer->render('layout/base', [
            'content' => $content,
            'pageTitle' => 'Interim',
            'contentTitle' => '',
            'pageSubTitle' => '',
        ]);

        self::assertStringContainsString('<title>' . $expectedTitle . '</title>', $html);
    }

    public static function formStates(): array
    {
        return [
            'valid' => ['', 'Olcs - Interim'],
            'invalid' => ['<div class="govuk-error-summary">Invalid date</div>', 'Translated error: Olcs - Interim'],
        ];
    }
}
