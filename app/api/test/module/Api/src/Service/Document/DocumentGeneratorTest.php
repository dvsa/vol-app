<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Document;

use Dvsa\Olcs\Api\Domain\Query\Bookmark\ApplicationBundle;
use Dvsa\Olcs\Api\Domain\Query\Bookmark\LicenceBundle;
use Dvsa\Olcs\Api\Service\Document\DocumentGenerator;
use Dvsa\Olcs\Api\Service\Document\NamingService;
use Dvsa\Olcs\DocumentShare\Data\Object\File as DsFile;
use Dvsa\Olcs\Transfer\Query\QueryInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Psr\Container\ContainerInterface;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Service\Document\DocumentGenerator::class)]
#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
final class DocumentGeneratorTest extends MockeryTestCase
{
    /** @var  DocumentGenerator */
    protected $sut;

    /** @var  m\MockInterface */
    protected $contentStore;
    /** @var  m\MockInterface */
    protected $document;
    /** @var  m\MockInterface */
    protected $queryHandlerManager;
    /** @var  m\MockInterface */
    protected $fileUploader;
    /** @var  m\MockInterface */
    protected $documentRepo;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = new DocumentGenerator();

        $this->contentStore = m::mock();
        $this->document = m::mock();
        $this->queryHandlerManager = m::mock();
        $this->fileUploader = m::mock();
        $namingService = m::mock(NamingService::class);
        $this->documentRepo = m::mock();

        /** @var \Laminas\ServiceManager\ServiceLocatorInterface $sm */
        $sm = m::mock(ContainerInterface::class)
            ->expects('get')->with('ContentStore')->andReturn($this->contentStore)
            ->shouldReceive('get')->with('Document')->once()->andReturn($this->document)
            ->shouldReceive('get')->with('QueryHandlerManager')->once()->andReturn($this->queryHandlerManager)
            ->shouldReceive('get')->with('FileUploader')->once()->andReturn($this->fileUploader)
            ->shouldReceive('get')->with('DocumentNamingService')->andReturn($namingService)
            ->shouldReceive('get')->with('RepositoryServiceManager')->once()->andReturn(
                m::mock()->expects('get')->with('Document')->andReturn($this->documentRepo)->getMock()
            )
            ->getMock();

        $this->sut->__invoke($sm, DocumentGenerator::class);
    }

    public function testGenerateFromTemplateUsesRepoTrackedTemplateWithoutContentStore(): void
    {
        // the *DiscTemplateGotenberg templates are repo-tracked next to
        // DocumentGenerator and must be served from disk - the content store
        // must not be consulted for the /templates/... path at all
        $expectedContent = file_get_contents(
            __DIR__ . '/../../../../../../module/Api/src/Service/Document/Template/GVDiscTemplateGotenberg.rtf'
        );
        $this->assertNotFalse($expectedContent);

        $this->contentStore->expects('read')
            ->with('GVDiscTemplateGotenberg')
            ->andReturn(null);
        $this->contentStore->shouldNotReceive('read')
            ->with('/templates/GVDiscTemplateGotenberg.rtf');

        $isRepoTemplate = m::on(
            static fn ($file) => $file instanceof \Dvsa\Olcs\DocumentShare\Data\Object\File
                && $file->getContent() === $expectedContent
        );

        $this->document
            ->expects('getBookmarkQueries')
            ->with($isRepoTemplate, [])
            ->andReturn([])
            ->shouldReceive('populateBookmarks')
            ->with($isRepoTemplate, [])->once()
            ->andReturn('populated');

        $this->assertSame('populated', $this->sut->generateFromTemplate('GVDiscTemplateGotenberg'));
    }

    public function testGenerateFromTemplateWithEmptyQuery(): void
    {
        $this->contentStore->expects('read')
            ->with('x')
            ->andReturn(null)
            ->shouldReceive('read')
            ->with('/templates/x.rtf')->once()
            ->andReturn('file');

        $this->document
            ->expects('getBookmarkQueries')
            ->with('file', [])
            ->andReturn([])
            ->shouldReceive('populateBookmarks')
            ->with('file', [])->once();

        $this->sut->generateFromTemplate('x');
    }

    public function testGenerateFromTemplateWithQuery(): void
    {
        $query = [
            'a' => m::mock(QueryInterface::class),
            'b' => [
                m::mock(QueryInterface::class),
                m::mock(QueryInterface::class)
            ]
        ];

        $this->contentStore->expects('read')
            ->with('x')
            ->andReturn(null)
            ->shouldReceive('read')
            ->with('/templates/x.rtf')->once()
            ->andReturn('file');

        $this->document->expects('getBookmarkQueries')
            ->with('file', ['y' => 1])
            ->andReturn($query)
            ->shouldReceive('populateBookmarks')
            ->with('file', ['a' => ['a' => 1], 'b' => [['b' => 1], ['b' => 2]], 'z' => 2])->once();

        $this->queryHandlerManager->shouldReceive('handleQuery')
            ->once()
            ->with($query['a'])
            ->andReturn(['a' => 1])
            ->shouldReceive('handleQuery')
            ->once()
            ->with($query['b'][0])
            ->andReturn(['b' => 1])
            ->shouldReceive('handleQuery')
            ->once()
            ->with($query['b'][1])
            ->andReturn(['b' => 2]);

        $this->sut->generateFromTemplate('x', ['y' => 1], ['z' => 2]);
    }

    public function testGenerateFromTemplateWithQueryThrowException(): void
    {
        $this->expectException(\Exception::class);

        $this->contentStore->expects('read')
            ->with('x')
            ->andReturn(null)
            ->shouldReceive('read')
            ->with('/templates/x.rtf')->once()
            ->andReturn('file');

        $this->document->shouldReceive('getBookmarkQueries')
            ->with('file', ['y' => 1])
            ->andThrow(\Exception::class)
            ->once();

        $this->sut->generateFromTemplate('x', ['y' => 1], ['z' => 2]);
    }

    public function testGenerateFromTemplateWithQueryFailedQuery(): void
    {
        $this->expectException('\Exception');

        $query = [
            'a' => m::mock(QueryInterface::class),
            'b' => [
                m::mock(QueryInterface::class),
                m::mock(QueryInterface::class)
            ]
        ];

        $this->contentStore->expects('read')
            ->with('x')
            ->andReturn(null)
            ->shouldReceive('read')
            ->with('/templates/x.rtf')->once()
            ->andReturn('file');

        $this->document->expects('getBookmarkQueries')
            ->with('file', ['y' => 1])
            ->andReturn($query)
            ->shouldReceive('populateBookmarks')
            ->with('file', ['a' => ['a' => 1], 'b' => [['b' => 1], ['b' => 2]], 'z' => 2]);

        $this->queryHandlerManager->shouldReceive('handleQuery')
            ->once()
            ->with($query['a'])
            ->andThrow('\Exception');

        $this->sut->generateFromTemplate('x', ['y' => 1], ['z' => 2]);
    }

    public function testGenerateFromTemplateWithQueryWithLicence(): void
    {
        $query = [
            'a' => m::mock(QueryInterface::class),
            'b' => [
                m::mock(QueryInterface::class),
                m::mock(QueryInterface::class)
            ]
        ];

        $this->contentStore->expects('read')
            ->with('x')
            ->andReturn(null)
            ->shouldReceive('read')
            ->with('/templates/x.rtf')
            ->andReturn(null)
            ->shouldReceive('read')
            ->with('/templates/GB/x.rtf')->once()
            ->andReturn('file');

        $this->document->expects('getBookmarkQueries')
            ->with('file', ['y' => 1, 'licence' => 111])
            ->andReturn($query)
            ->shouldReceive('populateBookmarks')
            ->with('file', ['a' => ['a' => 1], 'b' => [['b' => 1], ['b' => 2]], 'z' => 2])->once();

        $this->queryHandlerManager->shouldReceive('handleQuery')
            ->once()
            ->with($query['a'])
            ->andReturn(['a' => 1])
            ->shouldReceive('handleQuery')
            ->once()
            ->with($query['b'][0])
            ->andReturn(['b' => 1])
            ->shouldReceive('handleQuery')
            ->once()
            ->with($query['b'][1])
            ->andReturn(['b' => 2])
            ->shouldReceive('handleQuery')
            ->with(m::type(LicenceBundle::class))->once()
            ->andReturn(['niFlag' => 'N']);

        $this->sut->generateFromTemplate('x', ['y' => 1, 'licence' => 111], ['z' => 2]);
    }

    public function testGenerateFromTemplateWithQueryWithApplication(): void
    {
        $query = [
            'a' => m::mock(QueryInterface::class),
            'b' => [
                m::mock(QueryInterface::class),
                m::mock(QueryInterface::class)
            ]
        ];

        $this->contentStore->expects('read')
            ->with('x')
            ->andReturn(null)
            ->shouldReceive('read')
            ->with('/templates/x.rtf')
            ->andReturn(null)
            ->shouldReceive('read')
            ->with('/templates/NI/x.rtf')->once()
            ->andReturn('file');

        $this->document->expects('getBookmarkQueries')
            ->with('file', ['y' => 1, 'application' => 111])
            ->andReturn($query)
            ->shouldReceive('populateBookmarks')
            ->with('file', ['a' => ['a' => 1], 'b' => [['b' => 1], ['b' => 2]], 'z' => 2])->once();

        $this->queryHandlerManager->shouldReceive('handleQuery')
            ->once()
            ->with($query['a'])
            ->andReturn(['a' => 1])
            ->shouldReceive('handleQuery')
            ->once()
            ->with($query['b'][0])
            ->andReturn(['b' => 1])
            ->shouldReceive('handleQuery')
            ->once()
            ->with($query['b'][1])
            ->andReturn(['b' => 2])
            ->shouldReceive('handleQuery')
            ->with(m::type(ApplicationBundle::class))->once()
            ->andReturn(['niFlag' => 'Y']);

        $this->sut->generateFromTemplate('x', ['y' => 1, 'application' => 111], ['z' => 2]);
    }

    public function testGenerateFromTemplateWithQueryWithApplicationWithoutTemplate(): void
    {
        $this->expectException('\Exception');

        $this->contentStore
            ->expects('read')->with('x')->andReturn(null)
            ->shouldReceive('read')->with('/templates/x.rtf')->once()->andReturn(null)
            ->shouldReceive('read')->with('/templates/NI/x.rtf')->once()->andReturn(null);

        $this->queryHandlerManager->expects('handleQuery')
            ->with(m::type(ApplicationBundle::class))
            ->andReturn(['niFlag' => 'Y']);

        $this->sut->generateFromTemplate('x', ['y' => 1, 'application' => 111], ['z' => 2]);
    }

    public function testUploadGeneratedContent(): void
    {
        $expectFileName = 'fileName';
        $expectBody = 'expect_Body';

        $this->fileUploader
            ->expects('upload')
            ->andReturnUsing(
                function ($fileName, DsFile $file) use ($expectFileName, $expectBody) {
                    $this->assertSame($expectFileName, $fileName);
                    $this->assertEquals($expectBody, $file->getContent());

                    return 'EXPECT';
                }
            );

        $this->assertEquals('EXPECT', $this->sut->uploadGeneratedContent($expectBody, $expectFileName));
    }

    public function testUploadGeneratedContentError(): void
    {
        $this->expectException(\Exception::class);

        $this->fileUploader
            ->expects('upload')
            ->andThrow(new \Exception('any error'));

        $this->sut->uploadGeneratedContent('fileName', 'body');
    }

    public function testGenerateFromTemplateWithDocumentId(): void
    {
        $document = m::mock();
        $document->shouldReceive('getIdentifier')->with()->once()->andReturn('IDENTIFIER');

        $this->documentRepo->shouldReceive('fetchById')->with(412)->once()->andReturn($document);

        $this->contentStore->expects('read')
            ->with('IDENTIFIER')
            ->andReturn('TEMPLATE');

        $this->document->expects('getBookmarkQueries')
            ->with('TEMPLATE', [])
            ->andReturn([]);
        $this->document->expects('populateBookmarks')
            ->with('TEMPLATE', [])
            ->andReturn([]);

        $this->sut->generateFromTemplate(412, [], []);
    }

    public function testGenerateFromTemplateWithDocumentIdNotFound(): void
    {
        $this->expectException('\Exception');

        $this->documentRepo->shouldReceive('fetchById')->with(412)->once()
            ->andThrow(\Dvsa\Olcs\Api\Domain\Exception\NotFoundException::class);

        $this->sut->generateFromTemplate(412, [], []);
    }

    public function testDisableBookmarksFlagWithY(): void
    {
        $this->contentStore->expects('read')
            ->with('myTemplate')
            ->andReturn(null)
            ->shouldReceive('read')
            ->with('/templates/myTemplate.rtf')->once()
            ->andReturn('file');

        $this->document->shouldNotReceive('getBookmarkQueries');

        $this->queryHandlerManager->shouldNotReceive('handleQuery');

        $this->document->expects('populateBookmarks')
            ->with('file', ['knownValues' => 2]);

        $this->sut->generateFromTemplate(
            'myTemplate',
            ['queryData' => 1],
            ['knownValues' => 2],
            true
        );

        $expectFileName = 'myTemplate';
        $expectBody = 'expect_Body';

        $this->fileUploader
            ->expects('upload')
            ->andReturnUsing(
                function ($fileName, DsFile $file) use ($expectFileName, $expectBody) {
                    $this->assertSame($expectFileName, $fileName);
                    $this->assertEquals($expectBody, $file->getContent());

                    return 'EXPECT';
                }
            );

        $this->assertEquals('EXPECT', $this->sut->uploadGeneratedContent($expectBody, $expectFileName));
    }

    public function testDisableBookmarksFlagWithN(): void
    {
        $query = [
            'a' => m::mock(QueryInterface::class),
            'b' => [
                m::mock(QueryInterface::class),
                m::mock(QueryInterface::class)
            ]
        ];

        $this->contentStore->expects('read')
            ->with('x')
            ->andReturn(null)
            ->shouldReceive('read')
            ->with('/templates/x.rtf')->once()
            ->andReturn('file');

        $this->document->expects('getBookmarkQueries')
            ->with('file', ['y' => 1])
            ->andReturn($query)
            ->shouldReceive('populateBookmarks')
            ->with('file', ['a' => ['a' => 1], 'b' => [['b' => 1], ['b' => 2]], 'z' => 2])->once();

        $this->queryHandlerManager->shouldReceive('handleQuery')
            ->once()
            ->with($query['a'])
            ->andReturn(['a' => 1])
            ->shouldReceive('handleQuery')
            ->once()
            ->with($query['b'][0])
            ->andReturn(['b' => 1])
            ->shouldReceive('handleQuery')
            ->once()
            ->with($query['b'][1])
            ->andReturn(['b' => 2]);

        $this->sut->generateFromTemplate('x', ['y' => 1], ['z' => 2], false);

        $expectFileName = 'myTemplate';
        $expectBody = 'expect_Body';

        $this->fileUploader
            ->expects('upload')
            ->andReturnUsing(
                function ($fileName, DsFile $file) use ($expectFileName, $expectBody) {
                    $this->assertSame($expectFileName, $fileName);
                    $this->assertEquals($expectBody, $file->getContent());

                    return 'EXPECT';
                }
            );

        $this->assertEquals('EXPECT', $this->sut->uploadGeneratedContent($expectBody, $expectFileName));
    }
}
