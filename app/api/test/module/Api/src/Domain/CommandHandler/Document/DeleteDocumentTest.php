<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Document;

use Dvsa\Olcs\Api\Domain\Repository\Document;
use Dvsa\Olcs\Api\Domain\Repository\CorrespondenceInbox;
use LmcRbacMvc\Service\AuthorizationService;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\CommandHandler\Document\DeleteDocument;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Transfer\Command\Document\DeleteDocument as Cmd;
use Dvsa\Olcs\Api\Domain\Command\Bus\Ebsr\DeleteSubmission as DeleteSubmissionCmd;
use Dvsa\Olcs\Api\Entity\Organisation\CorrespondenceInbox as CorrespondenceInboxEntity;
use Dvsa\Olcs\Api\Entity\Doc\Document as Entity;
use Dvsa\Olcs\Api\Entity\Ebsr\EbsrSubmission as EbsrSubmissionEntity;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Entity\System\SlaTargetDate as SlaTargetDateEntity;
use Dvsa\Olcs\Api\Domain\Repository\SlaTargetDate;
use Dvsa\Olcs\Api\Entity\User\User;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Entity\Organisation\OrganisationUser;
use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Domain\Exception\ForbiddenException;
use Doctrine\Common\Collections\ArrayCollection;

/**
 * Delete Document Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class DeleteDocumentTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new DeleteDocument();
        $this->mockRepo('Document', Document::class);
        $this->mockRepo('CorrespondenceInbox', CorrespondenceInbox::class);
        $this->mockRepo('SlaTargetDate', SlaTargetDate::class);

        $this->mockedSmServices = [
            'FileUploader' => m::mock(),
            AuthorizationService::class => m::mock(AuthorizationService::class)
        ];

        parent::setUp();
    }

    #[\Override]
    protected function initReferences(): void
    {
        $this->refData = [];

        $this->references = [];

        parent::initReferences();
    }

    /**
     * Tests handleCommand
     */
    public function testHandleCommand(): void
    {
        $documentId = 123;
        $command = Cmd::create(['id' => $documentId, 'unlinkLicence' => false]);

        /** @var Entity $document */
        $document = m::mock(Entity::class)->makePartial();
        $document->setIdentifier('ABC');
        $document->setId($documentId);

        $this->mockedSmServices['FileUploader']->shouldReceive('remove')
            ->once()
            ->with('ABC')
            ->andReturnNull();

        $this->repoMap['Document']->expects('fetchUsingId')
            ->with($command)
            ->andReturn($document)
            ->shouldReceive('delete')
            ->with($document)->once()->andReturnNull();

        $correspondenceInbox1 = m::mock(CorrespondenceInboxEntity::class);
        $correspondenceInbox2 = m::mock(CorrespondenceInboxEntity::class);
        $correspondenceInboxes = [$correspondenceInbox1, $correspondenceInbox2];
        $this->repoMap['CorrespondenceInbox']->shouldReceive('fetchByDocumentId')
            ->with($documentId)
            ->andReturn($correspondenceInboxes)
            ->once()
            ->shouldReceive('delete')
            ->with($correspondenceInbox1)
            ->once()
            ->andReturnNull()
            ->shouldReceive('delete')
            ->with($correspondenceInbox2)
            ->once()
            ->andReturnNull();

        $slaTargetDate1 = m::mock(SlaTargetDateEntity::class);
        $slaTargetDate2 = m::mock(SlaTargetDateEntity::class);
        $slaTargetDates = [$slaTargetDate1, $slaTargetDate2];
        $this->repoMap['SlaTargetDate']->shouldReceive('fetchByDocumentId')
            ->with($documentId)
            ->once()
            ->andReturn($slaTargetDates)
            ->shouldReceive('delete')
            ->once()
            ->with($slaTargetDate1)
            ->andReturnNull()
            ->shouldReceive('delete')
            ->with($slaTargetDate2)
            ->once()
            ->andReturnNull();

        $result = $this->sut->handleCommand($command);

        $expected = [
            'id' => [],
            'messages' => [
                'File removed',
                'Document deleted'
            ]
        ];

        $this->assertEquals($expected, $result->toArray());
    }

    /**
     * Tests handleCommand calls the extra side effect if the document is ebsr pack
     */
    public function testHandleCommandEbsrDoc(): void
    {
        $ebsrSubId = 123345;
        $documentId = 123;
        $command = Cmd::create(['id' => 123, 'unlinkLicence' => false]);

        /** @var EbsrSubmissionEntity $ebsrSubmission */
        $ebsrSubmission = m::mock(EbsrSubmissionEntity::class)->makePartial();
        $ebsrSubmission->setId($ebsrSubId);

        /** @var Entity $document */
        $document = m::mock(Entity::class)->makePartial();
        $document->setIdentifier('ABC');
        $document->shouldReceive('getEbsrSubmission')->withNoArgs()->twice()->andReturn($ebsrSubmission);
        $document->setId($documentId);

        $this->mockedSmServices['FileUploader']->shouldReceive('remove')
            ->once()
            ->with('ABC')
            ->andReturnNull();

        $this->repoMap['Document']->expects('fetchUsingId')
            ->with($command)
            ->andReturn($document)
            ->shouldReceive('delete')
            ->with($document)->once()->andReturnNull();

        $this->repoMap['CorrespondenceInbox']->shouldReceive('fetchByDocumentId')
            ->with($documentId)
            ->andReturn([])
            ->once();

        $this->repoMap['SlaTargetDate']->shouldReceive('fetchByDocumentId')
            ->with($documentId)
            ->andReturn([])
            ->once();

        $this->expectedSideEffect(DeleteSubmissionCmd::class, ['id' => $ebsrSubId], new Result());

        $result = $this->sut->handleCommand($command);

        $expected = [
            'id' => [],
            'messages' => [
                'File removed',
                'Document deleted'
            ]
        ];

        $this->assertEquals($expected, $result->toArray());
    }

    /**
     * Tests handleCommand with unlinkLicence set to true
     */
    public function testHandleCommandWithUnlinkLicence(): void
    {
        $documentId = 123;
        $userId = 456;
        $command = Cmd::create(['id' => $documentId, 'unlinkLicence' => true]);

        $user = m::mock(User::class);
        $user->expects('getId')->withNoArgs()->andReturn($userId);

        $createdByUser = m::mock(User::class);
        $createdByUser->expects('getId')->withNoArgs()->andReturn($userId);

        $identity = m::mock();
        $this->mockedSmServices[AuthorizationService::class]
            ->expects('getIdentity')
            ->withNoArgs()
            ->andReturn($identity);
        $identity->expects('getUser')->withNoArgs()
            ->andReturn($user);

        $document = m::mock(Entity::class)->makePartial();
        $document->setIdentifier('ABC');
        $document->setId($documentId);
        $document->expects('getCreatedBy')->withNoArgs()->andReturn($createdByUser);
        $document->shouldReceive('setLicence')->with(null)->once()->andReturnNull();
        $document->shouldReceive('setApplication')->with(null)->once()->andReturnNull();

        $this->mockedSmServices['FileUploader']->shouldReceive('remove')
            ->once()
            ->with('ABC')
            ->andReturnNull();

        $this->repoMap['Document']->expects('fetchUsingId')
            ->with($command)
            ->andReturn($document)
            ->shouldReceive('save')
            ->with($document)
            ->once()
            ->andReturnNull()
            ->shouldReceive('delete')
            ->with($document)->once()->andReturnNull();

        $this->repoMap['CorrespondenceInbox']->shouldReceive('fetchByDocumentId')
            ->with($documentId)
            ->andReturn([])
            ->once();

        $this->repoMap['SlaTargetDate']->shouldReceive('fetchByDocumentId')
            ->with($documentId)
            ->andReturn([])
            ->once();

        $result = $this->sut->handleCommand($command);

        $expected = [
            'id' => [],
            'messages' => [
                'File removed',
                'Document deleted'
            ]
        ];

        $this->assertEquals($expected, $result->toArray());
    }

    /**
     * Tests handleCommand with unlinkLicence set to true but different user
     */
    public function testHandleCommandWithUnlinkLicenceDifferentUser(): void
    {
        $documentId = 123;
        $currentUserId = 456;
        $createdByUserId = 789; // Different user ID
        $command = Cmd::create(['id' => $documentId, 'unlinkLicence' => true]);

        $user = m::mock(User::class);
        $user->expects('getId')->withNoArgs()->andReturn($currentUserId);

        $createdByUser = m::mock(User::class);
        $createdByUser->expects('getId')->withNoArgs()->andReturn($createdByUserId);

        $identity = m::mock();
        $this->mockedSmServices[AuthorizationService::class]
            ->expects('getIdentity')
            ->withNoArgs()
            ->andReturn($identity);
        $identity->expects('getUser')->withNoArgs()
            ->andReturn($user);

        $document = m::mock(Entity::class)->makePartial();
        $document->setIdentifier('ABC');
        $document->setId($documentId);
        $document->expects('getCreatedBy')->withNoArgs()->andReturn($createdByUser);

        $this->mockedSmServices['FileUploader']->shouldReceive('remove')
            ->once()
            ->with('ABC')
            ->andReturnNull();

        $this->repoMap['Document']->expects('fetchUsingId')
            ->with($command)
            ->andReturn($document)
            ->shouldReceive('delete')
            ->with($document)->once()->andReturnNull();

        $this->repoMap['CorrespondenceInbox']->shouldReceive('fetchByDocumentId')
            ->with($documentId)
            ->andReturn([])
            ->once();

        $this->repoMap['SlaTargetDate']->shouldReceive('fetchByDocumentId')
            ->with($documentId)
            ->andReturn([])
            ->once();

        $result = $this->sut->handleCommand($command);

        $expected = [
            'id' => [],
            'messages' => [
                'File removed',
                'Document deleted'
            ]
        ];

        $this->assertEquals($expected, $result->toArray());
    }
}
