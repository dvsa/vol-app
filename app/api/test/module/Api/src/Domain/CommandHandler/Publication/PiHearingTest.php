<?php

declare(strict_types=1);

/**
 * PiHearingTest
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Publication;

use Mockery as m;
use Dvsa\Olcs\Api\Domain\CommandHandler\Publication\PiHearing;
use Dvsa\Olcs\Api\Domain\Repository\Publication as PublicationRepo;
use Dvsa\Olcs\Api\Domain\Repository\PublicationLink as PublicationLinkRepo;
use Dvsa\Olcs\Api\Domain\Repository\PiHearing as PiHearingRepo;
use Dvsa\Olcs\Api\Domain\Repository\TrafficArea as TrafficAreaRepo;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Command\Publication\PiHearing as PiHearingCmd;
use Dvsa\Olcs\Api\Domain\Command\Publication\PiDecision as PiDecisionCmd;
use Dvsa\Olcs\Api\Entity\Pi\PiHearing as PiHearingEntity;
use Dvsa\Olcs\Api\Entity\Pi\Pi as PiEntity;
use Dvsa\Olcs\Api\Entity\Cases\Cases as CasesEntity;
use Dvsa\Olcs\Api\Entity\Licence\Licence as LicenceEntity;
use Dvsa\Olcs\Api\Entity\Tm\TransportManager as TransportManagerEntity;
use Dvsa\Olcs\Api\Entity\TrafficArea\TrafficArea as TrafficAreaEntity;
use Dvsa\Olcs\Api\Entity\Publication\PublicationSection as PublicationSectionEntity;
use Dvsa\Olcs\Api\Entity\Publication\Publication as PublicationEntity;
use Dvsa\Olcs\Api\Entity\Publication\PublicationLink as PublicationLinkEntity;
use Dvsa\Olcs\Api\Service\Publication\PublicationGenerator;
use Dvsa\Olcs\Api\Domain\Command\Result as ResultCmd;
use Dvsa\Olcs\Api\Domain\Query\Bookmark\UnpublishedPi as UnpublishedPiQry;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Venue;

/**
 * PiHearingTest
 */
final class PiHearingTest extends AbstractCommandHandlerTestCase
{
    //variables to hold traffic area entity references
    private TrafficAreaEntity&m\MockInterface $ta1;
    private TrafficAreaEntity&m\MockInterface $ta2;
    private TrafficAreaEntity&m\MockInterface $ta3;

    //traffic area id values
    private string $trafficArea = 'M';
    private string $trafficArea2 = 'N'; //NI
    private string $trafficArea3 = 'D';

    public function setUp(): void
    {
        $this->sut = new PiHearing();
        $this->mockRepo('Publication', PublicationRepo::class);
        $this->mockRepo('PublicationLink', PublicationLinkRepo::class);
        $this->mockRepo('PiHearing', PiHearingRepo::class);
        $this->mockRepo('TrafficArea', TrafficAreaRepo::class);

        $this->mockedSmServices = [
            PublicationGenerator::class => m::mock(PublicationGenerator::class)
        ];

        parent::setUp();
    }

    #[\Override]
    protected function initReferences(): void
    {
        $this->ta1 = m::mock(TrafficAreaEntity::class);
        $this->ta1->shouldReceive('getId')->withNoArgs()->andReturn($this->trafficArea);

        $this->ta2 = m::mock(TrafficAreaEntity::class);
        $this->ta2->shouldReceive('getId')->withNoArgs()->andReturn($this->trafficArea2);

        $this->ta3 = m::mock(TrafficAreaEntity::class);
        $this->ta3->shouldReceive('getId')->withNoArgs()->andReturn($this->trafficArea3);

        $this->references = [
            TrafficAreaEntity::class => [
                $this->trafficArea => $this->ta1,
                $this->trafficArea2 => $this->ta2,
                $this->trafficArea3 => $this->ta3
            ],
            PublicationSectionEntity::class => [
                PublicationSectionEntity::TM_HEARING_SECTION => m::mock(PublicationSectionEntity::class),
                PublicationSectionEntity::TM_DECISION_SECTION => m::mock(PublicationSectionEntity::class),
                PublicationSectionEntity::HEARING_SECTION => m::mock(PublicationSectionEntity::class),
                PublicationSectionEntity::DECISION_SECTION => m::mock(PublicationSectionEntity::class)
            ]
        ];

        parent::initReferences();
    }

    /**
     * testHandleCommand
     *
     * @param string $cmdClass
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('handleTmHearingProvider')]
    public function testHandleNonTmHearing(mixed $cmdClass, mixed $caseType): void
    {
        $id = 99;
        $isTm = false;
        $text2 = 'text2';
        $licType = LicenceEntity::LICENCE_CATEGORY_GOODS_VEHICLE;
        $trafficArea = 'M';
        $publicationId = 33;
        $pi = 44;
        $venueId = 55;
        $venueOther = 'pi venue other';
        $hearingDate = \DateTime::createFromFormat('Y-m-d', '2014-03-05');

        $command = $cmdClass::Create(
            [
                'id' => $id,
                'text2' => $text2
            ]
        );

        $publicationLinkMock = m::mock(PublicationLinkEntity::class)->makePartial();

        $this->mockedSmServices[PublicationGenerator::class]
            ->expects('createPublication')
            ->andReturn($publicationLinkMock);

        $publicationMock = $this->getPublicationMock($publicationId);

        $mockTa = m::mock(TrafficAreaEntity::class);
        $mockTa->expects('getId')->withNoArgs()->andReturn($trafficArea);

        $licenceMock = m::mock(LicenceEntity::class);
        $licenceMock->expects('getTrafficArea')->withNoArgs()->andReturn($mockTa);
        $goodsOrPsv = m::mock(RefData::class);
        $licenceMock->shouldReceive('getGoodsOrPsv')->withNoArgs()->zeroOrMoreTimes()->andReturn($goodsOrPsv);
        $goodsOrPsv->shouldReceive('getId')->withNoArgs()->andReturn($licType);

        $casesMock = m::mock(CasesEntity::class);
        $casesMock->expects('isTm')->withNoArgs()->andReturn($isTm);
        $casesMock->expects('getLicence')->withNoArgs()->andReturn($licenceMock);
        $application = m::mock(Application::class);
        $casesMock->shouldReceive('getApplication')->withNoArgs()->zeroOrMoreTimes()->andReturn($application);
        $goodsOrPsvMock = m::mock();
        $application->shouldReceive('getGoodsOrPsv')->withNoArgs()->zeroOrMoreTimes()->andReturn($goodsOrPsvMock);
        $goodsOrPsvMock->shouldReceive('getId')->withNoArgs()->andReturn($licType);
        $caseTypeMock = m::mock(RefData::class);
        $casesMock->expects('getCaseType')->withNoArgs()->andReturn($caseTypeMock);
        $caseTypeMock->expects('getId')->withNoArgs()->andReturn($caseType);

        $piMock = m::mock(PiEntity::class);
        $piMock->expects('getCase')->withNoArgs()->andReturn($casesMock);
        $piMock->expects('getId')->withNoArgs()->andReturn($pi);

        $piHearingMock = m::mock(PiHearingEntity::class);
        $piHearingMock->expects('getPi')->withNoArgs()->andReturn($piMock);
        $venue = m::mock(Venue::class);
        $piHearingMock->expects('getVenue')->withNoArgs()->andReturn($venue);
        $venue->expects('getId')->withNoArgs()->andReturn($venueId);
        $piHearingMock->expects('getVenueOther')->withNoArgs()->andReturn($venueOther);
        $piHearingMock->expects('getHearingDate')->withNoArgs()->andReturn($hearingDate);
        $piHearingMock->expects('getId')->withNoArgs()->andReturn($id);

        $this->repoMap['PiHearing']->expects('fetchUsingId')->andReturn($piHearingMock);

        $this->repoMap['Publication']->expects('fetchLatestForTrafficAreaAndType')->with('M', 'A&D')
            ->andReturn($publicationMock);

        $this->repoMap['PublicationLink']->expects('fetchSingleUnpublished')
            ->andReturn($publicationLinkMock)
            ->shouldReceive('save')
            ->with(m::type(PublicationLinkEntity::class))->once()->andReturnNull();

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(ResultCmd::class, $result);
    }

    /**
     * @param $cmdClass
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('commandProvider')]
    public function testHandleTmHearingCreate(mixed $cmdClass): void
    {
        $id = 99;
        $isTm = true;
        $text2 = 'text2';
        $publishTrafficAreas = ['M', 'N'];
        $pubTypes = ['All'];
        $publicationId = 33;
        $pi = 44;
        $venueId = 55;
        $venueOther = 'pi venue other';
        $hearingDate = \DateTime::createFromFormat('Y-m-d', '2014-03-05');

        $allTrafficAreas = [
            0 => $this->ta1,
            1 => $this->ta2,
            2 => $this->ta3
        ];

        $command = $cmdClass::Create(
            [
                'id' => $id,
                'trafficAreas' => $publishTrafficAreas,
                'pubType' => $pubTypes,
                'text2' => $text2
            ]
        );

        $publicationLinkMock = m::mock(PublicationLinkEntity::class)->makePartial();

        $this->mockedSmServices[PublicationGenerator::class]
            ->shouldReceive('createPublication')->times(3)
            ->andReturn($publicationLinkMock);

        $publicationMock = $this->getPublicationMock($publicationId);

        $transportManagerMock = m::mock(TransportManagerEntity::class);

        $casesMock = m::mock(CasesEntity::class);
        $casesMock->expects('isTm')->withNoArgs()->andReturn($isTm);
        $casesMock->expects('getTransportManager')->withNoArgs()->andReturn($transportManagerMock);

        $piMock = m::mock(PiEntity::class);
        $piMock->expects('getCase')->withNoArgs()->andReturn($casesMock);
        $piMock->shouldReceive('getId')->withNoArgs()->times(5)->andReturn($pi);

        $piHearingMock = m::mock(PiHearingEntity::class);
        $piHearingMock->expects('getPi')->withNoArgs()->andReturn($piMock);
        $venue = m::mock(Venue::class);
        $piHearingMock->shouldReceive('getVenue')->withNoArgs()->times(3)->andReturn($venue);
        $venue->shouldReceive('getId')->withNoArgs()->times(3)->andReturn($venueId);
        $piHearingMock->shouldReceive('getVenueOther')->withNoArgs()->times(3)->andReturn($venueOther);
        $piHearingMock->shouldReceive('getHearingDate')->withNoArgs()->times(3)->andReturn($hearingDate);
        $piHearingMock->shouldReceive('getId')->withNoArgs()->times(3)->andReturn($id);

        $this->repoMap['TrafficArea']->expects('fetchAll')->withNoArgs()->andReturn($allTrafficAreas);

        $this->repoMap['PiHearing']->expects('fetchUsingId')->andReturn($piHearingMock);

        $this->repoMap['Publication']->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('M', 'A&D')
            ->once()
            ->andReturn($publicationMock)
            ->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('M', 'N&P')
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
            ->with(m::type(UnpublishedPiQry::class))->times(5)
            ->andReturn($publicationLinkMock)
            ->shouldReceive('save')
            ->with(m::type(PublicationLinkEntity::class))->times(3)->andReturnNull();

        $result = $this->sut->handleCommand($command);

        $this->assertInstanceOf(ResultCmd::class, $result);
    }

    /**
     * @param $cmdClass
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('commandProvider')]
    public function testHandleTmHearingDelete(mixed $cmdClass): void
    {
        $id = 99;
        $isTm = true;
        $text2 = 'text2';
        $publishTrafficAreas = ['all'];
        $pubTypes = ['N&P'];
        $publicationId = 33;
        $pi = 44;
        $venueId = 55;
        $venueOther = 'pi venue other';
        $hearingDate = \DateTime::createFromFormat('Y-m-d', '2014-03-05');

        $allTrafficAreas = [
            0 => $this->ta2
        ];

        $command = $cmdClass::Create(
            [
                'id' => $id,
                'trafficAreas' => $publishTrafficAreas,
                'pubType' => $pubTypes,
                'text2' => $text2
            ]
        );

        $publicationLinkMock = m::mock(PublicationLinkEntity::class)->makePartial();
        $publicationLinkMock->expects('getId')->withNoArgs()->andReturn(1);
        $policeDatas = m::mock();
        $publicationLinkMock->expects('getPoliceDatas')->withNoArgs()->andReturn($policeDatas);
        $policeDatas->shouldReceive('clear')->withNoArgs()->once()->andReturnSelf();

        $publicationMock = $this->getPublicationMock($publicationId);

        $transportManagerMock = m::mock(TransportManagerEntity::class);

        $casesMock = m::mock(CasesEntity::class);
        $casesMock->expects('isTm')->withNoArgs()->andReturn($isTm);
        $casesMock->expects('getTransportManager')->withNoArgs()->andReturn($transportManagerMock);

        $piMock = m::mock(PiEntity::class);
        $piMock->expects('getCase')->withNoArgs()->andReturn($casesMock);
        $piMock->expects('getId')->withNoArgs()->andReturn($pi);

        $piHearingMock = m::mock(PiHearingEntity::class);
        $piHearingMock->expects('getPi')->withNoArgs()->andReturn($piMock);

        $this->repoMap['TrafficArea']->expects('fetchAll')->withNoArgs()->andReturn($allTrafficAreas);

        $this->repoMap['PiHearing']->expects('fetchUsingId')->andReturn($piHearingMock);

        $this->repoMap['Publication']->shouldReceive('fetchLatestForTrafficAreaAndType')
            ->with('N', 'A&D')
            ->once()
            ->andReturn($publicationMock);

        $this->repoMap['PublicationLink']
            ->expects('fetchSingleUnpublished')
            ->with(m::type(UnpublishedPiQry::class))
            ->andReturn($publicationLinkMock)
            ->shouldReceive('delete')
            ->with(m::type(PublicationLinkEntity::class))->once()->andReturnNull();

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
        $publicationMock->shouldReceive('getId')->withNoArgs()->andReturn($publicationId);
        $publicationMock->shouldReceive('canGenerate')->withNoArgs()->andReturn(true);

        return $publicationMock;
    }

    /**
     * @return \Iterator<(int | string), mixed>
     */
    public static function commandProvider(): \Iterator
    {
        yield [PiHearingCmd::class];
        yield [PiDecisionCmd::class];
    }

    /**
     * @return \Iterator<(int | string), mixed>
     */
    public static function handleTmHearingProvider(): \Iterator
    {
        yield [PiHearingCmd::class, CasesEntity::APP_CASE_TYPE];
        yield [PiDecisionCmd::class, CasesEntity::LICENCE_CASE_TYPE];
    }
}
