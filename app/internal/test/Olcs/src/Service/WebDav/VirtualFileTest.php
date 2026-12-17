<?php

declare(strict_types=1);

namespace OlcsTest\Service\WebDav;

use Common\Service\Cqrs\Command\CommandService;
use Common\Service\Cqrs\Query\CachingQueryService;
use Common\Service\Cqrs\Response;
use Dvsa\Olcs\Transfer\Util\Annotation\AnnotationBuilder;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery\MockInterface;
use Olcs\Service\WebDav\VirtualFile;
use Sabre\DAV\Exception\Forbidden;
use Sabre\DAV\Exception\NotFound;
use Dvsa\Olcs\Transfer\Command\Document\OverwriteContent;
use Dvsa\Olcs\Transfer\Query\Document\Download;

#[\PHPUnit\Framework\Attributes\CoversClass(VirtualFile::class)]
final class VirtualFileTest extends MockeryTestCase
{
    private AnnotationBuilder&MockInterface $annotationBuilder;
    private CachingQueryService&MockInterface $queryService;
    private CommandService&MockInterface $commandService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->annotationBuilder = Mockery::mock(AnnotationBuilder::class);
        $this->queryService = Mockery::mock(CachingQueryService::class);
        $this->commandService = Mockery::mock(CommandService::class);
    }

    private function createSut(string $name = 'test-document.rtf', int $documentId = 42, int $initialSize = 0, ?int $lastModified = null): VirtualFile
    {
        return new VirtualFile(
            $name,
            $documentId,
            $this->annotationBuilder,
            $this->queryService,
            $this->commandService,
            $initialSize,
            $lastModified,
        );
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function getNameReturnsFilename(): void
    {
        $sut = $this->createSut('my-document.rtf');

        $this->assertSame('my-document.rtf', $sut->getName());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function getContentTypeReturnsCorrectMimeTypeForRtf(): void
    {
        $sut = $this->createSut('document.rtf');

        $this->assertSame('application/rtf', $sut->getContentType());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function getContentTypeReturnsCorrectMimeTypeForDoc(): void
    {
        $sut = $this->createSut('document.doc');

        $this->assertSame('application/msword', $sut->getContentType());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function getContentTypeReturnsCorrectMimeTypeForDocx(): void
    {
        $sut = $this->createSut('document.docx');

        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            $sut->getContentType()
        );
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function getContentTypeReturnsOctetStreamForUnknownExtension(): void
    {
        $sut = $this->createSut('document.xyz');

        $this->assertSame('application/octet-stream', $sut->getContentType());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function putCallsCommandServiceWithContent(): void
    {
        $sut = $this->createSut('document.rtf', 99);

        $content = 'This is the document content';

        $this->annotationBuilder
            ->shouldReceive('createCommand')
            ->once()
            ->with(Mockery::on(function (OverwriteContent $command) use ($content) {
                $data = $command->getArrayCopy();
                return $data['id'] === 99 && $data['content'] === $content;
            }))
            ->andReturnUsing(function (OverwriteContent $command) {
                $container = Mockery::mock(\Dvsa\Olcs\Transfer\Command\CommandContainerInterface::class);
                return $container;
            });

        $response = Mockery::mock(Response::class);
        $response->expects('isOk')->withNoArgs()->andReturn(true);

        $this->commandService
            ->shouldReceive('send')
            ->once()
            ->andReturn($response);

        $result = $sut->put($content);

        $this->assertNotNull($result);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function putHandlesResourceInput(): void
    {
        $sut = $this->createSut('document.rtf', 99);

        $content = 'Stream content here';
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $this->annotationBuilder
            ->shouldReceive('createCommand')
            ->once()
            ->with(Mockery::on(function (OverwriteContent $command) use ($content) {
                $data = $command->getArrayCopy();
                return $data['id'] === 99 && $data['content'] === $content;
            }))
            ->andReturnUsing(fn(OverwriteContent $command) => Mockery::mock(\Dvsa\Olcs\Transfer\Command\CommandContainerInterface::class));

        $response = Mockery::mock(Response::class);
        $response->expects('isOk')->withNoArgs()->andReturn(true);

        $this->commandService
            ->shouldReceive('send')
            ->once()
            ->andReturn($response);

        $result = $sut->put($stream);

        $this->assertNotNull($result);

        if (is_resource($stream)) {
            fclose($stream);
        }
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function putThrowsForbiddenWhenCommandFails(): void
    {
        $sut = $this->createSut('document.rtf', 99);

        $this->annotationBuilder
            ->shouldReceive('createCommand')
            ->once()
            ->andReturnUsing(fn(OverwriteContent $command) => Mockery::mock(\Dvsa\Olcs\Transfer\Command\CommandContainerInterface::class));

        $response = Mockery::mock(Response::class);
        $response->expects('isOk')->withNoArgs()->andReturn(false);
        $response->expects('getStatusCode')->withNoArgs()->andReturn(500);

        $this->commandService
            ->shouldReceive('send')
            ->once()
            ->andReturn($response);

        $this->expectException(Forbidden::class);
        $this->expectExceptionMessage('Failed to update document');

        $sut->put('content');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function deleteThrowsForbidden(): void
    {
        $sut = $this->createSut();

        $this->expectException(Forbidden::class);
        $this->expectExceptionMessage('Deleting documents via WebDAV is not permitted');

        $sut->delete();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function setNameThrowsForbidden(): void
    {
        $sut = $this->createSut();

        $this->expectException(Forbidden::class);
        $this->expectExceptionMessage('Renaming documents via WebDAV is not permitted');

        $sut->setName('new-name.rtf');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function getSizeReturnsNullWhenNoSizeProvided(): void
    {
        $sut = $this->createSut();

        // Unknown size must be null, not 0, so sabre/dav omits Content-Length rather than
        // advertising an empty body on GET.
        $this->assertNull($sut->getSize());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function getSizeReturnsInitialSizeFromConstructor(): void
    {
        $sut = $this->createSut(initialSize: 12345);

        $this->assertSame(12345, $sut->getSize());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function getSizeReturnsCachedSizeAfterPut(): void
    {
        $sut = $this->createSut('document.rtf', 99);

        $content = 'Some content';

        $this->annotationBuilder
            ->shouldReceive('createCommand')
            ->once()
            ->andReturnUsing(fn(OverwriteContent $command) => Mockery::mock(\Dvsa\Olcs\Transfer\Command\CommandContainerInterface::class));

        $response = Mockery::mock(Response::class);
        $response->expects('isOk')->withNoArgs()->andReturn(true);

        $this->commandService
            ->shouldReceive('send')
            ->once()
            ->andReturn($response);

        $sut->put($content);

        $this->assertSame(strlen($content), $sut->getSize());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function getETagReturnsStableValue(): void
    {
        $sut = $this->createSut();

        $this->assertStringContainsString('doc-42', (string) $sut->getETag());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function getThrowsNotFoundWhenQueryServiceThrows(): void
    {
        $sut = $this->createSut('document.rtf', 42);

        $this->annotationBuilder
            ->shouldReceive('createQuery')
            ->once()
            ->andReturnUsing(fn(Download $query) => Mockery::mock(\Dvsa\Olcs\Transfer\Query\QueryContainerInterface::class));

        $this->queryService
            ->shouldReceive('send')
            ->once()
            ->andThrow(new \RuntimeException('Connection failed'));

        $this->expectException(NotFound::class);
        $this->expectExceptionMessage('Document download failed');

        $sut->get();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function getThrowsNotFoundWhenResponseNotOk(): void
    {
        $sut = $this->createSut('document.rtf', 42);

        $this->annotationBuilder
            ->shouldReceive('createQuery')
            ->once()
            ->andReturnUsing(fn(Download $query) => Mockery::mock(\Dvsa\Olcs\Transfer\Query\QueryContainerInterface::class));

        $response = Mockery::mock(Response::class);
        $response->expects('isOk')->withNoArgs()->andReturn(false);
        $response->expects('getStatusCode')->withNoArgs()->andReturn(404);

        $this->queryService
            ->shouldReceive('send')
            ->once()
            ->andReturn($response);

        $this->expectException(NotFound::class);
        $this->expectExceptionMessage('Document not found (status: 404)');

        $sut->get();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function getLastModifiedReturnsSessionTimestampWhenProvided(): void
    {
        $sessionTime = 1700000000;
        $sut = $this->createSut(lastModified: $sessionTime);

        // Stable across calls so PROPFIND doesn't report a fresh mtime every request.
        $this->assertSame($sessionTime, $sut->getLastModified());
        $this->assertSame($sessionTime, $sut->getLastModified());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function getLastModifiedReturnsNullWhenNoTimestampAvailable(): void
    {
        $sut = $this->createSut();

        $this->assertNull($sut->getLastModified());
    }
}
