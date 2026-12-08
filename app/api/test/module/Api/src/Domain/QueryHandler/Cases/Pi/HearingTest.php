<?php

declare(strict_types=1);

/**
 * Hearing Test
 *
 * @author Ian Lindsay <ian@hemera-business-services.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Cases\Pi;

use Dvsa\Olcs\Api\Domain\QueryHandler\BundleSerializableInterface;
use Dvsa\Olcs\Api\Domain\QueryHandler\Cases\Pi\Hearing;
use Dvsa\Olcs\Api\Domain\QueryHandler\Result;
use Dvsa\Olcs\Api\Domain\Repository\PiHearing as PiHearingRepo;
use Dvsa\Olcs\Api\Entity\Pi\Pi as PiEntity;
use Dvsa\Olcs\Transfer\Query\Cases\Pi\Hearing as Qry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Cases\Cases;

/**
 * Hearing Test
 *
 * @author Ian Lindsay <ian@hemera-business-services.co.uk>
 */
final class HearingTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new Hearing();
        $this->mockRepo('PiHearing', PiHearingRepo::class);
        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $isTm = true;
        $agreedDate = '2015-12-25 00:00:00';
        $slaTargetDate = new \DateTime('2015-12-25 00:00:00');

        $query = Qry::create(['id' => 1]);

        $mockPi = m::mock(PiEntity::class);
        $case = m::mock(Cases::class);
        $mockPi->expects('getCase')->withNoArgs()->andReturn($case);
        $case->expects('isTm')->withNoArgs()->andReturn($isTm);
        $mockPi->shouldReceive('flattenSlaTargetDates')
            ->withNoArgs()->once()->andReturn(['slaTarget' => $slaTargetDate]);

        $mockResult = m::mock(BundleSerializableInterface::class);
        $mockResult->shouldAllowMockingMethod('getPi')->shouldReceive('getPi')->withNoArgs()->twice()->andReturn($mockPi);

        $this->repoMap['PiHearing']->expects('fetchUsingId')
            ->with($query)
            ->andReturn($mockResult);

        $result = $this->sut->handleQuery($query);
        $this->assertInstanceOf(Result::class, $result);
    }
}
