<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Publication\Context\TransportManager;

use Dvsa\Olcs\Api\Entity\Person\Person as PersonEntity;
use Dvsa\Olcs\Api\Entity\Publication\PublicationLink;
use Dvsa\Olcs\Api\Entity\Tm\TransportManager as TmEntity;
use Dvsa\Olcs\Api\Service\Publication\Context\TransportManager\Person as Sut;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\ContactDetails\ContactDetails;

/**
 * Class PersonTest
 * @author Ian Lindsay <ian@hemera-business-services.co.uk>
 */
final class PersonTest extends MockeryTestCase
{
    #[\PHPUnit\Framework\Attributes\Group('publicationFilter
Test the transport manager name filter')]
    public function testProvideWithTitle(): void
    {
        $id = 66;

        $mockPerson = m::mock(PersonEntity::class);
        $mockPerson->shouldReceive('getId')->withNoArgs()->once()->andReturn($id);

        $output = [
            'tmPeople' => [
                $id => $mockPerson
            ]
        ];

        $expectedOutput = new \ArrayObject($output);

        $mockTm = m::mock(TmEntity::class);
        $homeCd = m::mock(ContactDetails::class);
        $mockTm->expects('getHomeCd')->withNoArgs()->andReturn($homeCd);
        $homeCd->shouldReceive('getPerson')->withNoArgs()->once()->andReturn($mockPerson);

        $publication = m::mock(PublicationLink::class);
        $publication->shouldReceive('getTransportManager')->withNoArgs()->once()->andReturn($mockTm);

        $sut = new Sut(m::mock(\Dvsa\Olcs\Api\Domain\QueryHandlerManager::class));
        $this->assertEquals($expectedOutput, $sut->provide($publication, new \ArrayObject()));
    }
}
