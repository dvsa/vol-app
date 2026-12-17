<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\ApplicationOperatingCentre;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Licence\LicenceOperatingCentre;
use Dvsa\Olcs\Api\Entity\User\Role;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\QueryHandler\ApplicationOperatingCentre\ApplicationOperatingCentre;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Transfer\Query\ApplicationOperatingCentre\ApplicationOperatingCentre as Qry;
use Dvsa\Olcs\Api\Entity\Application\ApplicationOperatingCentre as ApplicationOperatingCentreEntity;
use Dvsa\Olcs\Api\Domain\Repository;
use LmcRbacMvc\Service\AuthorizationService;
use Dvsa\Olcs\Api\Rbac\Identity;
use Dvsa\Olcs\Api\Entity\User\User;
use Dvsa\Olcs\Api\Entity\System\RefData;

/**
 * Application Operating Centre Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ApplicationOperatingCentreTest extends QueryHandlerTestCase
{
    private array $expectedBundle = [
        'operatingCentre' => [
            'address' => [
                'countryCode'
            ],
            'adDocuments' => [
                'application'
            ]
        ]
    ];

    public function setUp(): void
    {
        $this->sut = new ApplicationOperatingCentre();
        $this->mockRepo('ApplicationOperatingCentre', Repository\ApplicationOperatingCentre::class);
        $this->mockedSmServices[AuthorizationService::class] = m::mock(AuthorizationService::class);
        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $query = Qry::create(['id' => 111]);

        /** @var Licence $licence */
        $licence = m::mock(Licence::class)->makePartial();

        /** @var Application $application */
        $application = m::mock(Application::class)->makePartial();
        $application->setLicence($licence);
        $application->expects('isPsv')->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('isNew')->withNoArgs()->once()
            ->andReturn(true)
            ->shouldReceive('isVariation')->withNoArgs()->once()
            ->andReturn(false)
            ->shouldReceive('getNiFlag')->withNoArgs()->once()
            ->andReturn('Y');
        $appliedVia = m::mock(RefData::class);
        $application->expects('getAppliedVia')->withNoArgs()->andReturn($appliedVia);
        $appliedVia->shouldReceive('getId')->withNoArgs()
            ->andReturn('foo')
            ->once()
            ->getMock();

        /** @var ApplicationOperatingCentreEntity $aoc */
        $aoc = m::mock(ApplicationOperatingCentreEntity::class)->makePartial();
        $aoc->setApplication($application);
        $aoc->setAction('D');

        $aoc->expects('serialize')
            ->with($this->expectedBundle)
            ->andReturn(['foo' => 'bar']);

        $this->repoMap['ApplicationOperatingCentre']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($aoc);

        $this->setAuthUser();

        $result = $this->sut->handleQuery($query);

        $expected = [
            'foo' => 'bar',
            'isPsv' => true,
            'canUpdateAddress' => true,
            'wouldIncreaseRequireAdditionalAdvertisement' => false,
            'currentVehiclesRequired' => null,
            'currentTrailersRequired' => null,
            'niFlag' => 'Y',
            'appliedVia' => 'foo'
        ];

        $this->assertSame($expected, $result->serialize());
    }

    public function testHandleQueryWithUpdated(): void
    {
        $query = Qry::create(['id' => 111]);

        /** @var Licence $licence */
        $licence = m::mock(Licence::class)->makePartial();

        /** @var Application $application */
        $application = m::mock(Application::class)->makePartial();
        $application->setLicence($licence);
        $application->expects('isPsv')->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('isNew')->withNoArgs()->once()
            ->andReturn(true)
            ->shouldReceive('isVariation')->withNoArgs()->once()
            ->andReturn(false)
            ->shouldReceive('getNiFlag')->withNoArgs()->once()
            ->andReturn('Y');
        $appliedVia = m::mock(RefData::class);
        $application->expects('getAppliedVia')->withNoArgs()->andReturn($appliedVia);
        $appliedVia->shouldReceive('getId')->withNoArgs()
            ->andReturn('foo')
            ->once()
            ->getMock();

        /** @var ApplicationOperatingCentreEntity $aoc */
        $aoc = m::mock(ApplicationOperatingCentreEntity::class)->makePartial();
        $aoc->setApplication($application);
        $aoc->setAction('U');

        $aoc->expects('serialize')
            ->with($this->expectedBundle)
            ->andReturn(['foo' => 'bar']);

        /** @var LicenceOperatingCentre $loc */
        $loc = m::mock(LicenceOperatingCentre::class)->makePartial();
        $loc->setNoOfVehiclesRequired(10);
        $loc->setNoOfTrailersRequired(9);

        $this->repoMap['ApplicationOperatingCentre']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($aoc)
            ->shouldReceive('findCorrespondingLoc')
            ->with($aoc, $licence)->twice()
            ->andReturn($loc);

        $this->setAuthUser();
        $result = $this->sut->handleQuery($query);

        $expected = [
            'foo' => 'bar',
            'isPsv' => true,
            'canUpdateAddress' => true,
            'wouldIncreaseRequireAdditionalAdvertisement' => false,
            'currentVehiclesRequired' => 10,
            'currentTrailersRequired' => 9,
            'niFlag' => 'Y',
            'appliedVia' => 'foo'
        ];

        $this->assertSame($expected, $result->serialize());
    }

    public function testHandleQueryReadOnlyUser(): void
    {
        $this->expectedBundle = [
            'operatingCentre' => [
                'address' => [
                    'countryCode'
                ],
            ]
        ];

        $mockedRole = m::mock(Role::class);
        $mockedRole->expects('getRole')->withNoArgs()->andReturn(Role::ROLE_INTERNAL_LIMITED_READ_ONLY);

        $query = Qry::create(['id' => 111]);

        /** @var Licence $licence */
        $licence = m::mock(Licence::class)->makePartial();

        /** @var Application $application */
        $application = m::mock(Application::class)->makePartial();
        $application->setLicence($licence);
        $application->expects('isPsv')->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('isNew')->withNoArgs()->once()
            ->andReturn(true)
            ->shouldReceive('isVariation')->withNoArgs()->once()
            ->andReturn(false)
            ->shouldReceive('getNiFlag')->withNoArgs()->once()
            ->andReturn('Y');
        $appliedVia = m::mock(RefData::class);
        $application->expects('getAppliedVia')->withNoArgs()->andReturn($appliedVia);
        $appliedVia->shouldReceive('getId')->withNoArgs()
            ->andReturn('foo')
            ->once()
            ->getMock();

        /** @var ApplicationOperatingCentreEntity $aoc */
        $aoc = m::mock(ApplicationOperatingCentreEntity::class)->makePartial();

        $aoc->setApplication($application);
        $aoc->setAction('U');
        $aoc->expects('serialize')
            ->with($this->expectedBundle)
            ->andReturn(['foo' => 'bar']);

        /** @var LicenceOperatingCentre $loc */
        $loc = m::mock(LicenceOperatingCentre::class)->makePartial();
        $loc->setNoOfVehiclesRequired(10);
        $loc->setNoOfTrailersRequired(9);

        $this->repoMap['ApplicationOperatingCentre']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($aoc)
            ->shouldReceive('findCorrespondingLoc')
            ->with($aoc, $licence)->twice()
            ->andReturn($loc);

        $this->setAuthUser($mockedRole);
        $result = $this->sut->handleQuery($query);
        $expected = [
            'foo' => 'bar',
            'isPsv' => true,
            'canUpdateAddress' => true,
            'wouldIncreaseRequireAdditionalAdvertisement' => false,
            'currentVehiclesRequired' => 10,
            'currentTrailersRequired' => 9,
            'niFlag' => 'Y',
            'appliedVia' => 'foo'
        ];
        $this->assertSame($expected, $result->serialize());
    }

    private function setAuthUser(mixed $role = null): void
    {
        if (is_null($role)) {
            $role = new ArrayCollection([]);
        } else {
            $role = new ArrayCollection([$role]);
        }
        $mockedId = m::mock(Identity::class)->expects('getUser')->withNoArgs()->andReturn(
            m::mock(User::class)->expects('getRoles')->withNoArgs()->andReturn($role)->getMock()
        )->getMock();

        $this->mockedSmServices[AuthorizationService::class]->shouldReceive('getIdentity')
            ->withNoArgs()->once()->andReturn(
                $mockedId
            );
    }
}
