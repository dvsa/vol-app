<?php

declare(strict_types=1);

namespace OlcsTest\View;

use Laminas\View\Helper\AbstractHelper;
use Laminas\View\Renderer\PhpRenderer;
use Laminas\View\Resolver\TemplatePathStack;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AjaxErrorTitlePrefixTest extends TestCase
{
    #[DataProvider('ajaxLayouts')]
    public function testAjaxLayoutIncludesEscapedTranslatedPrefix(string $viewPath, string $template): void
    {
        $renderer = new PhpRenderer();
        $renderer->setResolver(new TemplatePathStack(['script_paths' => [$viewPath]]));
        $helpers = $renderer->getHelperPluginManager();
        foreach (
            [
                'translate' => fn (string $text) => $text === 'Error' ? 'Gwall & error' : $text,
                'pageId' => fn () => 'test-page',
                'flashMessengerAll' => fn () => '',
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

        $html = $renderer->render($template, [
            'pageTitle' => 'Title',
            'contentTitle' => 'Title',
            'content' => '<div class="js-body">Form</div>',
        ]);

        $this->assertMatchesRegularExpression('/class="js-response" data-error-title-prefix="([^"]+)"/', $html);
        preg_match('/data-error-title-prefix="([^"]+)"/', $html, $matches);
        $this->assertSame('Gwall & error: ', html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5));
    }

    public static function ajaxLayouts(): array
    {
        return [
            'internal' => [__DIR__ . '/../../../../module/Olcs/view', 'layout/ajax'],
            'self-service' => [__DIR__ . '/../../../../../selfserve/module/Olcs/view', 'layouts/ajax'],
        ];
    }
}
