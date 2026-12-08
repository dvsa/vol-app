<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Validation\Validators;

use Dvsa\Olcs\Api\Domain\Exception\BadRequestException;
use Dvsa\Olcs\Api\Domain\Exception\ForbiddenException;
use Dvsa\Olcs\Api\Domain\Exception\NotFoundException;
use Dvsa\Olcs\Api\Domain\Validation\Validators\IsLicenceSurrenderable;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Surrender;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\System\RefData;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
final class IsLicenceSurrenderableTest extends AbstractValidatorsTestCase
{
    /**
     * @var IsLicenceSurrenderable
     */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = new IsLicenceSurrenderable();

        parent::setUp();
    }

    public function testValidLicenceNoExistingSurrenderNoOpenApplications(): void
    {
        $licenceId = 1;
        $licenceStatus = Licence::LICENCE_STATUS_VALID;
        $openApplications = [];
        $expected = true;

        $licence = m::mock(Licence::class);
        $status = m::mock(RefData::class);
        $licence->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn($licenceStatus);
        $licence->expects('hasQueuedRevocation')->withNoArgs()->andReturnFalse();
        $licenceRepo = $this->mockRepo('Licence');
        $licenceRepo->expects('fetchById')->with($licenceId)->andReturn($licence);

        $surrenderRepo = $this->mockRepo('Surrender');
        $surrenderRepo->shouldAllowMockingMethod('fetchOneByLicenceId')->expects('fetchOneByLicenceId')->with($licenceId)->andThrow(NotFoundException::class);

        $applicationRepo = $this->mockRepo('Application');
        $applicationRepo->shouldAllowMockingMethod('fetchOpenApplicationsForLicence')->expects('fetchOpenApplicationsForLicence')->with($licenceId)->andReturn($openApplications);

        $this->assertSame($expected, $this->sut->isValid($licenceId));
    }

    public function testValidLicenceNoExistingSurrenderWithOpenApplications(): void
    {
        $licenceId = 1;
        $licenceStatus = Licence::LICENCE_STATUS_VALID;
        $existingSurrender = [];
        $openApplications = ['open application'];

        $licence = m::mock(Licence::class);
        $status = m::mock(RefData::class);
        $licence->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn($licenceStatus);
        $licence->expects('hasQueuedRevocation')->withNoArgs()->andReturnFalse();
        $licenceRepo = $this->mockRepo('Licence');
        $licenceRepo->expects('fetchById')->with($licenceId)->andReturn($licence);

        $surrenderRepo = $this->mockRepo('Surrender');

        $applicationRepo = $this->mockRepo('Application');
        $applicationRepo->shouldAllowMockingMethod('fetchOpenApplicationsForLicence')->expects('fetchOpenApplicationsForLicence')->with($licenceId)->andReturn($openApplications);

        $this->expectException(ForbiddenException::class);

        $this->sut->isValid($licenceId);
    }

    public function testValidLicenceWithExistingSurrenderNotWithdrawn(): void
    {
        $licenceId = 1;
        $licenceStatus = Licence::LICENCE_STATUS_VALID;

        $licence = m::mock(Licence::class);
        $status = m::mock(RefData::class);
        $licence->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn($licenceStatus);
        $licence->expects('hasQueuedRevocation')->withNoArgs()->andReturnFalse();
        $licenceRepo = $this->mockRepo('Licence');
        $licenceRepo->expects('fetchById')->with($licenceId)->andReturn($licence);

        $applicationRepo = $this->mockRepo('Application');
        $applicationRepo->shouldAllowMockingMethod('fetchOpenApplicationsForLicence')->expects('fetchOpenApplicationsForLicence')->with($licenceId)->andReturn([]);

        $existingSurrender = m::mock(Surrender::class);
        $statusMock = m::mock(RefData::class);
        $existingSurrender->expects('getStatus')->withNoArgs()->andReturn($statusMock);
        $statusMock->expects('getId')->withNoArgs()
            ->andReturn('surr_sts_signed');

        $surrenderRepo = $this->mockRepo('Surrender');
        $surrenderRepo->shouldAllowMockingMethod('fetchOneByLicenceId')->expects('fetchOneByLicenceId')->with($licenceId)->andReturn($existingSurrender);

        $this->expectException(ForbiddenException::class);

        $this->sut->isValid($licenceId);
    }

    public function testValidLicenceWithExistingSurrenderWithdrawn(): void
    {
        $licenceId = 1;
        $licenceStatus = Licence::LICENCE_STATUS_VALID;

        $licence = m::mock(Licence::class);
        $status = m::mock(RefData::class);
        $licence->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn($licenceStatus);
        $licence->expects('hasQueuedRevocation')->withNoArgs()->andReturnFalse();
        $licenceRepo = $this->mockRepo('Licence');
        $licenceRepo->expects('fetchById')->with($licenceId)->andReturn($licence);

        $applicationRepo = $this->mockRepo('Application');
        $applicationRepo->shouldAllowMockingMethod('fetchOpenApplicationsForLicence')->expects('fetchOpenApplicationsForLicence')->with($licenceId)->andReturn([]);

        $existingSurrender = m::mock(Surrender::class);
        $statusMock = m::mock(RefData::class);
        $existingSurrender->expects('getStatus')->withNoArgs()->andReturn($statusMock);
        $statusMock->expects('getId')->withNoArgs()
            ->andReturn('surr_sts_withdrawn');

        $surrenderRepo = $this->mockRepo('Surrender');
        $surrenderRepo->shouldAllowMockingMethod('fetchOneByLicenceId')->expects('fetchOneByLicenceId')->with($licenceId)->andReturn($existingSurrender);

        $this->sut->isValid($licenceId);
    }

    public function testNotValidLicenceWithQueuedRevocation(): void
    {
        $licenceId = 1;

        $licence = m::mock(Licence::class);
        $status = m::mock(RefData::class);
        $licence->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn(Licence::LICENCE_STATUS_VALID);
        $licence->shouldReceive('hasQueuedRevocation')->withNoArgs()->once()->andReturnTrue();

        $licenceRepo = $this->mockRepo('Licence');
        $licenceRepo->expects('fetchById')->with($licenceId)->andReturn($licence);

        $this->expectException(ForbiddenException::class);

        $this->sut->isValid($licenceId);
    }

    public function testNotValidLicence(): void
    {
        $licenceId = 1;
        $licenceStatus = Licence::LICENCE_STATUS_REVOKED;

        $licence = m::mock(Licence::class);
        $status = m::mock(RefData::class);
        $licence->shouldReceive('getStatus')->withNoArgs()->twice()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn($licenceStatus);
        $status->shouldReceive('getDescription')->withNoArgs()->once()->andReturnNull();
        $licenceRepo = $this->mockRepo('Licence');
        $licenceRepo->expects('fetchById')->with($licenceId)->andReturn($licence);

        $this->expectException(ForbiddenException::class);

        $this->sut->isValid($licenceId);
    }

    public function testNotExistingLicence(): void
    {
        $licenceId = 1;
        $licenceRepo = $this->mockRepo('Licence');
        $licenceRepo->expects('fetchById')->with($licenceId)->andThrow(BadRequestException::class);

        $this->expectException(BadRequestException::class);

        $this->sut->isValid($licenceId);
    }
}
