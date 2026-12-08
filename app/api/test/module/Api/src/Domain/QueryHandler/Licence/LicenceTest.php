<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Licence;

use DMS\PHPUnitExtensions\ArraySubset\Assert;
use Dvsa\Olcs\Api\Entity\Licence\ContinuationDetail;
use Dvsa\Olcs\Api\Entity\Licence\Licence as LicenceEntity;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\User\User as UserEntity;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\QueryHandler\Licence\Licence;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Transfer\Query\Licence\Licence as Qry;
use LmcRbacMvc\Service\AuthorizationService;

/**
 * Licence Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class LicenceTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new Licence();
        $this->mockRepo('Licence', Repository\Licence::class);
        $this->mockRepo('LicenceVehicle', Repository\LicenceVehicle::class);
        $this->mockRepo('ContinuationDetail', Repository\ContinuationDetail::class);
        $this->mockRepo('Note', Repository\Note::class);
        $this->mockRepo('SystemParameter', Repository\SystemParameter::class);
        $this->mockRepo('Application', Repository\SystemParameter::class);

        /** @var UserEntity $currentUser */
        $currentUser = m::mock(UserEntity::class)->makePartial();

        $this->repoMap['LicenceVehicle']->expects('fetchActiveVehicleCount')
            ->with(111)
            ->andReturn(1);

        $this->repoMap['LicenceVehicle']->expects('fetchAllVehiclesCount')
            ->with(111)
            ->andReturn(1);

        $this->mockedSmServices = [
            'SectionAccessService' => m::mock(),
            AuthorizationService::class => m::mock(AuthorizationService::class)
                ->expects('isGranted')->with('selfserve-user', null)->andReturn(false)->getMock(),
        ];

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dptestHandleQuery')]
    public function testHandleQuery(
        mixed $isLicenceSurrenderAllowed,
        mixed $openApplicationsForLicence,
        bool $hasQueuedRevocation
    ): void {
        $query = Qry::create(['id' => 111]);

        /** @var LicenceEntity $licence */
        $licence = m::mock(LicenceEntity::class)->makePartial();
        $licence->setId(111);

        $licence->expects('serialize')
            ->andReturn(['foo' => 'bar'])
            ->shouldReceive('getNiFlag')->withNoArgs()
            ->andReturn('N')
            ->once()
            ->getMock()
            ->expects('getOrganisation')->withNoArgs()->andReturn(
                m::mock(Organisation::class)->shouldReceive('isMlh')->withNoArgs()->once()
                    ->andReturn(true)
                    ->getMock()
            )
            ->shouldReceive('isSpecialRestricted')->withNoArgs()
            ->andReturn(false)
            ->once();
        $status = m::mock(RefData::class);
        $licence->shouldReceive('getStatus')->withNoArgs()->andReturn($status);
        $status->shouldReceive('getId')->withNoArgs()
            ->andReturn(LicenceEntity::LICENCE_STATUS_VALID);
        $licence->expects('hasQueuedRevocation')->withNoArgs()->andReturn($hasQueuedRevocation);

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

        $this->repoMap['Application']->shouldAllowMockingMethod('fetchOpenApplicationsForLicence')->expects('fetchOpenApplicationsForLicence')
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

    #[\PHPUnit\Framework\Attributes\DataProvider('dptestHandleQuery')]
    public function testHandleQueryNoContinuationDetail(
        mixed $isLicenceSurrenderAllowed,
        mixed $openApplicationsForLicence,
        bool $hasQueuedRevocation
    ): void {
        $query = Qry::create(['id' => 111]);

        /** @var LicenceEntity $licence */
        $licence = m::mock(LicenceEntity::class)->makePartial();
        $licence->setId(111);

        $licence->expects('serialize')
            ->andReturn(['foo' => 'bar'])
            ->shouldReceive('getNiFlag')->withNoArgs()
            ->andReturn('N')
            ->once()
            ->getMock()
            ->expects('getOrganisation')->withNoArgs()->andReturn(
                m::mock(Organisation::class)->shouldReceive('isMlh')->withNoArgs()->once()
                    ->andReturn(true)
                    ->getMock()
            )
            ->shouldReceive('isSpecialRestricted')->withNoArgs()
            ->andReturn(true)
            ->once();
        $status = m::mock(RefData::class);
        $licence->shouldReceive('getStatus')->withNoArgs()->andReturn($status);
        $status->shouldReceive('getId')->withNoArgs()
            ->andReturn(LicenceEntity::LICENCE_STATUS_VALID);
        $licence->expects('hasQueuedRevocation')->withNoArgs()->andReturn($hasQueuedRevocation);

        $this->repoMap['ContinuationDetail']->expects('fetchForLicence')->with(111)
            ->andReturn([]);
        $this->repoMap['Note']
            ->shouldReceive('fetchForOverview')
            ->with(111)
            ->once()
            ->andReturn('latest note');

        $this->repoMap['Licence']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($licence);

        $this->repoMap['Application']->shouldAllowMockingMethod('fetchOpenApplicationsForLicence')->expects('fetchOpenApplicationsForLicence')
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
            'continuationMarker' => null,
            'latestNote' => 'latest note',
            'canHaveInspectionRequest' => false,
            'showExpiryWarning' => false,
            'isLicenceSurrenderAllowed' => $isLicenceSurrenderAllowed,
            'activeVehicleCount' => 1,
            'totalVehicleCount' => 1,
            'hasQueuedRevocation' => $hasQueuedRevocation,
        ];

        $this->assertEquals($expected, $result->serialize());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dptestHandleQueryShowExpiryWarningDataProvider')]
    public function testHandleQueryShowExpiryWarning(
        mixed $expected,
        mixed $isExpiring,
        mixed $isSystemParamDisabled,
        mixed $continuationDetailStatusId,
        mixed $isLicenceSurrenderAllowed,
        mixed $openApplicationsForLicence,
        bool $hasQueuedRevocation
    ): void {
        $query = Qry::create(['id' => 111]);

        /** @var LicenceEntity $licence */
        $licence = m::mock(LicenceEntity::class)->makePartial();
        $licence->setId(111);

        $continuationDetail = new ContinuationDetail();
        $continuationDetail->setStatus(new RefData($continuationDetailStatusId));

        $licence->expects('serialize')
            ->andReturn(['foo' => 'bar'])
            ->shouldReceive('getNiFlag')->withNoArgs()
            ->andReturn('N')
            ->once()
            ->getMock()
            ->expects('getOrganisation')->withNoArgs()->andReturn(
                m::mock(Organisation::class)->shouldReceive('isMlh')->withNoArgs()->once()
                    ->andReturn(true)
                    ->getMock()
            )
            ->shouldReceive('isSpecialRestricted')->withNoArgs()->andReturn(true)->once()
            ->shouldReceive('isExpiring')->with()->once()->andReturn($isExpiring);
        $status = m::mock(RefData::class);
        $licence->shouldReceive('getStatus')->withNoArgs()->andReturn($status);
        $status->shouldReceive('getId')->withNoArgs()
            ->andReturn(LicenceEntity::LICENCE_STATUS_VALID);
        $licence->expects('hasQueuedRevocation')->withNoArgs()->andReturn($hasQueuedRevocation);

        $this->repoMap['ContinuationDetail']->expects('fetchForLicence')->with(111)
            ->andReturn([$continuationDetail]);
        $this->repoMap['Note']->shouldReceive('fetchForOverview')->with(111)->once()->andReturn('latest note');
        $this->repoMap['Licence']->expects('fetchUsingId')->with($query)->andReturn($licence);
        $this->repoMap['SystemParameter']->shouldReceive('getDisabledDigitalContinuations')->with()
            ->andReturn($isSystemParamDisabled);

        $this->repoMap['Application']->shouldAllowMockingMethod('fetchOpenApplicationsForLicence')->expects('fetchOpenApplicationsForLicence')
            ->with($query->getId())
            ->andReturn($openApplicationsForLicence);

        $sections = ['bar', 'cake'];
        $this->mockedSmServices['SectionAccessService']->shouldReceive('getAccessibleSectionsForLicence')
            ->once()
            ->with($licence)
            ->andReturn($sections);

        $result = $this->sut->handleQuery($query);

        $resultArray = $result->serialize();

        $this->assertArrayHasKey('showExpiryWarning', $resultArray);
        $this->assertSame($expected, $resultArray['showExpiryWarning']);

        $this->assertArrayHasKey('isLicenceSurrenderAllowed', $resultArray);
        $this->assertSame($isLicenceSurrenderAllowed, $resultArray['isLicenceSurrenderAllowed']);
    }

    public static function dptestHandleQueryShowExpiryWarningDataProvider(): \Iterator
    {
        yield 'should show' => [
            'expected' => true,
            'isExpiring' => true,
            'isSystemParamDisabled' => false,
            'continuationDetailStatusId' => ContinuationDetail::STATUS_PRINTED,
            'isLicenceSurrenderAllowed' => true,
            'openApplicationsForLicence' => [],
            'hasQueuedRevocation' => false,
        ];
        yield 'licence is expiring' => [
            'expected' => false,
            'isExpiring' => false,
            'isSystemParamDisabled' => false,
            'continuationDetailStatusId' => ContinuationDetail::STATUS_PRINTED,
            'isLicenceSurrenderAllowed' => true,
            'openApplicationsForLicence' => [],
            'hasQueuedRevocation' => false,
        ];
        yield 'system Parameter disabled' => [
            'expected' => false,
            'isExpiring' => true,
            'isSystemParamDisabled' => true,
            'continuationDetailStatusId' => ContinuationDetail::STATUS_PRINTED,
            'isLicenceSurrenderAllowed' => false,
            'openApplicationsForLicence' => ['some data'],
            'hasQueuedRevocation' => false,
        ];
        yield 'wrong continuation detail status' => [
            'expected' => false,
            'isExpiring' => true,
            'isSystemParamDisabled' => false,
            'continuationDetailStatusId' => ContinuationDetail::STATUS_PRINTING,
            'isLicenceSurrenderAllowed' => false,
            'openApplicationsForLicence' => ['some data'],
            'hasQueuedRevocation' => false,
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dptestHandleQuery')]
    public function testHandleQueryShowExpiryWarningNoContinuationDetail(
        mixed $isLicenceSurrenderAllowed,
        mixed $openApplicationsForLicence,
        bool $hasQueuedRevocation
    ): void {
        $query = Qry::create(['id' => 111]);

        /** @var LicenceEntity $licence */
        $licence = m::mock(LicenceEntity::class)->makePartial();
        $licence->setId(111);

        $licence->expects('serialize')
            ->andReturn(['foo' => 'bar'])
            ->shouldReceive('getNiFlag')->withNoArgs()
            ->andReturn('N')
            ->once()
            ->getMock()
            ->expects('getOrganisation')->withNoArgs()->andReturn(
                m::mock(Organisation::class)->shouldReceive('isMlh')->withNoArgs()->once()
                    ->andReturn(true)
                    ->getMock()
            )
            ->shouldReceive('isSpecialRestricted')->withNoArgs()->andReturn(true)->once();
        $status = m::mock(RefData::class);
        $licence->shouldReceive('getStatus')->withNoArgs()->andReturn($status);
        $status->shouldReceive('getId')->withNoArgs()
            ->andReturn(LicenceEntity::LICENCE_STATUS_VALID);
        $licence->expects('hasQueuedRevocation')->withNoArgs()->andReturn($hasQueuedRevocation);

        $this->repoMap['ContinuationDetail']->expects('fetchForLicence')->with(111)
            ->andReturn([]);
        $this->repoMap['Note']->shouldReceive('fetchForOverview')->with(111)->once()->andReturn('latest note');
        $this->repoMap['Licence']->expects('fetchUsingId')->with($query)->andReturn($licence);

        $this->repoMap['Application']->shouldAllowMockingMethod('fetchOpenApplicationsForLicence')->expects('fetchOpenApplicationsForLicence')
            ->with($query->getId())
            ->andReturn($openApplicationsForLicence);

        $sections = ['bar', 'cake'];
        $this->mockedSmServices['SectionAccessService']->shouldReceive('getAccessibleSectionsForLicence')
            ->once()
            ->with($licence)
            ->andReturn($sections);

        $result = $this->sut->handleQuery($query);

        $expected = [
            'showExpiryWarning' => false,
            'isLicenceSurrenderAllowed' => $isLicenceSurrenderAllowed
        ];

        $serializedResult = $result->serialize();

        foreach ($expected as $key => $value) {
            $this->assertArrayHasKey($key, $serializedResult, "The key '{$key}' is missing in the result.");
            $this->assertSame($value, $serializedResult[$key], "The value of '{$key}' does not match the expected value.");
        }
    }

    public static function dptestHandleQuery(): \Iterator
    {
        yield [
            'isLicenceSurrenderAllowed' => true,
            'openApplicationsForLicence' => [],
            'hasQueuedRevocation' => false,
        ];
        yield [
            'isLicenceSurrenderAllowed' => false,
            'openApplicationsForLicence' => ['some data'],
            'hasQueuedRevocation' => false,
        ];
        yield [
            'isLicenceSurrenderAllowed' => false,
            'openApplicationsForLicence' => [],
            'hasQueuedRevocation' => true,
        ];
    }
}
