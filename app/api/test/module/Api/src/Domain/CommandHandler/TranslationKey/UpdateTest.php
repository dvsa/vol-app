<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\TranslationKey;

use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\Command\TranslationKeyText\Update;
use Dvsa\Olcs\Api\Domain\Command\TranslationKeyText\Create;
use Dvsa\Olcs\Api\Domain\Exception\RuntimeException;
use Dvsa\Olcs\Api\Domain\Exception\ValidationException;
use Dvsa\Olcs\Api\Service\EditorJs\ConverterService;
use Dvsa\Olcs\Transfer\Command\TranslationKey\GenerateCache;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\CommandHandler\TranslationKey\Update as UpdateHandler;
use Dvsa\Olcs\Api\Domain\Repository\TranslationKey as TranslationKeyRepo;
use Dvsa\Olcs\Api\Domain\Repository\TranslationKeyText as TranslationKeyTextRepo;
use Dvsa\Olcs\Api\Domain\Repository\Language as LanguageRepo;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Transfer\Command\TranslationKey\Update as UpdateCmd;
use Dvsa\Olcs\Api\Entity\System\TranslationKey as TranslationKeyEntity;
use Dvsa\Olcs\Api\Entity\System\TranslationKeyText as TranslationKeyTextEntity;
use Dvsa\Olcs\Api\Entity\System\Language as LanguageEntity;
use Doctrine\Common\Collections\ArrayCollection;

/**
 * Update TranslationKey Test
 *
 * @author Andy Newton <andy@vitri.ltd>
 */
final class UpdateTest extends AbstractCommandHandlerTestCase
{
    private const array RICH_SOURCE = ['time' => 1, 'version' => '2.31.7', 'pluginVersion' => '1.1.0'];

    public function setUp(): void
    {
        $this->sut = new UpdateHandler();
        $this->mockRepo('TranslationKey', TranslationKeyRepo::class);
        $this->mockRepo('TranslationKeyText', TranslationKeyTextRepo::class);
        $this->mockRepo('Language', LanguageRepo::class);
        $this->mockedSmServices[ConverterService::class] = new ConverterService();

        parent::setUp();
    }

    private function richPayload(string $text): string
    {
        return base64_encode(json_encode(self::RICH_SOURCE + [
            'blocks' => [['type' => 'paragraph', 'data' => ['text' => $text, 'size' => 'body']]],
            'renderedHtml' => '<p class="govuk-body">' . $text . '</p>',
        ], JSON_THROW_ON_ERROR));
    }

    private function richSource(string $text): array
    {
        return self::RICH_SOURCE + [
            'blocks' => [['type' => 'paragraph', 'data' => ['text' => $text, 'size' => 'body']]],
        ];
    }

    public function testHandleCommand(): void
    {
        $id = 4095;
        $translationKey = 'TEST_STR_ID';
        $translationsArray = [
            'en_GB' => base64_encode('English'),
            'cy_GB' => base64_encode('Welsh'),
            'en_NI' => base64_encode('English (NI)'),
            'cy_NI' => base64_encode('Welsh (NI)')
        ];

        $cmdData = [
            'id' => $id,
            'translationKey' => $translationKey,
            'translationsArray' => $translationsArray
        ];

        $command = UpdateCmd::create($cmdData);

        $entity = m::mock(TranslationKeyEntity::class);
        $entity->shouldReceive('getFormat')->withNoArgs()->andReturn('text')->twice();

        $tktEntity = m::mock(TranslationKeyTextEntity::class);

        $this->repoMap['TranslationKey']
            ->shouldReceive('fetchById')
            ->with($command->getId())
            ->once()
            ->andReturn($entity);

        $this->repoMap['TranslationKeyText']
            ->shouldReceive('fetchByParentLanguage')
            ->with($id, 2)
            ->once()
            ->andReturn(null);

        $this->repoMap['TranslationKeyText']
            ->shouldReceive('fetchByParentLanguage')
            ->with($id, 3)
            ->once()
            ->andReturn(null);

        $this->repoMap['TranslationKeyText']
            ->shouldReceive('fetchByParentLanguage')
            ->with($id, 4)
            ->once()
            ->andReturn(null);

        $this->repoMap['TranslationKeyText']
            ->shouldReceive('fetchByParentLanguage')
            ->with($id, 1)
            ->once()
            ->andReturn($tktEntity);

        $entity->shouldReceive('getId')
            ->withNoArgs()
            ->times(5)
            ->andReturn($id);

        $tktEntity
            ->shouldReceive('getId')
            ->once()
            ->withNoArgs()
            ->andReturn(22);

        $this->expectedSideEffect(
            Create::class,
            [
                'translationKey' => $id,
                'language' => 2,
                'translatedText' => base64_decode($translationsArray['cy_GB'])
            ],
            new Result(),
            1
        );

        $this->expectedSideEffect(
            Update::class,
            [
                'id' => 22,
                'translatedText' => base64_decode($translationsArray['en_GB'])
            ],
            new Result(),
            1
        );

        $this->expectedSideEffect(
            Create::class,
            [
                'translationKey' => $id,
                'language' => 3,
                'translatedText' => base64_decode($translationsArray['en_NI'])
            ],
            new Result(),
            1
        );

        $this->expectedSideEffect(
            Create::class,
            [
                'translationKey' => $id,
                'language' => 4,
                'translatedText' => base64_decode($translationsArray['cy_NI'])
            ],
            new Result(),
            1
        );

        $cacheResult = new Result();
        $cacheResult->addMessage('Generate cache result message');
        $this->expectedSideEffect(GenerateCache::class, [], $cacheResult);

        $result = $this->sut->handleCommand($command);

        $expected = [
            'id' => [
                'TranslationKey' => 4095
            ],
            'messages' => [
                'Generate cache result message',
                'Translations Updated',
            ]
        ];

        $this->assertSame($expected, $result->toArray());
    }

    public function testHandleCommandBadLanguage(): void
    {
        $id = 'TEST_STR_ID';
        $translationsArray = [
            'ERROR' => 'English'
        ];

        $cmdData = [
            'id' => $id,
            'translationsArray' => $translationsArray
        ];

        $entity = m::mock(TranslationKeyEntity::class);
        $entity->shouldReceive('getFormat')->withNoArgs()->andReturn('text')->twice();

        $command = UpdateCmd::create($cmdData);

        $this->repoMap['TranslationKey']
            ->shouldReceive('fetchById')
            ->with($command->getId())
            ->once()
            ->andReturn($entity);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Error processing translation. Invalid or unsupported language code');

        $this->sut->handleCommand($command);
    }

    public function testRichTranslationStoresPurifiedHtmlAndItsSource(): void
    {
        $payload = base64_encode(json_encode(self::RICH_SOURCE + [
            'blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Hello', 'size' => 'body']]],
            'renderedHtml' => '<p class="govuk-body" onclick="x()">Hello</p><script>bad()</script>',
        ], JSON_THROW_ON_ERROR));
        $command = UpdateCmd::create(['id' => 12, 'format' => 'editorjs', 'translationsArray' => ['en_GB' => $payload]]);

        $entity = m::mock(TranslationKeyEntity::class);
        $entity->shouldReceive('getId')->withNoArgs()->andReturn(12)->twice();
        $entity->shouldReceive('getFormat')->withNoArgs()->andReturn('editorjs')->twice();
        $this->repoMap['TranslationKey']->expects('fetchById')->with(12)->andReturn($entity);
        $this->repoMap['TranslationKeyText']->expects('fetchByParentLanguage')->with(12, 1)->andReturnNull();
        $this->expectedSideEffect(Create::class, [
            'translationKey' => 12,
            'language' => 1,
            'translatedText' => '<p class="govuk-body">Hello</p>',
            'contentJson' => $this->richSource('Hello'),
        ], new Result());
        $this->expectedSideEffect(GenerateCache::class, [], new Result());

        $this->sut->handleCommand($command);
    }

    public function testBlankRichLanguageIsSkippedAndRealOneSaved(): void
    {
        $command = UpdateCmd::create(['id' => 12, 'format' => 'editorjs', 'translationsArray' => [
            'en_GB' => $this->richPayload('Hello'),
            'en_NI' => $this->richPayload(''),
        ]]);

        $entity = m::mock(TranslationKeyEntity::class);
        $entity->shouldReceive('getId')->withNoArgs()->andReturn(12)->twice();
        $entity->shouldReceive('getFormat')->withNoArgs()->andReturn('editorjs')->twice();
        $entity->expects('getTranslationKeyTexts')->withNoArgs()->andReturn(new ArrayCollection());
        $this->repoMap['TranslationKey']->expects('fetchById')->with(12)->andReturn($entity);
        $this->repoMap['TranslationKeyText']->shouldReceive('fetchByParentLanguage')->with(12, 1)->once()->andReturnNull();
        $this->expectedSideEffect(Create::class, [
            'translationKey' => 12,
            'language' => 1,
            'translatedText' => '<p class="govuk-body">Hello</p>',
            'contentJson' => $this->richSource('Hello'),
        ], new Result());
        $this->expectedSideEffect(GenerateCache::class, [], new Result());

        $this->sut->handleCommand($command);
    }

    public function testBlankRichLanguageThatHasWordingIsRejected(): void
    {
        $command = UpdateCmd::create(['id' => 12, 'format' => 'editorjs', 'translationsArray' => [
            'en_GB' => $this->richPayload('Hello'),
            'cy_GB' => $this->richPayload(' '),
        ]]);

        $language = m::mock(LanguageEntity::class);
        $language->expects('getId')->withNoArgs()->andReturn(2);
        $existing = m::mock(TranslationKeyTextEntity::class);
        $existing->expects('getLanguage')->withNoArgs()->andReturn($language);
        $entity = m::mock(TranslationKeyEntity::class);
        $entity->expects('getFormat')->withNoArgs()->andReturn('editorjs');
        $entity->expects('getTranslationKeyTexts')->withNoArgs()->andReturn(new ArrayCollection([$existing]));
        $this->repoMap['TranslationKey']->expects('fetchById')->with(12)->andReturn($entity);
        $this->repoMap['TranslationKeyText']->shouldNotReceive('fetchByParentLanguage');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('A language that has wording cannot be saved blank. Use Delete Text to remove it');
        $this->sut->handleCommand($command);
    }

    public function testEditorSourceIsPurifiedAsWellAsTheHtml(): void
    {
        $blocks = [
            ['id' => 'aB3_-x', 'type' => 'paragraph', 'data' => ['text' => 'Fish &amp; <b>chips</b><img src="x" onerror="bad()">', 'size' => 'body']],
            ['id' => 'cD4', 'type' => 'heading', 'data' => ['text' => 'Title<script>bad()</script>', 'level' => 2, 'size' => 'm']],
            ['id' => 'eF5', 'type' => 'list', 'data' => ['style' => 'bullet', 'spaced' => false, 'items' => [
                '<a href="javascript:bad()">one</a>',
                ['content' => 'two<svg onload="bad()"></svg>', 'items' => ['<i>three</i>']],
            ]]],
        ];
        $payload = base64_encode(json_encode(self::RICH_SOURCE + [
            'blocks' => $blocks,
            'renderedHtml' => '<p class="govuk-body">Hello</p>',
        ], JSON_THROW_ON_ERROR));
        $command = UpdateCmd::create(['id' => 12, 'format' => 'editorjs', 'translationsArray' => ['en_GB' => $payload]]);

        $entity = m::mock(TranslationKeyEntity::class);
        $entity->shouldReceive('getId')->withNoArgs()->andReturn(12)->twice();
        $entity->shouldReceive('getFormat')->withNoArgs()->andReturn('editorjs')->twice();
        $this->repoMap['TranslationKey']->expects('fetchById')->with(12)->andReturn($entity);
        $this->repoMap['TranslationKeyText']->expects('fetchByParentLanguage')->with(12, 1)->andReturnNull();
        $this->expectedSideEffect(Create::class, [
            'translationKey' => 12,
            'language' => 1,
            'translatedText' => '<p class="govuk-body">Hello</p>',
            'contentJson' => self::RICH_SOURCE + ['blocks' => [
                ['id' => 'aB3_-x', 'type' => 'paragraph', 'data' => ['text' => 'Fish &amp; <b>chips</b>', 'size' => 'body']],
                ['id' => 'cD4', 'type' => 'heading', 'data' => ['text' => 'Title', 'level' => 2, 'size' => 'm']],
                ['id' => 'eF5', 'type' => 'list', 'data' => ['style' => 'bullet', 'spaced' => false, 'items' => [
                    '<a>one</a>',
                    ['content' => 'two', 'items' => ['<i>three</i>']],
                ]]],
            ]],
        ], new Result());
        $this->expectedSideEffect(GenerateCache::class, [], new Result());

        $this->sut->handleCommand($command);
    }

    public function testRichKeyNeedsAtLeastOneLanguage(): void
    {
        $command = UpdateCmd::create(['id' => 12, 'format' => 'editorjs', 'translationsArray' => ['en_GB' => $this->richPayload('')]]);

        $entity = m::mock(TranslationKeyEntity::class);
        $entity->expects('getFormat')->withNoArgs()->andReturn('editorjs');
        $entity->expects('getTranslationKeyTexts')->withNoArgs()->andReturn(new ArrayCollection());
        $this->repoMap['TranslationKey']->expects('fetchById')->with(12)->andReturn($entity);
        $this->repoMap['TranslationKeyText']->shouldNotReceive('fetchByParentLanguage');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('At least one language is required');
        $this->sut->handleCommand($command);
    }

    public function testPromotionNeedsEveryExistingLanguage(): void
    {
        $command = UpdateCmd::create(['id' => 12, 'format' => 'editorjs', 'translationsArray' => [
            'en_GB' => $this->richPayload('Hello'),
            'cy_GB' => $this->richPayload(''),
        ]]);
        $language = m::mock(LanguageEntity::class);
        $language->expects('getId')->withNoArgs()->andReturn(2);
        $existing = m::mock(TranslationKeyTextEntity::class);
        $existing->expects('getLanguage')->withNoArgs()->andReturn($language);
        $entity = m::mock(TranslationKeyEntity::class);
        $entity->expects('getFormat')->withNoArgs()->andReturn('text');
        $entity->expects('getTranslationKeyTexts')->withNoArgs()->andReturn(new ArrayCollection([$existing]));
        $this->repoMap['TranslationKey']->expects('fetchById')->with(12)->andReturn($entity);
        $this->repoMap['TranslationKey']->shouldNotReceive('save');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Every existing language must be converted before promotion');
        $this->sut->handleCommand($command);
    }

    public function testPromotionSavesFormatAndConvertedLanguages(): void
    {
        $command = UpdateCmd::create(['id' => 12, 'format' => 'editorjs', 'translationsArray' => ['en_GB' => $this->richPayload('Hello')]]);
        $language = m::mock(LanguageEntity::class);
        $language->expects('getId')->withNoArgs()->andReturn(1);
        $existing = m::mock(TranslationKeyTextEntity::class);
        $existing->expects('getLanguage')->withNoArgs()->andReturn($language);
        $existing->expects('getId')->withNoArgs()->andReturn(77);
        $entity = m::mock(TranslationKeyEntity::class);
        $entity->shouldReceive('getId')->withNoArgs()->andReturn(12)->twice();
        $entity->shouldReceive('getFormat')->withNoArgs()->andReturn('text')->twice();
        $entity->expects('getTranslationKeyTexts')->withNoArgs()->andReturn(new ArrayCollection([$existing]));
        $entity->shouldReceive('setFormat')->with('editorjs')->once()->andReturnSelf();
        $this->repoMap['TranslationKey']->expects('fetchById')->with(12)->andReturn($entity);
        $this->repoMap['TranslationKey']->shouldReceive('save')->with($entity)->once()->andReturnNull();
        $this->repoMap['TranslationKeyText']->expects('fetchByParentLanguage')->with(12, 1)->andReturn($existing);
        $this->expectedSideEffect(Update::class, [
            'id' => 77,
            'translatedText' => '<p class="govuk-body">Hello</p>',
            'contentJson' => $this->richSource('Hello'),
        ], new Result());
        $this->expectedSideEffect(GenerateCache::class, [], new Result());

        $this->sut->handleCommand($command);
    }

    public function testPlainTextSaveCannotOverwriteRichKey(): void
    {
        $command = UpdateCmd::create(['id' => 12, 'format' => 'text', 'translationsArray' => ['en_GB' => base64_encode('<p>Hello</p>')]]);
        $entity = m::mock(TranslationKeyEntity::class);
        $entity->expects('getFormat')->withNoArgs()->andReturn('editorjs');
        $this->repoMap['TranslationKey']->expects('fetchById')->with(12)->andReturn($entity);
        $this->repoMap['TranslationKey']->shouldNotReceive('save');
        $this->repoMap['TranslationKeyText']->shouldNotReceive('fetchByParentLanguage');

        $this->expectException(ValidationException::class);
        $this->sut->handleCommand($command);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpInvalidRichDocuments')]
    public function testRichKeyRejectsAnythingButTheEditorsDocument(string $payload): void
    {
        $command = UpdateCmd::create(['id' => 12, 'translationsArray' => ['en_GB' => base64_encode($payload)]]);
        $entity = m::mock(TranslationKeyEntity::class);
        $entity->shouldReceive('getFormat')->withNoArgs()->andReturn('editorjs')->twice();
        $this->repoMap['TranslationKey']->expects('fetchById')->with(12)->andReturn($entity);
        $this->repoMap['TranslationKey']->shouldNotReceive('save');
        $this->repoMap['TranslationKeyText']->shouldNotReceive('fetchByParentLanguage');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid EditorJS document');
        $this->sut->handleCommand($command);
    }

    public static function dpInvalidRichDocuments(): array
    {
        $blocks = [['type' => 'paragraph', 'data' => ['text' => 'Hello']]];

        return [
            'raw html' => ['<p>Hello</p>'],
            'broken json' => ['{invalid'],
            'no rendered html' => [json_encode(['blocks' => $blocks, 'pluginVersion' => '1.1.0'])],
            'no library version' => [json_encode(['blocks' => $blocks, 'renderedHtml' => '<p>Hello</p>'])],
            'block without data' => [json_encode(['blocks' => [['type' => 'paragraph']], 'renderedHtml' => '', 'pluginVersion' => '1.1.0'])],
        ];
    }

    public function testDescriptionCanChangeAlongsideLanguageEdits(): void
    {
        $command = UpdateCmd::create(['id' => 12, 'description' => 'New page name', 'translationsArray' => ['en_GB' => base64_encode('Hello')]]);
        $entity = m::mock(TranslationKeyEntity::class);
        $entity->shouldReceive('getFormat')->withNoArgs()->andReturn('text')->twice();
        $entity->expects('getDescription')->withNoArgs()->andReturn('Old page name');
        $entity->shouldReceive('setDescription')->with('New page name')->once()->andReturnSelf();
        $entity->shouldReceive('getId')->withNoArgs()->andReturn(12)->twice();
        $this->repoMap['TranslationKey']->expects('fetchById')->with(12)->andReturn($entity);
        $this->repoMap['TranslationKey']->shouldReceive('save')->with($entity)->once()->andReturnNull();
        $this->repoMap['TranslationKeyText']->expects('fetchByParentLanguage')->with(12, 1)->andReturnNull();
        $this->expectedSideEffect(Create::class, [
            'translationKey' => 12,
            'language' => 1,
            'translatedText' => 'Hello',
        ], new Result());
        $this->expectedSideEffect(GenerateCache::class, [], new Result());

        $this->sut->handleCommand($command);
    }

    public function testUnchangedLongDescriptionIsLeftAlone(): void
    {
        $description = str_repeat('a', 370);
        $command = UpdateCmd::create(['id' => 12, 'description' => $description, 'translationsArray' => ['en_GB' => base64_encode('Hello')]]);
        $entity = m::mock(TranslationKeyEntity::class);
        $entity->shouldReceive('getFormat')->withNoArgs()->andReturn('text')->twice();
        $entity->expects('getDescription')->withNoArgs()->andReturn($description);
        $entity->shouldNotReceive('setDescription');
        $entity->shouldReceive('getId')->withNoArgs()->andReturn(12)->twice();
        $this->repoMap['TranslationKey']->expects('fetchById')->with(12)->andReturn($entity);
        $this->repoMap['TranslationKey']->shouldNotReceive('save');
        $this->repoMap['TranslationKeyText']->expects('fetchByParentLanguage')->with(12, 1)->andReturnNull();
        $this->expectedSideEffect(Create::class, [
            'translationKey' => 12,
            'language' => 1,
            'translatedText' => 'Hello',
        ], new Result());
        $this->expectedSideEffect(GenerateCache::class, [], new Result());

        $this->sut->handleCommand($command);
    }

    public function testEmptyDescriptionDoesNotTurnNullIntoBlank(): void
    {
        $command = UpdateCmd::create(['id' => 12, 'description' => '', 'translationsArray' => ['en_GB' => base64_encode('Hello')]]);
        $entity = m::mock(TranslationKeyEntity::class);
        $entity->shouldReceive('getFormat')->withNoArgs()->andReturn('text')->twice();
        $entity->expects('getDescription')->withNoArgs()->andReturnNull();
        $entity->shouldNotReceive('setDescription');
        $entity->shouldReceive('getId')->withNoArgs()->andReturn(12)->twice();
        $this->repoMap['TranslationKey']->expects('fetchById')->with(12)->andReturn($entity);
        $this->repoMap['TranslationKey']->shouldNotReceive('save');
        $this->repoMap['TranslationKeyText']->expects('fetchByParentLanguage')->with(12, 1)->andReturnNull();
        $this->expectedSideEffect(Create::class, [
            'translationKey' => 12,
            'language' => 1,
            'translatedText' => 'Hello',
        ], new Result());
        $this->expectedSideEffect(GenerateCache::class, [], new Result());

        $this->sut->handleCommand($command);
    }

    public function testRichDescriptionCanChangeAlongsideLanguageEdits(): void
    {
        $command = UpdateCmd::create(['id' => 12, 'description' => 'New page name', 'translationsArray' => ['en_GB' => $this->richPayload('Hello')]]);
        $entity = m::mock(TranslationKeyEntity::class);
        $entity->shouldReceive('getFormat')->withNoArgs()->andReturn('editorjs')->twice();
        $entity->expects('getDescription')->withNoArgs()->andReturn('Old page name');
        $entity->shouldReceive('setDescription')->with('New page name')->once()->andReturnSelf();
        $entity->shouldReceive('getId')->withNoArgs()->andReturn(12)->twice();
        $this->repoMap['TranslationKey']->expects('fetchById')->with(12)->andReturn($entity);
        $this->repoMap['TranslationKey']->shouldReceive('save')->with($entity)->once()->andReturnNull();
        $this->repoMap['TranslationKeyText']->expects('fetchByParentLanguage')->with(12, 1)->andReturnNull();
        $this->expectedSideEffect(Create::class, [
            'translationKey' => 12,
            'language' => 1,
            'translatedText' => '<p class="govuk-body">Hello</p>',
            'contentJson' => $this->richSource('Hello'),
        ], new Result());
        $this->expectedSideEffect(GenerateCache::class, [], new Result());

        $this->sut->handleCommand($command);
    }
}
