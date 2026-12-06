<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Letter\SectionRenderer;

use Dvsa\Olcs\Api\Entity\Letter\LetterInstanceIssue;
use Dvsa\Olcs\Api\Entity\Letter\LetterInstanceSection;
use Dvsa\Olcs\Api\Service\EditorJs\ConverterService;
use Dvsa\Olcs\Api\Service\Letter\SectionRenderer\IssueSectionRenderer;
use Dvsa\Olcs\Api\Service\Letter\VolGrabReplacementService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Service\Letter\SectionRenderer\IssueSectionRenderer::class)]
final class IssueSectionRendererTest extends MockeryTestCase
{
    private IssueSectionRenderer $sut;
    private m\MockInterface|ConverterService $mockConverterService;
    private m\MockInterface|VolGrabReplacementService $mockVolGrabService;

    #[\Override]
    public function setUp(): void
    {
        $this->mockConverterService = m::mock(ConverterService::class);
        // normalize() fills in the EditorJS envelope and returns conforming content
        // untouched, so the tests below assert against exactly what they pass in.
        $this->mockConverterService->shouldReceive('normalize')->andReturnUsing(fn(array $d): array => $d);
        $this->mockVolGrabService = m::mock(VolGrabReplacementService::class);
        $this->sut = new IssueSectionRenderer($this->mockConverterService, $this->mockVolGrabService);
    }

    public function testRenderWithHeadingAndContent(): void
    {
        $heading = 'Test Issue Heading';
        $content = [
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => 'Issue content here']],
            ],
        ];
        $jsonContent = json_encode($content);

        $mockIssue = m::mock(LetterInstanceIssue::class);
        $mockIssue->expects('getHeading')->withNoArgs()
            ->andReturn($heading);
        $mockIssue->expects('getEffectiveContent')->withNoArgs()
            ->andReturn($content);

        $this->mockVolGrabService->expects('replaceGrabs')
            ->with($jsonContent, [])
            ->andReturn($jsonContent);

        $this->mockConverterService->expects('convertJsonToHtml')
            ->with($jsonContent)
            ->andReturn('<p>Issue content here</p>');

        $result = $this->sut->render($mockIssue);

        $expected = '<div class="issue">' .
            '<h4 class="issue-heading">' . htmlspecialchars($heading) . '</h4>' .
            '<div class="issue-body"><p>Issue content here</p></div>' .
            '</div>';

        $this->assertSame($expected, $result);
    }

    public function testRenderWithHeadingOnly(): void
    {
        $heading = 'Test Issue Heading';

        $mockIssue = m::mock(LetterInstanceIssue::class);
        $mockIssue->expects('getHeading')->withNoArgs()
            ->andReturn($heading);
        $mockIssue->expects('getEffectiveContent')->withNoArgs()
            ->andReturn(null);

        $result = $this->sut->render($mockIssue);

        $expected = '<div class="issue">' .
            '<h4 class="issue-heading">' . htmlspecialchars($heading) . '</h4>' .
            '</div>';

        $this->assertSame($expected, $result);
    }

    public function testRenderWithContentOnly(): void
    {
        $content = [
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => 'Issue content here']],
            ],
        ];
        $jsonContent = json_encode($content);

        $mockIssue = m::mock(LetterInstanceIssue::class);
        $mockIssue->expects('getHeading')->withNoArgs()
            ->andReturn(null);
        $mockIssue->expects('getEffectiveContent')->withNoArgs()
            ->andReturn($content);

        $this->mockVolGrabService->expects('replaceGrabs')
            ->with($jsonContent, [])
            ->andReturn($jsonContent);

        $this->mockConverterService->expects('convertJsonToHtml')
            ->with($jsonContent)
            ->andReturn('<p>Issue content here</p>');

        $result = $this->sut->render($mockIssue);

        $expected = '<div class="issue">' .
            '<div class="issue-body"><p>Issue content here</p></div>' .
            '</div>';

        $this->assertSame($expected, $result);
    }

    public function testRenderWithEmptyHeadingAndContent(): void
    {
        $mockIssue = m::mock(LetterInstanceIssue::class);
        $mockIssue->expects('getHeading')->withNoArgs()
            ->andReturn('');
        $mockIssue->expects('getEffectiveContent')->withNoArgs()
            ->andReturn([]);

        $result = $this->sut->render($mockIssue);

        $expected = '<div class="issue"></div>';

        $this->assertSame($expected, $result);
    }

    public function testRenderThrowsExceptionForUnsupportedEntity(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('IssueSectionRenderer only supports LetterInstanceIssue entities');

        $unsupportedEntity = new \stdClass();
        $this->sut->render($unsupportedEntity);
    }

    public function testRenderThrowsExceptionForLetterInstanceSection(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('IssueSectionRenderer only supports LetterInstanceIssue entities');

        $mockSection = m::mock(LetterInstanceSection::class);
        $this->sut->render($mockSection);
    }

    public function testSupportsLetterInstanceIssue(): void
    {
        $mockIssue = m::mock(LetterInstanceIssue::class);

        $this->assertTrue($this->sut->supports($mockIssue));
    }

    public function testSupportsReturnsFalseForOtherObjects(): void
    {
        $otherObject = new \stdClass();

        $this->assertFalse($this->sut->supports($otherObject));
    }

    public function testSupportsReturnsFalseForLetterInstanceSection(): void
    {
        $mockSection = m::mock(LetterInstanceSection::class);

        $this->assertFalse($this->sut->supports($mockSection));
    }

    public function testRenderEscapesHtmlInHeading(): void
    {
        $heading = 'Test <script>alert("xss")</script> Heading';

        $mockIssue = m::mock(LetterInstanceIssue::class);
        $mockIssue->expects('getHeading')->withNoArgs()
            ->andReturn($heading);
        $mockIssue->expects('getEffectiveContent')->withNoArgs()
            ->andReturn(null);

        $result = $this->sut->render($mockIssue);

        // Verify XSS is escaped
        $this->assertStringContainsString('&lt;script&gt;', $result);
        $this->assertStringNotContainsString('<script>', $result);
    }

    public function testRenderCallsVolGrabReplacement(): void
    {
        $heading = 'Issue Heading';
        $content = [
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => 'Issue for [[OP_NAME]]']],
            ],
        ];
        $jsonContent = json_encode($content);
        $context = ['licence' => 456];

        $replacedContent = [
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => 'Issue for Test Company']],
            ],
        ];
        $replacedJson = json_encode($replacedContent);

        $mockIssue = m::mock(LetterInstanceIssue::class);
        $mockIssue->expects('getHeading')->withNoArgs()
            ->andReturn($heading);
        $mockIssue->expects('getEffectiveContent')->withNoArgs()
            ->andReturn($content);

        $this->mockVolGrabService->shouldReceive('replaceGrabs')
            ->with($jsonContent, $context)
            ->once()
            ->andReturn($replacedJson);

        $this->mockConverterService->expects('convertJsonToHtml')
            ->with($replacedJson)
            ->andReturn('<p>Issue for Test Company</p>');

        $result = $this->sut->render($mockIssue, $context);

        $expected = '<div class="issue">' .
            '<h4 class="issue-heading">Issue Heading</h4>' .
            '<div class="issue-body"><p>Issue for Test Company</p></div>' .
            '</div>';

        $this->assertSame($expected, $result);
    }

    public function testAnOtherIssuesWrittenHeadingIsEscaped(): void
    {
        $version = new \Dvsa\Olcs\Api\Entity\Letter\LetterIssueVersion();
        $version->setHeading('Other issue');
        $version->setIsOther(true);
        $issue = new LetterInstanceIssue();
        $issue->setLetterIssueVersion($version);
        $issue->setEditedHeading('<b>x</b> & y');
        $issue->setEditedContentFromArray(['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Body']]]]);
        $this->mockVolGrabService->expects('replaceGrabs')
            ->with('{"blocks":[{"type":"paragraph","data":{"text":"Body"}}]}', [])->andReturnUsing(fn(string $json): string => $json);
        $this->mockConverterService->expects('convertJsonToHtml')
            ->with('{"blocks":[{"type":"paragraph","data":{"text":"Body"}}]}')->andReturn('<p>Body</p>');

        $result = $this->sut->render($issue);

        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt; &amp; y', $result);
        $this->assertStringNotContainsString('<b>x</b>', $result);
    }
}
