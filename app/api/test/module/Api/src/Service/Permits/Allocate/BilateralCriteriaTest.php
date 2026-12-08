<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\Allocate;

use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitRange;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Service\Permits\Allocate\BilateralCriteria;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * BilateralCriteriaTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class BilateralCriteriaTest extends MockeryTestCase
{
    #[\PHPUnit\Framework\Attributes\DataProvider('dpMatches')]
    public function testMatches(
        mixed $rangeCabotage,
        mixed $rangeJourneyId,
        mixed $criteriaStandardOrCabotage,
        mixed $criteriaJourneyId,
        mixed $expected
    ): void {
        $irhpPermitRange = m::mock(IrhpPermitRange::class);
        $irhpPermitRange->expects('getCabotage')
            ->withNoArgs()
            ->andReturn($rangeCabotage);
        $journey = m::mock(RefData::class);
        $irhpPermitRange->shouldReceive('getJourney')->withNoArgs()->zeroOrMoreTimes()->andReturn($journey);
        $journey->shouldReceive('getId')
            ->withNoArgs()
            ->andReturn($rangeJourneyId);

        $bilateralCriteria = new BilateralCriteria($criteriaStandardOrCabotage, $criteriaJourneyId);

        $this->assertSame(
            $expected,
            $bilateralCriteria->matches($irhpPermitRange)
        );
    }

    public static function dpMatches(): \Iterator
    {
        yield [
            false,
            RefData::JOURNEY_SINGLE,
            IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
            RefData::JOURNEY_SINGLE,
            true,
        ];
        yield [
            false,
            RefData::JOURNEY_SINGLE,
            IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
            RefData::JOURNEY_MULTIPLE,
            false,
        ];
        yield [
            false,
            RefData::JOURNEY_SINGLE,
            IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED,
            RefData::JOURNEY_SINGLE,
            false,
        ];
        yield [
            false,
            RefData::JOURNEY_SINGLE,
            IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED,
            RefData::JOURNEY_MULTIPLE,
            false,
        ];
        yield [
            false,
            RefData::JOURNEY_MULTIPLE,
            IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
            RefData::JOURNEY_SINGLE,
            false,
        ];
        yield [
            false,
            RefData::JOURNEY_MULTIPLE,
            IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
            RefData::JOURNEY_MULTIPLE,
            true,
        ];
        yield [
            false,
            RefData::JOURNEY_MULTIPLE,
            IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED,
            RefData::JOURNEY_SINGLE,
            false,
        ];
        yield [
            false,
            RefData::JOURNEY_MULTIPLE,
            IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED,
            RefData::JOURNEY_MULTIPLE,
            false,
        ];
        yield [
            true,
            RefData::JOURNEY_SINGLE,
            IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
            RefData::JOURNEY_SINGLE,
            false,
        ];
        yield [
            true,
            RefData::JOURNEY_SINGLE,
            IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
            RefData::JOURNEY_MULTIPLE,
            false,
        ];
        yield [
            true,
            RefData::JOURNEY_SINGLE,
            IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED,
            RefData::JOURNEY_SINGLE,
            true,
        ];
        yield [
            true,
            RefData::JOURNEY_SINGLE,
            IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED,
            RefData::JOURNEY_MULTIPLE,
            false,
        ];
        yield [
            true,
            RefData::JOURNEY_MULTIPLE,
            IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
            RefData::JOURNEY_SINGLE,
            false,
        ];
        yield [
            true,
            RefData::JOURNEY_MULTIPLE,
            IrhpPermitApplication::BILATERAL_STANDARD_REQUIRED,
            RefData::JOURNEY_MULTIPLE,
            false,
        ];
        yield [
            true,
            RefData::JOURNEY_MULTIPLE,
            IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED,
            RefData::JOURNEY_SINGLE,
            false,
        ];
        yield [
            true,
            RefData::JOURNEY_MULTIPLE,
            IrhpPermitApplication::BILATERAL_CABOTAGE_REQUIRED,
            RefData::JOURNEY_MULTIPLE,
            true,
        ];
    }
}
