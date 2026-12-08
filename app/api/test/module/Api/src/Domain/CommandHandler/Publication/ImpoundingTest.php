<?php

declare(strict_types=1);

/**
 * Publish Impounding Test
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Publication;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Domain\CommandHandler\Publication\Impounding;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\Command\Publication\Impounding as ImpoundingCmd;
use Dvsa\Olcs\Api\Domain\Repository\Publication as PublicationRepo;
use Dvsa\Olcs\Api\Domain\Repository\PublicationLink as PublicationLinkRepo;
use Dvsa\Olcs\Api\Domain\Repository\Impounding as ImpoundingRepo;
use Dvsa\Olcs\Api\Domain\Repository\TrafficArea as TrafficAreaRepo;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Api\Entity\Cases\Impounding as ImpoundingEntity;
use Dvsa\Olcs\Api\Entity\Cases\Cases as CasesEntity;
use Dvsa\Olcs\Api\Entity\Licence\Licence as LicenceEntity;
use Dvsa\Olcs\Api\Entity\TrafficArea\TrafficArea as TrafficAreaEntity;
use Dvsa\Olcs\Api\Entity\Application\Application as ApplicationEntity;
use Dvsa\Olcs\Api\Entity\Publication\PublicationSection as PublicationSectionEntity;
use Dvsa\Olcs\Api\Entity\Publication\Publication as PublicationEntity;
use Dvsa\Olcs\Api\Entity\Publication\PublicationLink as PublicationLinkEntity;
use Dvsa\Olcs\Api\Entity\Publication\PublicationPoliceData as PoliceEntity;
use Dvsa\Olcs\Api\Service\Publication\PublicationGenerator;
use Dvsa\Olcs\Api\Domain\Command\Result as ResultCmd;
use Dvsa\Olcs\Api\Domain\Query\Bookmark\UnpublishedImpounding as UnpublishedImpoundingQry;
use Dvsa\Olcs\Api\Entity\Venue as VenueEntity;
use Dvsa\Olcs\Api\Entity\System\RefData;

/**
 * Publish Impounding Test
 */
final class ImpoundingTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new Impounding();
        $this->mockRepo('Publication', PublicationRepo::class);
        $this->mockRepo('PublicationLink', PublicationLinkRepo::class);
        $this->mockRepo('Impounding', ImpoundingRepo::class);
        $this->mockRepo('TrafficArea', TrafficAreaRepo::class);

        $this->mockedSmServices = [
            PublicationGenerator::class => m::mock(PublicationGenerator::class)
        ];

        parent::setUp();
    }

    #[\Override]
    protected function initReferences(): void
    {
        $this->refData = [
            'impt_hearing',
            CasesEntity::APP_CASE_TYPE,
            CasesEntity::LICENCE_CASE_TYPE,
            LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE,
            LicenceEntity::LICENCE_CATEGORY_PSV,
        ];

        $this->references = [
            PublicationSectionEntity::class => [
                PublicationSectionEntity::HEARING_SECTION => m::mock(PublicationSectionEntity::class),
                PublicationSectionEntity::DECISION_SECTION => m::mock(PublicationSectionEntity::class),
            ],
            ApplicationEntity::class => [
                1 => m::mock(ApplicationEntity::class)->makePartial()
            ],
            TrafficAreaEntity::class => [
                'B' => m::mock(TrafficAreaEntity::class)
                    ->makePartial()
                    ->shouldReceive('getId')->withNoArgs()->times(3)
                    ->andReturn('B')
                    ->getMock()
            ],
            LicenceEntity::class => [
                7 => m::mock(LicenceEntity::class)->makePartial()
            ],
            CasesEntity::class => [
                24 => m::mock(CasesEntity::class)->makePartial()
            ]
        ];

        parent::initReferences();
    }

    /**
     * Test handle Impounding publication command for case attached to application
     */
    public function testHandleCommandForApplicationCases(): void
    {
        $publicationId = 33;
        $impoundingId = 17;

        $trafficAreaId = 'B';
        $pubTypeId = 'N&P';
        $piId = 44;
        $applicationId = 1;
        $licenceId = null;

        $allTrafficAreas = $this->getAllTrafficAreas();

        $caseType = CasesEntity::APP_CASE_TYPE;

        $command = ImpoundingCmd::Create(
            [
                'trafficArea' => $trafficAreaId,
                'pubType' => $pubTypeId,
                'pi' => $piId,
                'application' => $applicationId,
                'licence' => $licenceId
            ]
        );

        $caseMock = m::mock(CasesEntity::class);
        $caseMock->expects('getCaseType')->withNoArgs()->andReturn($this->refData[$caseType]);

        $impoundingMock = m::mock(ImpoundingEntity::class);
        $impoundingMock->expects('getCase')->withNoArgs()->andReturn($caseMock);
        $impoundingMock->shouldReceive('getId')->withNoArgs()->times(6)->andReturn($impoundingId);
        $impoundingMock->shouldReceive('getOutcome')->withNoArgs()->twice()->andReturn(null);

        $venueMock = m::mock(VenueEntity::class);
        $venueMock->expects('getId')->withNoArgs()->andReturn(1);

        $impoundingMock->shouldReceive('getVenue')->withNoArgs()->once()->andReturn($venueMock);
        $impoundingMock->shouldReceive('getHearingDate')->withNoArgs()->once()->andReturn(null);
        $impoundingMock->expects('getVenueOther')->withNoArgs()->andReturn(null);

        $publicationMock = $this->getPublicationMock($publicationId);

        $publicationLinkMock = m::mock(PublicationLinkEntity::class)->makePartial();

        $this->references[ApplicationEntity::class][1]->expects('getLicence')->withNoArgs()
            ->andReturn($this->references[LicenceEntity::class][7]);

        $this->repoMap['Impounding']->expects('fetchUsingId')->andReturn($impoundingMock);
        $this->repoMap['TrafficArea']->expects('fetchAll')->withNoArgs()->andReturn($allTrafficAreas);
        $this->repoMap['Publication']->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('B', 'A&D')
            ->once()
            ->andReturn($publicationMock)
            ->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('B', 'N&P')
            ->once()
            ->andReturn($publicationMock)
            ->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('N', 'A&D')
            ->once()
            ->andReturn($publicationMock)
            ->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('D', 'A&D')
            ->once()
            ->andReturn($publicationMock)
            ->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('D', 'N&P')
            ->once()
            ->andReturn($publicationMock);

        $this->repoMap['PublicationLink']
            ->shouldReceive('fetchSingleUnpublished')
            ->with(m::type(UnpublishedImpoundingQry::class))->times(5)
            ->andReturn($publicationLinkMock);

        $this->repoMap['PublicationLink']
            ->shouldReceive('save')
            ->withAnyArgs()
            ->once()
            ->andReturnNull();

        $this->mockedSmServices[PublicationGenerator::class]
            ->shouldReceive('createPublication')
            ->once()
            ->withAnyArgs()
            ->andReturn($publicationMock);

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(ResultCmd::class, $result);
    }

    /**
     * Test handle Impounding publication command for case attached to licence
     */
    public function testHandleCommandForLicenceCases(): void
    {
        $publicationId = 33;
        $impoundingId = 17;

        $trafficAreaId = 'B';
        $pubTypeId = 'N&P';
        $piId = 44;
        $applicationId = null;
        $licenceId = 7;

        $allTrafficAreas = $this->getAllTrafficAreas();

        $caseType = CasesEntity::LICENCE_CASE_TYPE;

        $command = ImpoundingCmd::Create(
            [
                'trafficArea' => $trafficAreaId,
                'pubType' => $pubTypeId,
                'pi' => $piId,
                'application' => $applicationId,
                'licence' => $licenceId
            ]
        );

        $caseMock = m::mock(CasesEntity::class);
        $caseMock->expects('getCaseType')->withNoArgs()->andReturn($this->refData[$caseType]);

        $impoundingMock = m::mock(ImpoundingEntity::class);
        $impoundingMock->expects('getCase')->withNoArgs()->andReturn($caseMock);
        $impoundingMock->shouldReceive('getId')->withNoArgs()->times(6)->andReturn($impoundingId);
        $impoundingMock->shouldReceive('getOutcome')->withNoArgs()->twice()->andReturn(null);

        $venueMock = m::mock(VenueEntity::class);
        $venueMock->expects('getId')->withNoArgs()->andReturn(1);

        $impoundingMock->shouldReceive('getVenue')->withNoArgs()->once()->andReturn($venueMock);
        $impoundingMock->shouldReceive('getHearingDate')->withNoArgs()->once()->andReturn(null);
        $impoundingMock->expects('getVenueOther')->withNoArgs()->andReturn(null);

        $publicationMock = $this->getPublicationMock($publicationId);

        $publicationLinkMock = m::mock(PublicationLinkEntity::class)->makePartial();

        $this->repoMap['Impounding']->expects('fetchUsingId')->andReturn($impoundingMock);
        $this->repoMap['TrafficArea']->expects('fetchAll')->withNoArgs()->andReturn($allTrafficAreas);
        $this->repoMap['Publication']->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('B', 'A&D')
            ->once()
            ->andReturn($publicationMock)
            ->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('B', 'N&P')
            ->once()
            ->andReturn($publicationMock)
            ->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('N', 'A&D')
            ->once()
            ->andReturn($publicationMock)
            ->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('D', 'A&D')
            ->once()
            ->andReturn($publicationMock)
            ->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('D', 'N&P')
            ->once()
            ->andReturn($publicationMock);

        $this->repoMap['PublicationLink']
            ->shouldReceive('fetchSingleUnpublished')
            ->with(m::type(UnpublishedImpoundingQry::class))->times(5)
            ->andReturn($publicationLinkMock);

        $this->repoMap['PublicationLink']
            ->shouldReceive('save')
            ->withAnyArgs()
            ->once()
            ->andReturnNull();

        $this->mockedSmServices[PublicationGenerator::class]
            ->shouldReceive('createPublication')
            ->once()
            ->withAnyArgs()
            ->andReturn($publicationMock);

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(ResultCmd::class, $result);
    }

    /**
     * Test handle Impounding publication when publication traffic areas have changed
     * @param $cmdClass
     */
    public function testHandleCommandWithDelete(): void
    {
        $publicationId = 33;
        $impoundingId = 17;

        $trafficAreaId = 'B';
        $pubTypeId = 'N&P';
        $piId = 44;
        $applicationId = null;
        $licenceId = 7;

        $allTrafficAreas = $this->getAllTrafficAreas();

        $caseType = CasesEntity::LICENCE_CASE_TYPE;

        $command = ImpoundingCmd::Create(
            [
                'trafficArea' => $trafficAreaId,
                'pubType' => $pubTypeId,
                'pi' => $piId,
                'application' => $applicationId,
                'licence' => $licenceId
            ]
        );

        $caseMock = m::mock(CasesEntity::class);
        $caseMock->expects('getCaseType')->withNoArgs()->andReturn($this->refData[$caseType]);

        $impoundingMock = m::mock(ImpoundingEntity::class);
        $impoundingMock->expects('getCase')->withNoArgs()->andReturn($caseMock);
        $impoundingMock->shouldReceive('getId')->withNoArgs()->times(6)->andReturn($impoundingId);
        $impoundingMock->shouldReceive('getOutcome')->withNoArgs()->twice()->andReturn(null);

        $venueMock = m::mock(VenueEntity::class);
        $venueMock->expects('getId')->withNoArgs()->andReturn(1);

        $impoundingMock->shouldReceive('getVenue')->withNoArgs()->once()->andReturn($venueMock);
        $impoundingMock->shouldReceive('getHearingDate')->withNoArgs()->once()->andReturn(null);
        $impoundingMock->expects('getVenueOther')->withNoArgs()->andReturn(null);

        $publicationMock = $this->getPublicationMock($publicationId);

        $publicationLinkMock = m::mock(PublicationLinkEntity::class)->makePartial();
        $publicationLinkMock->shouldReceive('getId')->withNoArgs()->times(5)->andReturn(1);
        $policeDatas = m::mock();
        $publicationLinkMock->shouldReceive('getPoliceDatas')->withNoArgs()->times(4)->andReturn($policeDatas);
        $policeDatas->shouldReceive('clear')->withNoArgs()->times(4)->andReturnSelf();

        $this->repoMap['Impounding']->expects('fetchUsingId')->andReturn($impoundingMock);
        $this->repoMap['TrafficArea']->expects('fetchAll')->withNoArgs()->andReturn($allTrafficAreas);
        $this->repoMap['Publication']->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('B', 'A&D')
            ->once()
            ->andReturn($publicationMock)
            ->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('B', 'N&P')
            ->once()
            ->andReturn($publicationMock)
            ->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('N', 'A&D')
            ->once()
            ->andReturn($publicationMock)
            ->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('D', 'A&D')
            ->once()
            ->andReturn($publicationMock)
            ->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('D', 'N&P')
            ->once()
            ->andReturn($publicationMock);

        $this->repoMap['PublicationLink']
            ->shouldReceive('fetchSingleUnpublished')
            ->with(m::type(UnpublishedImpoundingQry::class))->times(5)
            ->andReturn($publicationLinkMock);

        $this->repoMap['PublicationLink']
            ->shouldReceive('save')
            ->withAnyArgs()
            ->once()
            ->andReturnNull();

        $this->repoMap['PublicationLink']
            ->shouldReceive('delete')
            ->with(m::type(PublicationLinkEntity::class))
            ->times(4)
            ->andReturnNull();

        $this->mockedSmServices[PublicationGenerator::class]
            ->shouldReceive('createPublication')
            ->once()
            ->withAnyArgs()
            ->andReturn($publicationMock);

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(ResultCmd::class, $result);
    }

    /**
     * Gets a mock publication entity. Assumes canGenerate is always true, as this part is tested on the
     * entity itself
     *
     * @param $publicationId
     * @return m\MockInterface
     */
    private function getPublicationMock(mixed $publicationId): mixed
    {
        $publicationMock = m::mock(PublicationEntity::class);
        $publicationMock->shouldReceive('getId')->withNoArgs()->times(6)->andReturn($publicationId);
        $publicationMock->shouldReceive('canGenerate')->withNoArgs()->andReturn(true);

        return $publicationMock;
    }

    /**
     * Return static list representing all TAs
     * @return array
     */
    private function getAllTrafficAreas(): array
    {
        return [
            0 => m::mock(TrafficAreaEntity::class)->shouldReceive('getId')
                ->withNoArgs()->times(3)->andReturn('B')->getMock(),
            1 => m::mock(TrafficAreaEntity::class)->shouldReceive('getId')
                ->withNoArgs()->times(3)->andReturn('N')->getMock(),
            2 => m::mock(TrafficAreaEntity::class)->shouldReceive('getId')
                ->withNoArgs()->times(4)->andReturn('D')->getMock()
        ];
    }

    public function testHandleCommandForLicenceCaseDecision(): void
    {
        $publicationId = 33;
        $impoundingId = 17;

        $trafficAreaId = 'B';
        $pubTypeId = 'N&P';
        $piId = 44;
        $licenceId = 7;

        $allTrafficAreas = $this->getAllTrafficAreas();
        $caseType = CasesEntity::LICENCE_CASE_TYPE;

        $command = ImpoundingCmd::create(
            [
                'trafficArea' => $trafficAreaId,
                'pubType' => $pubTypeId,
                'pi' => $piId,
                'application' => null,
                'licence' => $licenceId,
            ]
        );

        $caseMock = m::mock(CasesEntity::class);
        $caseMock->expects('getCaseType')->withNoArgs()->andReturn($this->refData[$caseType]);

        $outcomeMock = m::mock(RefData::class);
        $outcomeMock->expects('getDescription')->withNoArgs()->andReturn('Withdrawn');

        $impoundingMock = m::mock(ImpoundingEntity::class);
        $impoundingMock->expects('getCase')->withNoArgs()->andReturn($caseMock);
        $impoundingMock->shouldReceive('getId')->withNoArgs()->times(6)->andReturn($impoundingId);
        $impoundingMock->shouldReceive('getOutcome')->withNoArgs()->twice()->andReturn($outcomeMock);

        $venueMock = m::mock(VenueEntity::class);
        $venueMock->expects('getId')->withNoArgs()->andReturn(1);

        $impoundingMock->shouldReceive('getVenue')->withNoArgs()->once()->andReturn($venueMock);
        $impoundingMock->shouldReceive('getHearingDate')->withNoArgs()->once()->andReturn(null);
        $impoundingMock->expects('getVenueOther')->withNoArgs()->andReturn(null);

        $publicationMock = $this->getPublicationMock($publicationId);
        $publicationLinkMock = m::mock(PublicationLinkEntity::class)->makePartial();

        $this->repoMap['Impounding']->expects('fetchUsingId')->andReturn($impoundingMock);
        $this->repoMap['TrafficArea']->expects('fetchAll')->withNoArgs()->andReturn($allTrafficAreas);

        $this->repoMap['Publication']->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('B', 'A&D')->once()->andReturn($publicationMock)
            ->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('B', 'N&P')->once()->andReturn($publicationMock)
            ->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('N', 'A&D')->once()->andReturn($publicationMock)
            ->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('D', 'A&D')->once()->andReturn($publicationMock)
            ->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('D', 'N&P')->once()->andReturn($publicationMock);

        $this->repoMap['PublicationLink']
            ->shouldReceive('fetchSingleUnpublished')
            ->with(m::on(fn(UnpublishedImpoundingQry $query) => $query instanceof UnpublishedImpoundingQry
                && $query->getPublicationSection() === PublicationSectionEntity::DECISION_SECTION))->times(5)
            ->andReturn($publicationLinkMock);

        $this->repoMap['PublicationLink']
            ->shouldReceive('save')
            ->withAnyArgs()
            ->once()
            ->andReturnNull();

        $this->mockedSmServices[PublicationGenerator::class]
            ->shouldReceive('createPublication')
            ->once()
            ->with(
                'ImpoundingLicenceDecisionPublication',
                m::type(PublicationLinkEntity::class),
                m::on(fn(array $data) => isset($data['outcome']) && $data['outcome'] === 'Withdrawn')
            )
            ->andReturn($publicationMock);

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(ResultCmd::class, $result);
    }
}
