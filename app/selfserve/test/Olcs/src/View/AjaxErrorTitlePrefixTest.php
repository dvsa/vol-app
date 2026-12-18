<?php

declare(strict_types=1);

namespace OlcsTest\View;

use Laminas\View\Helper\AbstractHelper;
use Laminas\View\Renderer\PhpRenderer;
use Laminas\View\Resolver\TemplatePathStack;
use PHPUnit\Framework\TestCase;

final class AjaxErrorTitlePrefixTest extends TestCase
{
    public function testAjaxLayoutIncludesEscapedTranslatedPrefix(): void
    {
        $renderer = new PhpRenderer();
        $renderer->setResolver(new TemplatePathStack([
            'script_paths' => [__DIR__ . '/../../../../module/Olcs/view'],
        ]));
        $renderer->getHelperPluginManager()->setService('translate', new class extends AbstractHelper {
            public function __invoke(string $text): string
            {
                return $text === 'Error' ? 'Gwall & error' : $text;
            }
        });

        $html = $renderer->render('layouts/ajax', [
            'content' => '<div class="js-body">Form</div>',
        ]);

        $this->assertMatchesRegularExpression('/class="js-response" data-error-title-prefix="([^"]+)"/', $html);
        preg_match('/data-error-title-prefix="([^"]+)"/', $html, $matches);
        $this->assertStringNotContainsString('& error', $matches[1]);
        $this->assertSame('Gwall & error: ', html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5));
    }
}
