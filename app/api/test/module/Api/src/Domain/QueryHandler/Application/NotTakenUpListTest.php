<?php

declare(strict_types=1);

/**
 * NotTakenUpList Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Application;

use Dvsa\Olcs\Api\Domain\QueryHandler\Application\NotTakenUpList;
use Dvsa\Olcs\Api\Domain\Repository\Application as ApplicationRepo;
use Dvsa\Olcs\Api\Domain\Repository\TrafficArea as TrafficAreaRepo;
use Dvsa\Olcs\Api\Domain\Repository\PublicHoliday as PublicHolidayRepo;
use Dvsa\Olcs\Api\Domain\Query\Application\NotTakenUpList as Qry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\Util\DateTime\DateTime;
use Dvsa\Olcs\Api\Entity\TrafficArea\TrafficArea as TrafficAreaEntity;
use Mockery as m;
use Olcs\Logging\Log\Logger;
use Dvsa\Olcs\Api\Entity\Application\Application;

/**
 * NotTakenUpList Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class NotTakenUpListTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        Logger::setLogger(new \Psr\Log\NullLogger());

        $this->sut = new NotTakenUpList();
        $this->mockRepo('Application', ApplicationRepo::class);
        $this->mockRepo('TrafficArea', TrafficAreaRepo::class);
        $this->mockRepo('PublicHoliday', PublicHolidayRepo::class);

        $this->mockedSmServices = [
            'FeesHelperService' => m::mock(),
            'SectionAccessService' => m::mock(),
        ];

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $trafficAreaId = 1;
        // Date is passed as a 'Y-m-d' string, matching the CLI caller (ProcessNtuCommand).
        $query = Qry::create(['date' => '2015-01-01']);

        $mockTrafficArea = m::mock(TrafficAreaEntity::class)
            ->shouldReceive('getId')->withNoArgs()
            ->andReturn($trafficAreaId)
            ->once()
            ->getMock();

        $this->repoMap['TrafficArea']
            ->shouldReceive('fetchAll')->withNoArgs()
            ->andReturn([$mockTrafficArea])
            ->once();

        $mockApplication = m::mock(Application::class)
            ->expects('getLicence')->withNoArgs()
            ->andReturn(
                m::mock()
                ->shouldReceive('getTrafficArea')->withNoArgs()
                ->andReturn(
                    m::mock()
                    ->shouldReceive('getId')->withNoArgs()
                    ->andReturn($trafficAreaId)
                    ->once()
                    ->getMock()
                )
                ->once()
                ->getMock()
            )
            ->shouldReceive('getGrantedDate')->withNoArgs()
            ->andReturn('2014-12-01')
            ->once()
            ->shouldReceive('serialize')->with([])
            ->once()
            ->andReturn(['id' => 999])
            ->getMock();

        $this->repoMap['Application']
            ->shouldReceive('fetchForNtu')->withNoArgs()
            ->andReturn([$mockApplication])
            ->once();

        $this->repoMap['PublicHoliday']
            ->shouldReceive('fetchBetweenByTa')
            ->with(m::type(DateTime::class), m::type(DateTime::class), $mockTrafficArea)->twice()
            ->andReturn([['publicHolidayDate' => '2014-12-25']]);

        $result = $this->sut->handleQuery($query);

        $this->assertSame(1, $result['count']);
        $this->assertSame(999, $result['result'][0]['id']);
    }
}
