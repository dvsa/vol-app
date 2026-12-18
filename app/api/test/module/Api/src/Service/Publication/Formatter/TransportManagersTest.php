<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Publication\Formatter;

use Dvsa\Olcs\Api\Service\Publication\Formatter\TransportManagers as Formatter;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\ContactDetails\ContactDetails;

/**
 * TransportManagersTest
 *
 * @author Mat Evans <mat.evans@valtech.co.uk>
 */
final class TransportManagersTest extends MockeryTestCase
{
    #[\Override]
    public function setUp(): void
    {
    }

    public function testEmpty(): void
    {
        $this->assertNull(Formatter::format([]));
    }

    public function testTransportManagers(): void
    {
        $tm1 = m::mock(\Dvsa\Olcs\Api\Entity\Tm\TransportManager::class);
        $homeCd = m::mock(ContactDetails::class);
        $tm1->expects('getHomeCd')->withNoArgs()->andReturn($homeCd);
        $person = m::mock();
        $homeCd->expects('getPerson')->withNoArgs()->andReturn($person);
        $person->shouldReceive('getFullName')->with()->once()->andReturn('Dave Jones');
        $tm2 = m::mock(\Dvsa\Olcs\Api\Entity\Tm\TransportManager::class);
        $homeCdMock = m::mock(ContactDetails::class);
        $tm2->expects('getHomeCd')->withNoArgs()->andReturn($homeCdMock);
        $personMock = m::mock();
        $homeCdMock->expects('getPerson')->withNoArgs()->andReturn($personMock);
        $personMock->shouldReceive('getFullName')->with()->once()->andReturn('Shirley Basey');

        $this->assertSame('Transport Manager(s): Dave Jones, Shirley Basey', Formatter::format([$tm1, $tm2]));
    }
}
