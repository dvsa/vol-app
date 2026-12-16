<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\LicenceVehicle;

use Dvsa\Olcs\Api\Domain\CommandHandler\LicenceVehicle\CreateUnlicensedOperatorLicenceVehicle as CommandHandler;
use Dvsa\Olcs\Api\Domain\Repository\LicenceVehicle as LicenceVehicleRepo;
use Dvsa\Olcs\Api\Domain\Repository\Organisation as OrganisationRepo;
use Dvsa\Olcs\Api\Entity\Licence\Licence as LicenceEntity;
use Dvsa\Olcs\Api\Entity\Licence\LicenceVehicle as LicenceVehicleEntity;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation as OrganisationEntity;
use Dvsa\Olcs\Transfer\Command\LicenceVehicle\CreateUnlicensedOperatorLicenceVehicle as Cmd;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;
use Doctrine\Common\Collections\ArrayCollection;

/**
 * Create Unlicensed Operator Licence Vehicle Test
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Domain\CommandHandler\LicenceVehicle\CreateUnlicensedOperatorLicenceVehicle::class)]
final class CreateUnlicensedOperatorLicenceVehicleTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new CommandHandler();
        $this->mockRepo('LicenceVehicle', LicenceVehicleRepo::class);
        $this->mockRepo('Organisation', OrganisationRepo::class);

        parent::setUp();
    }

    public function testHandleCommandGoods(): void
    {
        $organisationId = 69;
        $licenceVehicleId = 99;
        $vehicleId = 999;

        $command = Cmd::create(
            [
                'organisation' => $organisationId,
                'vrm' => 'ABC1234',
                'platedWeight' => 895,
            ]
        );

        /** @var OrganisationEntity $organisation */
        $organisation = m::mock(OrganisationEntity::class);

        /** @var LicenceEntity $licence */
        $licence = m::mock(LicenceEntity::class);

        $this->repoMap['Organisation']
            ->expects('fetchById')
            ->with($organisationId)
            ->andReturn($organisation);

        $licences = m::mock(ArrayCollection::class);
        $organisation->expects('getLicences')->withNoArgs()->andReturn($licences);
        $licences->expects('first')->withNoArgs()
            ->andReturn($licence);

        $savedLicenceVehicle = null;

        $this->repoMap['LicenceVehicle']
            ->expects('save')
            ->with(m::type(LicenceVehicleEntity::class))
            ->andReturnUsing(
                function (
                    LicenceVehicleEntity $licenceVehicle
                ) use (
                    &$savedLicenceVehicle,
                    $vehicleId,
                    $licenceVehicleId
                ) {
                    $savedLicenceVehicle = $licenceVehicle;
                    $this->assertSame('ABC1234', $licenceVehicle->getVehicle()->getVrm());
                    $this->assertSame(895, $licenceVehicle->getVehicle()->getPlatedWeight());
                    $licenceVehicle->setId($licenceVehicleId);
                    $licenceVehicle->getVehicle()->setId($vehicleId);
                }
            );

        $result = $this->sut->handleCommand($command);

        $this->assertSame(
            [
                'licenceVehicle' => $licenceVehicleId,
                'vehicle' => $vehicleId,
            ],
            $result->getIds()
        );

        $this->assertSame(
            [
                'LicenceVehicle created',
                'Vehicle created',
            ],
            $result->getMessages()
        );
    }

    public function testHandleCommandPsv(): void
    {
        $organisationId = 69;
        $licenceVehicleId = 99;
        $vehicleId = 999;

        $command = Cmd::create(
            [
                'organisation' => $organisationId,
                'vrm' => 'ABC1234',
                'platedWeight' => '',
            ]
        );

        /** @var OrganisationEntity $organisation */
        $organisation = m::mock(OrganisationEntity::class);

        /** @var LicenceEntity $licence */
        $licence = m::mock(LicenceEntity::class);

        $this->repoMap['Organisation']
            ->expects('fetchById')
            ->with($organisationId)
            ->andReturn($organisation);

        $licences = m::mock(ArrayCollection::class);
        $organisation->expects('getLicences')->withNoArgs()->andReturn($licences);
        $licences->expects('first')->withNoArgs()
            ->andReturn($licence);

        $savedLicenceVehicle = null;

        $this->repoMap['LicenceVehicle']
            ->expects('save')
            ->with(m::type(LicenceVehicleEntity::class))
            ->andReturnUsing(
                function (
                    LicenceVehicleEntity $licenceVehicle
                ) use (
                    &$savedLicenceVehicle,
                    $vehicleId,
                    $licenceVehicleId
                ) {
                    $savedLicenceVehicle = $licenceVehicle;
                    $this->assertSame('ABC1234', $licenceVehicle->getVehicle()->getVrm());
                    $licenceVehicle->setId($licenceVehicleId);
                    $licenceVehicle->getVehicle()->setId($vehicleId);
                }
            );

        $result = $this->sut->handleCommand($command);

        $this->assertSame(
            [
                'licenceVehicle' => $licenceVehicleId,
                'vehicle' => $vehicleId,
            ],
            $result->getIds()
        );

        $this->assertSame(
            [
                'LicenceVehicle created',
                'Vehicle created',
            ],
            $result->getMessages()
        );
    }
}
