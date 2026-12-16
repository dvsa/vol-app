<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Letter;

use Dvsa\Olcs\Api\Domain\QueryHandlerManager;
use Dvsa\Olcs\Api\Service\Date as DateService;
use Dvsa\Olcs\Api\Service\Document\Bookmark\BookmarkFactory;
use Dvsa\Olcs\Api\Service\Document\Bookmark\Base\DynamicBookmark;
use Dvsa\Olcs\Api\Service\Document\Bookmark\Base\StaticBookmark;
use Dvsa\Olcs\Api\Service\Document\Bookmark\Interfaces\DateHelperAwareInterface;
use Dvsa\Olcs\Api\Service\Letter\GrabOutcomeCollector;
use Dvsa\Olcs\Api\Service\Letter\VolGrabReplacementService;
use Dvsa\Olcs\Api\Domain\TranslatorAwareInterface;
use Dvsa\Olcs\Transfer\Query\QueryInterface;
use Laminas\I18n\Translator\TranslatorInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Logging\Log\Logger;

/**
 * VolGrabReplacementService Test
 */
final class VolGrabReplacementServiceTest extends MockeryTestCase
{
    private VolGrabReplacementService $service;
    private BookmarkFactory&m\MockInterface $mockBookmarkFactory;
    private QueryHandlerManager&m\MockInterface $mockQueryHandler;
    private DateService&m\MockInterface $mockDateService;
    private TranslatorInterface&m\MockInterface $mockTranslator;

    #[\Override]
    public function setUp(): void
    {
        $this->mockBookmarkFactory = m::mock(BookmarkFactory::class);
        $this->mockQueryHandler = m::mock(QueryHandlerManager::class);
        $this->mockDateService = m::mock(DateService::class);
        $this->mockTranslator = m::mock(TranslatorInterface::class);

        $this->service = new VolGrabReplacementService(
            $this->mockBookmarkFactory,
            $this->mockQueryHandler,
            $this->mockDateService,
            $this->mockTranslator
        );

        // Initialize Logger properly (Logger is static)
        Logger::setLogger(new \Psr\Log\NullLogger());
    }

    #[\Override]
    public function tearDown(): void
    {
        m::close();
    }

    public function testReplaceGrabsReturnsEmptyStringWhenGivenEmptyString(): void
    {
        $result = $this->service->replaceGrabs('', []);

        $this->assertSame('', $result);
    }

    public function testReplaceGrabsReturnsOriginalJsonWhenNoTokensFound(): void
    {
        $json = json_encode(['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Hello World']]]]);

        $result = $this->service->replaceGrabs($json, ['licence' => 7]);

        $this->assertSame($json, $result);
    }

    public function testReplaceGrabsSuccessfullyReplacesStaticBookmark(): void
    {
        $json = json_encode([
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => 'Date: [[TODAYS_DATE]]']]
            ]
        ]);

        // Mock static bookmark
        $mockBookmark = m::mock(StaticBookmark::class);
        $mockBookmark->shouldReceive('setParser')->once()->andReturnNull();
        $mockBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(true);
        $mockBookmark->expects('render')->withNoArgs()->andReturn('11/11/2025');
        $mockBookmark->expects('isPreformatted')->withNoArgs()->andReturn(false);

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('TODAYS_DATE')
            ->once()
            ->andReturn($mockBookmark);

        $result = $this->service->replaceGrabs($json, ['user' => 1]);
        $decoded = json_decode($result, true);

        $this->assertStringContainsString('11/11/2025', (string) $decoded['blocks'][0]['data']['text']);
        $this->assertStringNotContainsString('[[TODAYS_DATE]]', (string) $decoded['blocks'][0]['data']['text']);
    }

    public function testReplaceGrabsSuccessfullyReplacesDynamicBookmark(): void
    {
        $json = json_encode([
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => 'Operator: [[OP_NAME]]']]
            ]
        ]);

        // Mock dynamic bookmark
        $mockBookmark = m::mock(DynamicBookmark::class, DateHelperAwareInterface::class);
        $mockBookmark->shouldReceive('setParser')->once()->andReturnNull();
        $mockBookmark->shouldReceive('setDateHelper')->with($this->mockDateService)->once()->andReturnNull();
        $mockBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(false);

        $mockQuery = m::mock(QueryInterface::class);
        $mockBookmark->shouldReceive('validateDataAndGetQuery')
            ->with(['licence' => 7, 'user' => 1])
            ->once()
            ->andReturn($mockQuery);

        $queryResult = ['organisation' => ['name' => 'Test Company Ltd']];
        $this->mockQueryHandler->shouldReceive('handleQuery')
            ->with($mockQuery)
            ->once()
            ->andReturn($queryResult);

        $mockBookmark->shouldReceive('setData')->with($queryResult)->once()->andReturnNull();
        $mockBookmark->expects('render')->withNoArgs()->andReturn('Test Company Ltd');
        $mockBookmark->expects('isPreformatted')->withNoArgs()->andReturn(false);

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('OP_NAME')
            ->once()
            ->andReturn($mockBookmark);

        $result = $this->service->replaceGrabs($json, ['licence' => 7, 'user' => 1]);
        $decoded = json_decode($result, true);

        $this->assertStringContainsString('Test Company Ltd', (string) $decoded['blocks'][0]['data']['text']);
        $this->assertStringNotContainsString('[[OP_NAME]]', (string) $decoded['blocks'][0]['data']['text']);
    }

    public function testReplaceGrabsInjectsTranslatorInterfaceIntoBookmark(): void
    {
        $json = json_encode([
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => '[[TEST_TOKEN]]']]
            ]
        ]);

        $mockBookmark = m::mock(StaticBookmark::class, TranslatorAwareInterface::class);
        $mockBookmark->shouldReceive('setParser')->once()->andReturnNull();
        $mockBookmark->shouldReceive('setTranslator')->with($this->mockTranslator)->once()->andReturnNull();
        $mockBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(true);
        $mockBookmark->expects('render')->withNoArgs()->andReturn('Translated Value');
        $mockBookmark->expects('isPreformatted')->withNoArgs()->andReturn(false);

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('TEST_TOKEN')
            ->once()
            ->andReturn($mockBookmark);

        $result = $this->service->replaceGrabs($json, []);

        $this->assertNotEmpty($result);
    }

    public function testReplaceGrabsHandlesBookmarkCreationException(): void
    {
        $json = json_encode([
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => '[[UNKNOWN_TOKEN]]']]
            ]
        ]);

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('UNKNOWN_TOKEN')
            ->once()
            ->andThrow(new \Exception('Bookmark class not found'));

        // Should log warning but continue processing
        $result = $this->service->replaceGrabs($json, []);
        $decoded = json_decode($result, true);

        // Unresolvable token is stripped so it can't leak into a sent letter
        $this->assertStringNotContainsString('UNKNOWN_TOKEN', (string) $decoded['blocks'][0]['data']['text']);
    }

    public function testReplaceGrabsHandlesQueryExecutionException(): void
    {
        $json = json_encode([
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => '[[OP_NAME]]']]
            ]
        ]);

        $mockBookmark = m::mock(DynamicBookmark::class);
        $mockBookmark->shouldReceive('setParser')->once()->andReturnNull();
        $mockBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(false);

        $mockQuery = m::mock(QueryInterface::class);
        $mockBookmark->shouldReceive('validateDataAndGetQuery')
            ->with(['licence' => 999])
            ->once()
            ->andReturn($mockQuery);

        $this->mockQueryHandler->shouldReceive('handleQuery')
            ->with($mockQuery)
            ->once()
            ->andThrow(new \Exception('Database connection failed'));

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('OP_NAME')
            ->once()
            ->andReturn($mockBookmark);

        // Should log error but continue processing
        $result = $this->service->replaceGrabs($json, ['licence' => 999]);
        $decoded = json_decode($result, true);

        // Failed-query token is stripped so it can't leak into a sent letter
        $this->assertStringNotContainsString('OP_NAME', (string) $decoded['blocks'][0]['data']['text']);
    }

    public function testReplaceGrabsHandlesRenderException(): void
    {
        $json = json_encode([
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => '[[TEST_TOKEN]]']]
            ]
        ]);

        $mockBookmark = m::mock(StaticBookmark::class);
        $mockBookmark->shouldReceive('setParser')->once()->andReturnNull();
        $mockBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(true);
        $mockBookmark->shouldReceive('render')->withNoArgs()
            ->once()
            ->andThrow(new \Exception('Rendering failed'));

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('TEST_TOKEN')
            ->once()
            ->andReturn($mockBookmark);

        // Should log warning but continue processing
        $result = $this->service->replaceGrabs($json, []);
        $decoded = json_decode($result, true);

        // Failed-render token is stripped so it can't leak into a sent letter
        $this->assertStringNotContainsString('TEST_TOKEN', (string) $decoded['blocks'][0]['data']['text']);
    }

    public function testReplaceGrabsHandlesTopLevelException(): void
    {
        // Pass invalid JSON to trigger exception in main try/catch
        $invalidJson = 'invalid{json';

        // Should catch exception and return original content
        $result = $this->service->replaceGrabs($invalidJson, []);

        $this->assertSame($invalidJson, $result);
    }

    public function testReplaceGrabsHandlesMultipleTokensWithMixedSuccess(): void
    {
        $json = json_encode([
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => '[[GOOD_TOKEN]] and [[BAD_TOKEN]]']]
            ]
        ]);

        // Good token
        $mockGoodBookmark = m::mock(StaticBookmark::class);
        $mockGoodBookmark->shouldReceive('setParser')->once()->andReturnNull();
        $mockGoodBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(true);
        $mockGoodBookmark->expects('render')->withNoArgs()->andReturn('SUCCESS');
        $mockGoodBookmark->expects('isPreformatted')->withNoArgs()->andReturn(false);

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('GOOD_TOKEN')
            ->once()
            ->andReturn($mockGoodBookmark);

        // Bad token throws exception
        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('BAD_TOKEN')
            ->once()
            ->andThrow(new \Exception('Bad token'));

        $result = $this->service->replaceGrabs($json, []);
        $decoded = json_decode($result, true);

        // Good token replaced, unresolvable token stripped
        $this->assertStringContainsString('SUCCESS', (string) $decoded['blocks'][0]['data']['text']);
        $this->assertStringNotContainsString('BAD_TOKEN', (string) $decoded['blocks'][0]['data']['text']);
    }

    public function testReplaceGrabsSkipsStaticBookmarksInQueryExecution(): void
    {
        $json = json_encode([
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => '[[STATIC_TOKEN]]']]
            ]
        ]);

        $mockBookmark = m::mock(StaticBookmark::class);
        $mockBookmark->shouldReceive('setParser')->once()->andReturnNull();
        $mockBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(true);
        $mockBookmark->expects('render')->withNoArgs()->andReturn('Static Value');
        $mockBookmark->expects('isPreformatted')->withNoArgs()->andReturn(false);

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('STATIC_TOKEN')
            ->once()
            ->andReturn($mockBookmark);

        // Query handler should NOT be called for static bookmarks
        $this->mockQueryHandler->shouldNotReceive('handleQuery');

        $result = $this->service->replaceGrabs($json, []);

        $this->assertNotEmpty($result);
    }

    // Tests for replaceGrabsInHtml method

    public function testReplaceGrabsInHtmlReturnsEmptyStringWhenGivenEmptyString(): void
    {
        $result = $this->service->replaceGrabsInHtml('', []);

        $this->assertSame('', $result);
    }

    public function testReplaceGrabsInHtmlReturnsOriginalHtmlWhenNoTokensFound(): void
    {
        $html = '<html><body><p>Hello World</p></body></html>';

        $result = $this->service->replaceGrabsInHtml($html, ['licence' => 7]);

        $this->assertSame($html, $result);
    }

    public function testReplaceGrabsInHtmlSuccessfullyReplacesStaticBookmark(): void
    {
        $html = '<html><body><p>Date: [[TODAYS_DATE]]</p></body></html>';

        $mockBookmark = m::mock(StaticBookmark::class);
        $mockBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(true);
        $mockBookmark->expects('render')->withNoArgs()->andReturn('23rd January 2026');

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('TODAYS_DATE')
            ->once()
            ->andReturn($mockBookmark);

        $result = $this->service->replaceGrabsInHtml($html, ['user' => 1]);

        $this->assertStringContainsString('23rd January 2026', $result);
        $this->assertStringNotContainsString('[[TODAYS_DATE]]', $result);
    }

    public function testReplaceGrabsInHtmlSuccessfullyReplacesDynamicBookmark(): void
    {
        $html = '<div>Operator: [[OP_NAME]]</div>';

        $mockBookmark = m::mock(DynamicBookmark::class, DateHelperAwareInterface::class);
        $mockBookmark->shouldReceive('setDateHelper')->with($this->mockDateService)->once()->andReturnNull();
        $mockBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(false);

        $mockQuery = m::mock(QueryInterface::class);
        $mockBookmark->shouldReceive('validateDataAndGetQuery')
            ->with(['licence' => 7])
            ->once()
            ->andReturn($mockQuery);

        $queryResult = ['organisation' => ['name' => 'Test Company Ltd']];
        $this->mockQueryHandler->shouldReceive('handleQuery')
            ->with($mockQuery)
            ->once()
            ->andReturn($queryResult);

        $mockBookmark->shouldReceive('setData')->with($queryResult)->once()->andReturnNull();
        $mockBookmark->expects('render')->withNoArgs()->andReturn('Test Company Ltd');

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('OP_NAME')
            ->once()
            ->andReturn($mockBookmark);

        $result = $this->service->replaceGrabsInHtml($html, ['licence' => 7]);

        $this->assertStringContainsString('Test Company Ltd', $result);
        $this->assertStringNotContainsString('[[OP_NAME]]', $result);
    }

    public function testReplaceGrabsInHtmlInjectsTranslatorInterfaceIntoBookmark(): void
    {
        $html = '<p>[[TEST_TOKEN]]</p>';

        $mockBookmark = m::mock(StaticBookmark::class, TranslatorAwareInterface::class);
        $mockBookmark->shouldReceive('setTranslator')->with($this->mockTranslator)->once()->andReturnNull();
        $mockBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(true);
        $mockBookmark->expects('render')->withNoArgs()->andReturn('Translated Value');

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('TEST_TOKEN')
            ->once()
            ->andReturn($mockBookmark);

        $result = $this->service->replaceGrabsInHtml($html, []);

        $this->assertStringContainsString('Translated Value', $result);
    }

    public function testReplaceGrabsInHtmlHandlesBookmarkCreationException(): void
    {
        $html = '<p>[[UNKNOWN_TOKEN]]</p>';

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('UNKNOWN_TOKEN')
            ->once()
            ->andThrow(new \Exception('Bookmark class not found'));

        $result = $this->service->replaceGrabsInHtml($html, []);

        // Unresolvable token is stripped so it can't leak into a sent letter
        $this->assertStringNotContainsString('UNKNOWN_TOKEN', $result);
    }

    public function testReplaceGrabsInHtmlHandlesMultipleTokens(): void
    {
        $html = '<html>Date: [[TODAYS_DATE]] Name: [[OP_NAME]]</html>';

        $mockDateBookmark = m::mock(StaticBookmark::class);
        $mockDateBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(true);
        $mockDateBookmark->expects('render')->withNoArgs()->andReturn('23rd January 2026');

        $mockNameBookmark = m::mock(DynamicBookmark::class);
        $mockNameBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(false);

        $mockQuery = m::mock(QueryInterface::class);
        $mockNameBookmark->shouldReceive('validateDataAndGetQuery')
            ->with(['licence' => 123])
            ->once()
            ->andReturn($mockQuery);

        $this->mockQueryHandler->shouldReceive('handleQuery')
            ->with($mockQuery)
            ->once()
            ->andReturn(['name' => 'ACME Ltd']);

        $mockNameBookmark->shouldReceive('setData')->with(['name' => 'ACME Ltd'])->once()->andReturnNull();
        $mockNameBookmark->expects('render')->withNoArgs()->andReturn('ACME Ltd');

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('TODAYS_DATE')
            ->once()
            ->andReturn($mockDateBookmark);

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('OP_NAME')
            ->once()
            ->andReturn($mockNameBookmark);

        $result = $this->service->replaceGrabsInHtml($html, ['licence' => 123]);

        $this->assertStringContainsString('23rd January 2026', $result);
        $this->assertStringContainsString('ACME Ltd', $result);
        $this->assertStringNotContainsString('[[TODAYS_DATE]]', $result);
        $this->assertStringNotContainsString('[[OP_NAME]]', $result);
    }

    public function testReplaceGrabsInHtmlPreservesHtmlStructure(): void
    {
        $html = '<div class="header">
            <h1>Letter</h1>
            <p>Date: [[TODAYS_DATE]]</p>
        </div>';

        $mockBookmark = m::mock(StaticBookmark::class);
        $mockBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(true);
        $mockBookmark->expects('render')->withNoArgs()->andReturn('23rd January 2026');

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('TODAYS_DATE')
            ->once()
            ->andReturn($mockBookmark);

        $result = $this->service->replaceGrabsInHtml($html, []);

        // HTML structure should be preserved
        $this->assertStringContainsString('<div class="header">', $result);
        $this->assertStringContainsString('<h1>Letter</h1>', $result);
        $this->assertStringContainsString('23rd January 2026', $result);
    }

    public function testReplaceGrabsInHtmlConvertsNewlinesToBrTags(): void
    {
        $html = '<div>Address: [[TA_ADDRESS]]</div>';

        $mockBookmark = m::mock(StaticBookmark::class);
        $mockBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(true);
        $mockBookmark->expects('render')->withNoArgs()->andReturn("Line 1\nLine 2\nLine 3");

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('TA_ADDRESS')
            ->once()
            ->andReturn($mockBookmark);

        $result = $this->service->replaceGrabsInHtml($html, []);

        $this->assertStringContainsString('Line 1<br>' . "\n" . 'Line 2<br>' . "\n" . 'Line 3', $result);
    }

    public function testReplaceGrabsInHtmlEscapesMarkupInValues(): void
    {
        // This pass runs after the purifier, so a value with markup must land as literal text.
        $html = '<p>Dear [[OP_NAME]]</p>';

        $mockBookmark = m::mock(StaticBookmark::class);
        $mockBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(true);
        $mockBookmark->expects('render')->withNoArgs()->andReturn("Acme <img src=x onerror=alert(1)>\n& Sons");

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('OP_NAME')
            ->once()
            ->andReturn($mockBookmark);

        $result = $this->service->replaceGrabsInHtml($html, []);

        $this->assertSame('<p>Dear Acme &lt;img src=x onerror=alert(1)&gt;<br>' . "\n" . '&amp; Sons</p>', $result);
    }

    public function testReplaceGrabsStripsUnresolvableTokensInsteadOfLeakingThem(): void
    {
        // A token no bookmark can serve (unknown class, or a dynamic bookmark whose
        // query produced nothing, e.g. CASEWORKER_NAME with no user in context) must
        // not appear as literal [[TOKEN]] text in the letter sent to an operator.
        $json = json_encode([
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => 'Signed: [[NO_SUCH_GRAB]]']],
            ],
        ]);

        $this->mockBookmarkFactory->expects('locate')
            ->with('NO_SUCH_GRAB')
            ->andThrow(new \InvalidArgumentException('Unknown bookmark'));

        $result = $this->service->replaceGrabs($json, []);

        $this->assertStringNotContainsString('NO_SUCH_GRAB', $result);
        $this->assertStringContainsString('Signed: ', $result);
    }

    public function testReplaceGrabsCanLeaveUnresolvableTokensInPlace(): void
    {
        // Generation-time resolution keeps unknown tokens so the render pass can try again.
        $json = json_encode([
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => '[[GOOD_TOKEN]] and [[BAD_TOKEN]]']],
            ],
        ]);

        $mockGoodBookmark = m::mock(StaticBookmark::class);
        $mockGoodBookmark->shouldReceive('setParser')->once()->andReturnNull();
        $mockGoodBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(true);
        $mockGoodBookmark->expects('render')->withNoArgs()->andReturn('SUCCESS');
        $mockGoodBookmark->expects('isPreformatted')->withNoArgs()->andReturn(false);

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('GOOD_TOKEN')
            ->once()
            ->andReturn($mockGoodBookmark);

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('BAD_TOKEN')
            ->once()
            ->andThrow(new \Exception('Bad token'));

        $result = $this->service->replaceGrabs($json, [], false);
        $decoded = json_decode($result, true);

        $this->assertSame('SUCCESS and [[BAD_TOKEN]]', $decoded['blocks'][0]['data']['text']);
    }

    public function testReplaceGrabsRecordsEmptyOutcomeWhenRenderProducesNothing(): void
    {
        // EditorJS render values are ['content' => ..., 'preformatted' => ...] structures;
        // a bookmark that renders to '' (e.g. TradingNames with no trading names) must be
        // recorded EMPTY, not RESOLVED, or the grabEmpty diagnostic never fires.
        $json = json_encode([
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => 'Trading as: [[TRADING_NAMES]]']],
            ],
        ]);

        $mockBookmark = m::mock(StaticBookmark::class);
        $mockBookmark->shouldReceive('setParser')->once()->andReturnNull();
        $mockBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(true);
        $mockBookmark->expects('render')->withNoArgs()->andReturn('');
        $mockBookmark->expects('isPreformatted')->withNoArgs()->andReturn(false);

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('TRADING_NAMES')
            ->once()
            ->andReturn($mockBookmark);

        $collector = new GrabOutcomeCollector();
        $this->service->replaceGrabs($json, [GrabOutcomeCollector::CONTEXT_KEY => $collector]);

        $this->assertSame(['TRADING_NAMES'], $collector->tokensWith(GrabOutcomeCollector::EMPTY));
        $this->assertSame([], $collector->tokensWith(GrabOutcomeCollector::RESOLVED));
    }

    public function testReplaceGrabsRecordsResolvedOutcomeWhenRenderProducesContent(): void
    {
        $json = json_encode([
            'blocks' => [
                ['type' => 'paragraph', 'data' => ['text' => 'Operator: [[OP_NAME]]']],
            ],
        ]);

        $mockBookmark = m::mock(StaticBookmark::class);
        $mockBookmark->shouldReceive('setParser')->once()->andReturnNull();
        $mockBookmark->shouldReceive('isStatic')->withNoArgs()->twice()->andReturn(true);
        $mockBookmark->expects('render')->withNoArgs()->andReturn('ACME Ltd');
        $mockBookmark->expects('isPreformatted')->withNoArgs()->andReturn(false);

        $this->mockBookmarkFactory->shouldReceive('locate')
            ->with('OP_NAME')
            ->once()
            ->andReturn($mockBookmark);

        $collector = new GrabOutcomeCollector();
        $this->service->replaceGrabs($json, [GrabOutcomeCollector::CONTEXT_KEY => $collector]);

        $this->assertSame(['OP_NAME'], $collector->tokensWith(GrabOutcomeCollector::RESOLVED));
        $this->assertSame([], $collector->tokensWith(GrabOutcomeCollector::EMPTY));
    }

    public function testReplaceGrabsInHtmlStripsUnresolvableTokens(): void
    {
        $html = '<p>Signed: [[NO_SUCH_GRAB]]</p>';

        $this->mockBookmarkFactory->expects('locate')
            ->with('NO_SUCH_GRAB')
            ->andThrow(new \InvalidArgumentException('Unknown bookmark'));

        $result = $this->service->replaceGrabsInHtml($html, []);

        $this->assertStringNotContainsString('NO_SUCH_GRAB', $result);
    }
}
