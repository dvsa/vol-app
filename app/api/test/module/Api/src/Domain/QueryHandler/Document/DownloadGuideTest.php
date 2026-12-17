<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Document;

use Dvsa\Olcs\Api\Domain\Exception\NotFoundException;
use Dvsa\Olcs\Api\Domain\QueryHandler\Document\DownloadGuide;
use Dvsa\Olcs\Api\Entity\Doc\DocTemplate;
use Dvsa\Olcs\Transfer\Query as TransferQry;
use Dvsa\Olcs\Api\Service\File\ContentStoreFileUploader;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository\DocTemplate as DocTemplateRepo;
use Laminas\Http\Response\Stream;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Doc\Document;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Domain\QueryHandler\Document\DownloadGuide::class)]
final class DownloadGuideTest extends QueryHandlerTestCase
{
    /** @var  m\MockInterface */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = m::mock(DownloadGuide::class . '[download, setIsInline]')
            ->shouldAllowMockingProtectedMethods();
        $this->mockRepo('DocTemplate', DocTemplateRepo::class);
        $this->mockedSmServices['config'] = [];
        $this->mockedSmServices['FileUploader'] = m::mock(ContentStoreFileUploader::class);

        parent::setUp();
    }

    public function testHandleQueryTryingToGetIntoParent(): void
    {
        $this->expectException(NotFoundException::class);

        $this->sut->shouldReceive('setIsInline')->once()->with(true)->andReturnNull();

        $query = TransferQry\Document\DownloadGuide::create(
            [
                'identifier' => '../file1.pdf',
                'isInline' => true,
            ]
        );

        $this->sut->handleQuery($query);
    }

    public function testHandleQuery(): void
    {
        $fileName = 'unit_file1.pdf';
        $file = m::mock(Stream::class);

        $this->sut
            ->shouldReceive('setIsInline')->once()->with(false)->andReturnNull()
            ->shouldReceive('download')
            ->once()
            ->with($fileName, '/guides/' . $fileName)
            ->andReturn($file);

        $query = TransferQry\Document\DownloadGuide::create(
            [
                'identifier' => $fileName,
                'isInline' => false,
            ]
        );
        $actual = $this->sut->handleQuery($query);

        $this->assertSame($file, $actual);
    }

    public function testHandleQueryIsSlug(): void
    {
        $templateSlug = 'some-template-slug';
        $fileName = 'someFile.txt';
        $file = m::mock(Stream::class);

        $docTemplate = m::mock(DocTemplate::class);

        $this->repoMap['DocTemplate']->expects('fetchByTemplateSlug')
            ->with($templateSlug)
            ->andReturn($docTemplate);

        $document = m::mock(Document::class);
        $docTemplate->expects('getDocument')->withNoArgs()->andReturn($document);
        $document->shouldReceive('getIdentifier')->withNoArgs()
            ->once()
            ->andReturn($fileName);

        $this->sut
            ->shouldReceive('setIsInline')->once()->with(false)->andReturnNull()
            ->shouldReceive('download')
            ->once()
            ->with($fileName, '/guides/' . $fileName)
            ->andReturn($file);

        $query = TransferQry\Document\DownloadGuide::create(
            [
                'identifier' => $templateSlug,
                'isInline' => false,
                'isSlug' => true
            ]
        );
        $actual = $this->sut->handleQuery($query);

        $this->assertSame($file, $actual);
    }
}
