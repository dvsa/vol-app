<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Licence;

use Dvsa\Olcs\Api\Domain\Exception\ForbiddenException;
use Dvsa\Olcs\Api\Entity\Licence\Licence as LicenceEntity;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\QueryHandler\Licence\Licence;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Transfer\Query\Licence\Licence as Qry;
use LmcRbacMvc\Service\AuthorizationService;
use Dvsa\OlcsTest\Api\Entity\User as UserEntity;
use Dvsa\Olcs\Api\Entity\User\User;
use Dvsa\Olcs\Api\Entity\System\RefData;

/**
 * Test Dvsa\Olcs\Api\Domain\QueryHandler\Licence\Licence mocking an External User
 */
final class LicenceExternalUserTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new Licence();
        $this->mockRepo('Licence', Repository\Licence::class);
        $this->mockRepo('LicenceVehicle', Repository\LicenceVehicle::class);
        $this->mockRepo('ContinuationDetail', Repository\ContinuationDetail::class);
        $this->mockRepo('Note', Repository\Note::class);
        $this->mockRepo('SystemParameter', Repository\SystemParameter::class);
        $this->mockRepo('Application', Repository\Application::class);

        /** @var UserEntity $currentUser */
        $currentUser = m::mock(User::class)->makePartial();

        $this->mockedSmServices = [
            'SectionAccessService' => m::mock(),
            AuthorizationService::class => m::mock(AuthorizationService::class)
                ->expects('isGranted')
                ->with(\Dvsa\Olcs\Api\Entity\User\Permission::SELFSERVE_USER, null)
                ->andReturn(true)
                ->getMock(),
        ];

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dptestHandleQuery')]
    public function testHandleQueryExternalUser(mixed $isLicenceSurrenderAllowed, mixed $openApplicationsForLicence, mixed $hasQueuedRevocation): void
    {
        $query = Qry::create(['id' => 111]);

        /** @var LicenceEntity $licence */
        $licence = m::mock(LicenceEntity::class)->makePartial();
        $licence->setId(111);

        $licence->expects('serialize')
            ->andReturn(['foo' => 'bar']);

        $licence->shouldReceive('getNiFlag')->withNoArgs()
            ->once()
            ->andReturn('N');

        $licence->expects('getOrganisation')->withNoArgs()
            ->andReturn(
                m::mock(Organisation::class)
                    ->shouldReceive('isMlh')->withNoArgs()
                    ->once()
                    ->andReturn(true)
                    ->getMock()
            );

        $licence->shouldReceive('isSpecialRestricted')->withNoArgs()
            ->once()
            ->andReturn(false);

        $status = m::mock(RefData::class);
        $licence->shouldReceive('getStatus')->withNoArgs()->atLeast()->once()->andReturn($status);
        $status->shouldReceive('getId')->withNoArgs()
            ->andReturn(LicenceEntity::LICENCE_STATUS_VALID);

        $licence->shouldReceive('hasQueuedRevocation')->withNoArgs()
            ->once()
            ->andReturn($hasQueuedRevocation);

        $mockContinuationDetail = m::mock(\Dvsa\Olcs\Api\Entity\Licence\ContinuationDetail::class)
            ->shouldReceive('serialize')->with(['continuation', 'licence'])->once()->andReturn(['CD'])
            ->getMock();
        $this->repoMap['ContinuationDetail']->expects('fetchForLicence')->with(111)
            ->andReturn([$mockContinuationDetail]);
        $this->repoMap['Note']
            ->shouldReceive('fetchForOverview')
            ->with(111)
            ->once()
            ->andReturn('latest note');

        $this->repoMap['Licence']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($licence);

        $this->repoMap['LicenceVehicle']->expects('fetchActiveVehicleCount')
            ->with(111)
            ->andReturn(1);

        $this->repoMap['LicenceVehicle']->expects('fetchAllVehiclesCount')
            ->with(111)
            ->andReturn(1);

        $this->repoMap['Application']->expects('fetchOpenApplicationsForLicence')
            ->with($query->getId())
            ->andReturn($openApplicationsForLicence);

        $sections = ['bar', 'cake'];

        $this->mockedSmServices['SectionAccessService']->shouldReceive('getAccessibleSectionsForLicence')
            ->once()
            ->with($licence)
            ->andReturn($sections);

        $result = $this->sut->handleQuery($query);

        $expected = [
            'foo' => 'bar',
            'sections' => ['bar', 'cake'],
            'niFlag' => 'N',
            'isMlh' => true,
            'continuationMarker' => ['CD'],
            'latestNote' => 'latest note',
            'canHaveInspectionRequest' => true,
            'showExpiryWarning' => false,
            'isLicenceSurrenderAllowed' => $isLicenceSurrenderAllowed,
            'activeVehicleCount' => 1,
            'totalVehicleCount' => 1,
            'hasQueuedRevocation' => $hasQueuedRevocation,
        ];

        $this->assertEquals($expected, $result->serialize());
    }

    public function testHandleQueryExternalUserForbidden(): void
    {
        $this->expectException(ForbiddenException::class);
        $query = Qry::create(['id' => 111]);

        /** @var LicenceEntity $licence */
        $licence = m::mock(LicenceEntity::class)->makePartial();
        $licence->setId(111);

        $status = m::mock(RefData::class);
        $licence->expects('getStatus')->withNoArgs()->andReturn($status);
        $status->shouldReceive('getId')->withNoArgs()
            ->once()
            ->andReturn(LicenceEntity::LICENCE_STATUS_REVOKED);

        $this->repoMap['Licence']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($licence);

        $this->sut->handleQuery($query);
    }

    public static function dptestHandleQuery(): array
    {
        return [
            'surrender allowed when no open applications and no queued revocation' => [
                'isLicenceSurrenderAllowed' => true,
                'openApplicationsForLicence' => [],
                'hasQueuedRevocation' => false,
            ],
            'surrender not allowed when open applications exist' => [
                'isLicenceSurrenderAllowed' => false,
                'openApplicationsForLicence' => ['some data'],
                'hasQueuedRevocation' => false,
            ],
            'surrender not allowed when queued revocation exists' => [
                'isLicenceSurrenderAllowed' => false,
                'openApplicationsForLicence' => [],
                'hasQueuedRevocation' => true,
            ],
        ];
    }
}
