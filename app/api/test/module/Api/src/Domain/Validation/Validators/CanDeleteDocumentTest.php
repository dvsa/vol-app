<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Validation\Validators;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Domain\Exception\NotFoundException;
use Dvsa\Olcs\Api\Domain\Validation\Validators\CanDeleteDocument;
use Dvsa\Olcs\Api\Entity\User\Permission;
use Dvsa\Olcs\Api\Entity;
use Dvsa\Olcs\Api\Domain\Repository;
use Exception;
use Mockery as m;
use Dvsa\Olcs\Api\Rbac\Identity;
use Dvsa\Olcs\Api\Entity\User\User;
use Dvsa\Olcs\Api\Entity\System\RefData;

final class CanDeleteDocumentTest extends AbstractValidatorsTestCase
{
    /**
     * @var CanDeleteDocument
     */
    protected $sut;

    private const int IS_SYSTEM_USER = 0;
    private const int IS_INTERNAL_USER = 1;
    private const int IS_EXTERNAL_USER = 2;
    private const string DOCUMENT_ID = "123";

    public function setUp(): void
    {
        $this->sut = new CanDeleteDocument();

        parent::setUp();
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function testSystemUserCanDeleteDocument(): void
    {
        $this->setupMockIdentity(static::IS_SYSTEM_USER, $this->getMockOrganisation());
        $this->mockRepo(Repository\Document::class)
            ->expects('fetchById')
            ->with(static::DOCUMENT_ID)
            ->andReturn($this->getMockDocument(true));

        $this->assertTrue($this->sut->isValid(static::DOCUMENT_ID));
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function testInternalUserCanDeleteDocument(): void
    {
        $this->setupMockIdentity(static::IS_INTERNAL_USER, $this->getMockOrganisation());
        $this->mockRepo(Repository\Document::class)
            ->expects('fetchById')
            ->with(static::DOCUMENT_ID)
            ->andReturn($this->getMockDocument(true));

        $this->assertTrue($this->sut->isValid(static::DOCUMENT_ID));
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function testExternalUserCanDeleteDocumentWhenThereIsNoApplicationAttached(): void
    {
        $this->setupMockIdentity(static::IS_EXTERNAL_USER, $this->getMockOrganisation());
        $this->mockRepo(Repository\Document::class)
            ->shouldReceive('fetchById')
            ->with(static::DOCUMENT_ID)->twice()
            ->andReturn($document = $this->getMockDocument(true));

        $this->setIsValid('isOwner', [$document], true);

        $this->assertTrue($this->sut->isValid(static::DOCUMENT_ID));
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function testIsExternalUserCanDeleteDocWhenAppAttachedButNotSubmitted(): void
    {
        $this->setupMockIdentity(static::IS_EXTERNAL_USER, $this->getMockOrganisation());
        $this->mockRepo(Repository\Document::class)
            ->expects('fetchById')
            ->with(static::DOCUMENT_ID)
            ->andReturn($document = $this->getMockDocument(true, relatedApplication: $this->getMockApplication()));

        $this->assertTrue($this->sut->isValid(static::DOCUMENT_ID));
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function testIsExternalUserCannotDeleteDocWithAppAttachedAndIsSubmitted(): void
    {
        $this->setupMockIdentity(static::IS_EXTERNAL_USER, $this->getMockOrganisation());
        $this->mockRepo(Repository\Document::class)
            ->expects('fetchById')
            ->with(static::DOCUMENT_ID)
            ->andReturn($this->getMockDocument(true, relatedApplication: $this->getMockApplication(true)));

        $this->assertFalse($this->sut->isValid(static::DOCUMENT_ID));
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function testIsExternalUserCannotDeleteDocWithAppAttachedAndSubmittedAndNotPostUpload(): void
    {
        $this->setupMockIdentity(static::IS_EXTERNAL_USER, $this->getMockOrganisation());
        $this->mockRepo(Repository\Document::class)
            ->expects('fetchById')
            ->with(static::DOCUMENT_ID)
            ->andReturn(
                $this->getMockDocument(
                    true,
                    relatedApplication: $this->getMockApplication(true),
                    isPostSubmissionUpload: false
                )
            );

        $this->assertFalse($this->sut->isValid(static::DOCUMENT_ID));
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function testIsExternalUserCanDeleteDocWithAppAttachedAndSubmittedAndPostUpload(): void
    {
        $this->setupMockIdentity(static::IS_EXTERNAL_USER, $this->getMockOrganisation());
        $this->mockRepo(Repository\Document::class)
            ->expects('fetchById')
            ->with(static::DOCUMENT_ID)
            ->andReturn(
                $this->getMockDocument(
                    true,
                    relatedApplication: $this->getMockApplication(true),
                    isPostSubmissionUpload: true
                )
            );

        $this->assertTrue($this->sut->isValid(static::DOCUMENT_ID));
    }

    /**
     * @throws Exception
     * @return m\MockInterface The mocked document object.
     */
    private function getMockDocument(
        bool $isExternal,
        int $createdById = 123456,
        ?m\MockInterface $relatedApplication = null,
        ?m\MockInterface $relatedOrganisation = null,
        bool $isPostSubmissionUpload = false
    ): m\MockInterface {
        if ($relatedOrganisation === null) {
            $relatedOrganisation = m::mock(Entity\Organisation\Organisation::class);
        }

        $mockDoc = m::mock(Entity\Doc\Document::class);
        $mockDoc->allows('getApplication')->andReturn($relatedApplication);
        $mockDoc->allows('getIsPostSubmissionUpload')->andReturn($isPostSubmissionUpload);

        return $mockDoc;
    }

    private function getMockOrganisation(): m\MockInterface
    {
        $mockOrganisation = m::mock(Entity\Organisation\Organisation::class);

        return $mockOrganisation;
    }

    private function getMockApplication(bool $isSubmitted = false): m\MockInterface
    {
        $mockApplication = m::mock(Entity\Application\Application::class);
        $status = m::mock(RefData::class);
        $mockApplication->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->allows('getId')->andReturn($isSubmitted ? Entity\Application\Application::APPLICATION_STATUS_VALID : Entity\Application\Application::APPLICATION_STATUS_NOT_SUBMITTED);

        return $mockApplication;
    }


    /**
     * @throws NotFoundException
     * @throws Exception
     */
    private function setupMockIdentity(int $userType, ?m\MockInterface $organisation = null, int $userId = 123456): void
    {
        $mockIdentity = m::mock(Identity::class);
        $user = m::mock(User::class);
        $mockIdentity->allows('getUser')->andReturn($user);
        if ($organisation === null) {
            $user->allows('getOrganisationUsers')->andReturn(new ArrayCollection([]));
            $user->allows('getRelatedOrganisation')->andReturn(null);
        } else {
            $user->allows('getOrganisationUsers')->andReturn(new ArrayCollection([$organisation]));
            $user->allows('getRelatedOrganisation')->andReturn($organisation);
        }

        $user->allows('isSystemUser')->andReturn($userType === static::IS_SYSTEM_USER);
        $user->allows('getId')->andReturn($userId);

        switch ($userType) {
            case static::IS_SYSTEM_USER:
                $user->allows('hasRoles')->andReturn(false)->byDefault();
                $this->auth->expects('isGranted')->with(Permission::INTERNAL_USER, null)->andReturn(false);
                $this->auth->expects('isGranted')->with(Permission::SELFSERVE_USER, null)->andReturn(false);
                break;
            case static::IS_INTERNAL_USER:
                $user->allows('hasRoles')->andReturn(false)->byDefault();
                $this->auth->expects('isGranted')->with(Permission::INTERNAL_USER, null)->andReturn(true);
                $this->auth->expects('isGranted')->with(Permission::SELFSERVE_USER, null)->andReturn(false);
                break;
            case static::IS_EXTERNAL_USER:
                $user->allows('hasRoles')->andReturn(false)->byDefault();
                $this->auth->allows('isGranted')->with(Permission::INTERNAL_USER, null)->andReturn(false);
                $this->auth->expects('isGranted')->with(Permission::SELFSERVE_USER, null)->andReturn(true);
                break;
            default:
                /** @noinspection PhpUnhandledExceptionInspection */
                throw new Exception("Unexpected user type provided");
        }

        $this->auth->allows('getIdentity')->andReturn($mockIdentity);
    }
}
