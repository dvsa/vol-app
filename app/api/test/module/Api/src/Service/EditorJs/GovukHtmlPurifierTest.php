<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\EditorJs;

use Dvsa\Olcs\Api\Service\EditorJs\ConverterService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GovukHtmlPurifierTest extends TestCase
{
    private ConverterService $sut;

    #[\Override]
    protected function setUp(): void
    {
        $this->sut = new ConverterService();
    }

    public function testEverythingTheLibraryRendersPassesThroughUnchanged(): void
    {
        $rendered = trim((string) file_get_contents(__DIR__ . '/fixtures/govuk-sanitize-fixture.html'));

        $this->assertSame($rendered, $this->sut->purifyGovukHtml($rendered));
    }

    #[DataProvider('dpUnsafeMarkup')]
    public function testAnythingElseIsRemoved(string $html, string $expected): void
    {
        $this->assertSame($expected, $this->sut->purifyGovukHtml($html));
    }

    public static function dpUnsafeMarkup(): array
    {
        return [
            'script' => ['<p class="govuk-body">a</p><script>alert(1)</script>', '<p class="govuk-body">a</p>'],
            'event handler' => ['<p class="govuk-body" onclick="x()">a</p>', '<p class="govuk-body">a</p>'],
            'inline style' => ['<p class="govuk-body" style="color:red">a</p>', '<p class="govuk-body">a</p>'],
            'unknown class' => ['<p class="govuk-body other">a</p>', '<p class="govuk-body">a</p>'],
            'script link' => ['<a class="govuk-link" href="javascript:alert(1)">a</a>', '<a class="govuk-link">a</a>'],
            'iframe' => ['<iframe src="https://example.com"></iframe><p class="govuk-body">a</p>', '<p class="govuk-body">a</p>'],
            'image' => ['<p class="govuk-body">a<img src="x" onerror="x()"></p>', '<p class="govuk-body">a</p>'],
        ];
    }
}
