<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Publication\Context\Publication;

use Dvsa\Olcs\Api\Entity\Application\Application as ApplicationEntity;
use Dvsa\Olcs\Api\Entity\Publication\PublicationLink;
use Dvsa\Olcs\Api\Service\Publication\Context\Publication\PreviousApplicationPublicationNo;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Publication\Publication;
use Dvsa\Olcs\Api\Entity\Licence\Licence;

/**
 * Class PreviousApplicationPublicationNoTest
 * @author Ian Lindsay <ian@hemera-business-services.co.uk>
 */
final class PreviousApplicationPublicationNoTest extends MockeryTestCase
{
    #[\PHPUnit\Framework\Attributes\Group('publicationFilter')]
    #[\PHPUnit\Framework\Attributes\DataProvider('CheckByApplicationAppStatusProvider')]
    public function testProvideByApplication(mixed $appStatus): void
    {
        $pubType = 'A&D';
        $trafficArea = 'trafficArea';
        $currentPublicationNo = 889;
        $previousPublicationNo = 888;
        $appId = 66;

        $output = [
            'previousPublication' => $previousPublicationNo,
        ];

        $expectedOutput = new \ArrayObject($output);

        $publication = m::mock(PublicationLink::class);
        $publicationMock = m::mock(Publication::class);
        $publication->shouldReceive('getPublication')->withNoArgs()->twice()->andReturn($publicationMock);
        $publicationMock->shouldReceive('getPubType')->withNoArgs()->once()->andReturn($pubType);
        $publicationMock->shouldReceive('getPublicationNo')->withNoArgs()->once()->andReturn($currentPublicationNo);
        $publication->shouldReceive('getTrafficArea')->withNoArgs()->once()->andReturn($trafficArea);
        $application = m::mock(ApplicationEntity::class);
        $publication->shouldReceive('getApplication')->withNoArgs()->twice()->andReturn($application);
        $status = m::mock();
        $application->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn($appStatus);
        $application->shouldReceive('getId')->withNoArgs()->once()->andReturn($appId);

        $previousPublicationResult = m::mock(PublicationLink::class);
        $publicationMock2 = m::mock(Publication::class);
        $previousPublicationResult->expects('getPublication')->withNoArgs()->andReturn($publicationMock2);
        $publicationMock2->shouldReceive('getPublicationNo')->withNoArgs()
            ->once()
            ->andReturn($previousPublicationNo);

        $mockQueryHandler = m::mock(\Dvsa\Olcs\Api\Domain\QueryHandlerManager::class);
        $mockQueryHandler->shouldReceive('handleQuery')->once()->andReturn($previousPublicationResult);

        $sut = new PreviousApplicationPublicationNo($mockQueryHandler);

        $this->assertEquals($expectedOutput, $sut->provide($publication, new \ArrayObject()));
    }

    #[\PHPUnit\Framework\Attributes\Group('publicationFilter')]
    #[\PHPUnit\Framework\Attributes\DataProvider('CheckByLicenceAppStatusProvider')]
    public function testProvideByLicence(mixed $appStatus): void
    {
        $pubType = 'A&D';
        $trafficArea = 'trafficArea';
        $currentPublicationNo = 889;
        $previousPublicationNo = 888;
        $licId = 55;

        $output = [
            'previousPublication' => $previousPublicationNo,
        ];

        $expectedOutput = new \ArrayObject($output);

        $publication = m::mock(PublicationLink::class);
        $publicationMock = m::mock(Publication::class);
        $publication->shouldReceive('getPublication')->withNoArgs()->twice()->andReturn($publicationMock);
        $publicationMock->shouldReceive('getPubType')->withNoArgs()->once()->andReturn($pubType);
        $publicationMock->shouldReceive('getPublicationNo')->withNoArgs()->once()->andReturn($currentPublicationNo);
        $publication->shouldReceive('getTrafficArea')->withNoArgs()->once()->andReturn($trafficArea);
        $application = m::mock(ApplicationEntity::class);
        $publication->expects('getApplication')->withNoArgs()->andReturn($application);
        $status = m::mock();
        $application->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->expects('getId')->withNoArgs()->andReturn($appStatus);
        $licence = m::mock(Licence::class);
        $publication->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->shouldReceive('getId')->withNoArgs()->once()->andReturn($licId);

        $previousPublicationResult = m::mock(PublicationLink::class);
        $publicationMock2 = m::mock(Publication::class);
        $previousPublicationResult->expects('getPublication')->withNoArgs()->andReturn($publicationMock2);
        $publicationMock2->shouldReceive('getPublicationNo')->withNoArgs()
            ->once()
            ->andReturn($previousPublicationNo);

        $mockQueryHandler = m::mock(\Dvsa\Olcs\Api\Domain\QueryHandlerManager::class);
        $mockQueryHandler->shouldReceive('handleQuery')->once()->andReturn($previousPublicationResult);

        $sut = new PreviousApplicationPublicationNo($mockQueryHandler);

        $this->assertEquals($expectedOutput, $sut->provide($publication, new \ArrayObject()));
    }

    /**
     * data provider for application status where we get previous publications by application id
     * @return \Iterator<(int | string), mixed>
     */
    public static function checkByLicenceAppStatusProvider(): \Iterator
    {
        yield [ApplicationEntity::APPLICATION_STATUS_GRANTED];
        yield [ApplicationEntity::APPLICATION_STATUS_REFUSED];
        yield [ApplicationEntity::APPLICATION_STATUS_NOT_TAKEN_UP];
        yield [ApplicationEntity::APPLICATION_STATUS_CURTAILED];
    }

    /**
     * data provider for application status where we get previous publications by application id
     * @return \Iterator<(int | string), mixed>
     */
    public static function checkByApplicationAppStatusProvider(): \Iterator
    {
        yield [ApplicationEntity::APPLICATION_STATUS_WITHDRAWN];
        yield [ApplicationEntity::APPLICATION_STATUS_UNDER_CONSIDERATION];
    }
}
