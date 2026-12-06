<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\RetrievalLink;

use Dvsa\Olcs\Api\Domain\QueryHandler\RetrievalLink\Download;
use Dvsa\Olcs\Api\Domain\Repository\RetrievalLink as RetrievalLinkRepo;
use Dvsa\Olcs\Api\Domain\Repository\RetrievalLinkDocument as RetrievalLinkDocumentRepo;
use Dvsa\Olcs\Api\Domain\Repository\RetrievalLinkEvent as RetrievalLinkEventRepo;
use Dvsa\Olcs\Api\Entity\Doc\Document as DocumentEntity;
use Dvsa\Olcs\Api\Entity\Retrieval\RetrievalLink as RetrievalLinkEntity;
use Dvsa\Olcs\Api\Entity\Retrieval\RetrievalLinkDocument as MemberEntity;
use Dvsa\Olcs\Api\Service\File\ContentStoreFileUploader;
use Dvsa\Olcs\Api\Service\Retrieval\SessionGrantService;
use Dvsa\Olcs\Transfer\Query\RetrievalLink\Download as DownloadQry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;

final class DownloadTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new Download();
        $this->mockRepo('RetrievalLinkDocument', RetrievalLinkDocumentRepo::class);
        $this->mockRepo('RetrievalLink', RetrievalLinkRepo::class);
        $this->mockRepo('RetrievalLinkEvent', RetrievalLinkEventRepo::class);

        $this->mockedSmServices = [
            'FileUploader' => m::mock(ContentStoreFileUploader::class),
            // Real (final class can't be mocked); a gate=none download never uses it.
            SessionGrantService::class => new SessionGrantService('a-sufficiently-long-test-secret-value'),
            'config' => [],
        ];

        parent::setUp();
    }

    public function testReturnsPresignedUrlWhenStoreSupportsIt(): void
    {
        $document = m::mock(DocumentEntity::class);
        $document->expects('getIdentifier')->withNoArgs()->andReturn('documents/x.rtf');

        $link = m::mock(RetrievalLinkEntity::class);
        $link->expects('getToken')->withNoArgs()->andReturn('tok');
        $link->expects('getRevokedAt')->with(true)->andReturn(null);
        $link->expects('getExpiresAt')->with(true)->andReturn(new \DateTime('+1 day'));
        $link->expects('getGateMode')->withNoArgs()->andReturn('none');
        $link->expects('getSourceContext')->withNoArgs()->andReturn('publication:1');

        $member = m::mock(MemberEntity::class);
        $member->expects('getRetrievalLink')->withNoArgs()->andReturn($link);
        $member->expects('getMemberRef')->withNoArgs()->andReturn('mref');
        $member->shouldReceive('getDisplayFilename')->withNoArgs()->twice()->andReturn('pub.rtf');
        $member->expects('getDocument')->withNoArgs()->andReturn($document);

        $this->repoMap['RetrievalLinkDocument']->shouldReceive('fetchByMemberRef')->with('mref')->once()->andReturn($member);
        $this->repoMap['RetrievalLinkEvent']->shouldReceive('save')->once()->andReturnNull();
        $this->mockedSmServices['FileUploader']->shouldReceive('presignedGetUrl')
            ->with('documents/x.rtf', 300)->once()->andReturn('https://s3.example/presigned');

        $result = $this->sut->handleQuery(DownloadQry::create(['token' => 'tok', 'memberRef' => 'mref']));

        self::assertSame('https://s3.example/presigned', $result['presignedUrl']);
        self::assertSame('pub.rtf', $result['filename']);
    }
}
