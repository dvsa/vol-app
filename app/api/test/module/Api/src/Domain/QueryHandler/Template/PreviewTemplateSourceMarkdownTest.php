<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Template;

use Dvsa\Olcs\Api\Domain\QueryHandler\Template\PreviewTemplateSource;
use Dvsa\Olcs\Api\Domain\Repository\Template as TemplateRepo;
use Dvsa\Olcs\Api\Entity\Template\Template;
use Dvsa\Olcs\Api\Service\Template\StrategySelectingViewRenderer;
use Dvsa\Olcs\Api\Service\Template\TwigRenderer;
use Dvsa\Olcs\Transfer\Query\Template\PreviewTemplateSource as Qry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;

final class PreviewTemplateSourceMarkdownTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new PreviewTemplateSource();
        $this->mockRepo('Template', TemplateRepo::class);

        $this->mockedSmServices = [
            'TemplateStrategySelectingViewRenderer' => m::mock(StrategySelectingViewRenderer::class),
            'TemplateTwigRenderer' => m::mock(TwigRenderer::class),
            'TemplatePlainTextTwigRenderer' => m::mock(TwigRenderer::class),
        ];

        parent::setUp();
    }

    public function testMdFormatRendersHtmlPreviewBypassingViewRenderer(): void
    {
        $source = 'Hello **{{ name }}**';
        $query = Qry::create(['id' => 1, 'source' => $source]);

        $template = m::mock(Template::class);
        $template->expects('getDecodedTestData')->withNoArgs()->andReturn(['Default' => ['name' => 'world']]);
        $template->expects('getLocale')->withNoArgs()->andReturn('en_GB');
        $template->expects('getFormat')->withNoArgs()->andReturn(PreviewTemplateSource::FORMAT_MARKDOWN);
        $template->expects('getDescription')->withNoArgs()->andReturn('Greeting template');

        $this->mockedSmServices['TemplatePlainTextTwigRenderer']
            ->expects('renderString')->with($source, ['name' => 'world'])
            ->andReturn('Hello **world**');
        $this->mockedSmServices['TemplateTwigRenderer']->shouldNotReceive('renderString');

        // Bypass the strategy-selecting renderer entirely for md rows.
        $this->mockedSmServices['TemplateStrategySelectingViewRenderer']->shouldNotReceive('render');

        $this->repoMap['Template']->expects('fetchUsingId')->with($query)->andReturn($template);

        $result = $this->sut->handleQuery($query);

        $this->assertArrayHasKey('Default', $result);
        // Notify-faithful: bold markers are shown literally, not rendered as <strong>.
        $this->assertStringContainsString('Hello **world**', (string) $result['Default']);
        $this->assertStringNotContainsString('<strong>', (string) $result['Default']);
        // Shared NotifyChrome wrap: GOV.UK header + description in the document title.
        $this->assertStringContainsString('GOV.UK', (string) $result['Default']);
        $this->assertStringContainsString('Greeting template', (string) $result['Default']);
    }

    public function testMdPreviewShowsAmpersandOnceAndEscapesTags(): void
    {
        $source = 'Hello {{ name }}';
        $query = Qry::create(['id' => 1, 'source' => $source]);

        $template = m::mock(Template::class);
        $template->expects('getDecodedTestData')
            ->withNoArgs()->andReturn(['Default' => ['name' => 'Smith & Sons <b>']]);
        $template->expects('getLocale')->withNoArgs()->andReturn('en_GB');
        $template->expects('getFormat')->withNoArgs()->andReturn(PreviewTemplateSource::FORMAT_MARKDOWN);
        $template->expects('getDescription')->withNoArgs()->andReturn('Greeting template');

        $container = m::mock(\Psr\Container\ContainerInterface::class);
        $container->expects('get')->with('TemplateDatabaseTwigLoader')->andReturn(new \Twig\Loader\ArrayLoader([]));
        $real = (new \Dvsa\Olcs\Api\Service\Template\PlainTextTwigRendererFactory())($container, 'x');
        $this->mockedSmServices['TemplatePlainTextTwigRenderer']->expects('renderString')
            ->with('Hello {{ name }}', ['name' => 'Smith & Sons <b>'])
            ->andReturnUsing(fn (string $src, array $vars) => $real->renderString($src, $vars));

        $this->repoMap['Template']->expects('fetchUsingId')->with($query)->andReturn($template);

        $preview = (string) $this->sut->handleQuery($query)['Default'];

        $this->assertStringContainsString('Hello Smith &amp; Sons &lt;b&gt;', $preview);
        $this->assertStringNotContainsString('&amp;amp;', $preview);
        $this->assertStringNotContainsString('<b>', $preview);
    }
}
