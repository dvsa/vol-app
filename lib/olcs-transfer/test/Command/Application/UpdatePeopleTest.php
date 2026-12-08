<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Command\Application;

use Dvsa\Olcs\Transfer\Command\Application\UpdatePeople;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Transfer\Command\Application\UpdatePeople::class)]
final class UpdatePeopleTest extends MockeryTestCase
{
    public function testGetSet(): void
    {
        $data = [
            'version' => 9999,
            'person' => 'unit_person',
            'birthDate' => 'unit_birthDate',
        ];

        $sut = UpdatePeople::create($data);

        $this->assertSame(9999, $sut->getVersion());
        $this->assertSame('unit_person', $sut->getPerson());
        $this->assertSame('unit_birthDate', $sut->getBirthDate());
    }
}
