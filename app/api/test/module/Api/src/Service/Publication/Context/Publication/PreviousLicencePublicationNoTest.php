<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Publication\Context\Publication;

use Dvsa\Olcs\Api\Entity\Publication\PublicationLink;
use Dvsa\Olcs\Api\Service\Publication\Context\Publication\PreviousLicencePublicationNo;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Publication\Publication;
use Dvsa\Olcs\Api\Entity\Licence\Licence;

/**
 * Class PreviousApplicationPublicationNoTest
 * @author Ian Lindsay <ian@hemera-business-services.co.uk>
 */
final class PreviousLicencePublicationNoTest extends MockeryTestCase
{
    public function testProvide(): void
    {
        $pubType = 'PUB_TYPE';
        $trafficArea = 'TRAFFIC_AREA';
        $currentPublicationNo = 889;
        $previousPublicationNo = 888;

        $output = [
            'previousPublication' => $previousPublicationNo,
        ];
        $expectedOutput = new \ArrayObject($output);

        $publicationLink = m::mock(PublicationLink::class);
        $publication = m::mock(Publication::class);
        $publicationLink->shouldReceive('getPublication')->withNoArgs()->twice()->andReturn($publication);
        $publication->shouldReceive('getPubType')->withNoArgs()->once()->andReturn($pubType);
        $publicationLink->shouldReceive('getTrafficArea')->withNoArgs()->once()->andReturn($trafficArea);
        $publication->shouldReceive('getPublicationNo')->withNoArgs()->once()->andReturn($currentPublicationNo);
        $licence = m::mock(Licence::class);
        $publicationLink->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->shouldReceive('getId')->with()->once()->andReturn(1510);

        $previousPublicationResult = m::mock(PublicationLink::class);
        $publicationMock = m::mock(Publication::class);
        $previousPublicationResult->expects('getPublication')->withNoArgs()->andReturn($publicationMock);
        $publicationMock->shouldReceive('getPublicationNo')->withNoArgs()
            ->once()
            ->andReturn($previousPublicationNo);

        $mockQueryHandler = m::mock(\Dvsa\Olcs\Api\Domain\QueryHandlerManager::class);
        $mockQueryHandler->shouldReceive('handleQuery')->once()->andReturn($previousPublicationResult);

        $context = new \ArrayObject();
        $sut = new PreviousLicencePublicationNo($mockQueryHandler);
        $sut->provide($publicationLink, $context);

        $this->assertEquals($expectedOutput, $context);
    }
}
