<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Entity\Application;

use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Application\PreviousConviction as Entity;
use Dvsa\OlcsTest\Api\Entity\Abstracts\EntityTester;
use Mockery as m;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Entity\Application\PreviousConviction::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Entity\Application\AbstractPreviousConviction::class)]
final class PreviousConvictionEntityTest extends EntityTester
{
    /**
     * Define the entity to test
     *
     * @var string
     */
    protected $entityClass = Entity::class;

    public function testGetRelatedOrganisationWithApplication(): void
    {
        $sut = new Entity();

        $this->assertNotInstanceOf(\Dvsa\Olcs\Api\Entity\Organisation\Organisation::class, $sut->getRelatedOrganisation());
    }

    public function testGetCalculatedValues(): void
    {
        /** @var Application $mockApp */
        $mockApp = m::mock(Application::class);

        $actual = new Entity($mockApp)
            ->setApplication($mockApp)
            ->jsonSerialize();

        $this->assertEquals(null, $actual['application']);
    }

    public function testGetRelatedOrganisation(): void
    {
        $sut = new Entity();

        $mockApplication = m::mock();
        $licence = m::mock();
        $mockApplication->expects('getLicence')->withNoArgs()->andReturn($licence);
        $licence->shouldReceive('getOrganisation')->with()->once()->andReturn('ORG1');
        $sut->setApplication($mockApplication);

        $this->assertSame('ORG1', $sut->getRelatedOrganisation());
    }
}
