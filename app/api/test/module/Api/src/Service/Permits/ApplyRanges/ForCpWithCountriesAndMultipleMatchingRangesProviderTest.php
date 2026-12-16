<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\ApplyRanges;

use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitRange;
use Dvsa\Olcs\Api\Service\Permits\ApplyRanges\ForCpWithCountriesAndMultipleMatchingRangesProvider;
use Dvsa\Olcs\Api\Service\Permits\ApplyRanges\HighestAvailabilityRangeSelector;
use Dvsa\Olcs\Api\Service\Permits\ApplyRanges\WithFewestNonRequestedCountriesProvider;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * ForCpWithCountriesAndMultipleMatchingRangesProviderTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class ForCpWithCountriesAndMultipleMatchingRangesProviderTest extends MockeryTestCase
{
    private array $range1;

    private array $range2;

    private array $ranges;

    private array $applicationCountryIds;

    private Result $result;

    private WithFewestNonRequestedCountriesProvider&m\MockInterface $withFewestNonRequestedCountriesProvider;

    private HighestAvailabilityRangeSelector&m\MockInterface $highestAvailabilityRangeSelector;

    private ForCpWithCountriesAndMultipleMatchingRangesProvider $rangesProvider;

    #[\Override]
    public function setUp(): void
    {
        $rangeEntity1Id = 47;
        $rangeEntity1 = m::mock(IrhpPermitRange::class);
        $rangeEntity1->expects('getId')->withNoArgs()
            ->andReturn($rangeEntity1Id);

        $rangeEntity2Id = 49;
        $rangeEntity2 = m::mock(IrhpPermitRange::class);
        $rangeEntity2->shouldReceive('getId')->withNoArgs()
            ->andReturn($rangeEntity2Id);

        $rangeEntity3Id = 55;
        $rangeEntity3 = m::mock(IrhpPermitRange::class);
        $rangeEntity3->expects('getId')->withNoArgs()
            ->andReturn($rangeEntity3Id);

        $this->range1 = [
            'entity' => $rangeEntity1,
            'countryIds' => ['RU', 'IT']
        ];

        $this->range2 = [
            'entity' => $rangeEntity2,
            'countryIds' => ['AT', 'GR']
        ];

        $range3 = [
            'entity' => $rangeEntity3,
            'countryIds' => ['GR', 'AT']
        ];

        $this->ranges = [$this->range1, $this->range2, $range3];

        $this->applicationCountryIds = ['AT', 'RU'];

        $this->result = new Result();

        $this->withFewestNonRequestedCountriesProvider = m::mock(WithFewestNonRequestedCountriesProvider::class);

        $this->highestAvailabilityRangeSelector = m::mock(HighestAvailabilityRangeSelector::class);

        $this->rangesProvider = new ForCpWithCountriesAndMultipleMatchingRangesProvider(
            $this->withFewestNonRequestedCountriesProvider,
            $this->highestAvailabilityRangeSelector
        );
    }

    public function testSelectRange(): void
    {
        $matchingRanges = [$this->range2];

        $this->withFewestNonRequestedCountriesProvider->expects('getRanges')
            ->with($this->applicationCountryIds, $this->ranges)
            ->andReturn($matchingRanges);

        $this->assertSame(
            $this->range2,
            $this->rangesProvider->selectRange($this->result, $this->ranges, $this->applicationCountryIds)
        );

        $this->assertSame(
            [
                '    - more than one range found with most matching countries:',
                '      - range with id 47 and countries RU, IT',
                '      - range with id 49 and countries AT, GR',
                '      - range with id 55 and countries GR, AT',
                '    - range 49 with countries AT, GR has the fewest non-requested countries'
            ],
            $this->result->getMessages()
        );
    }

    public function testSelectRangeMultipleMatchingRanges(): void
    {
        $matchingRanges = [$this->range1, $this->range2];

        $this->withFewestNonRequestedCountriesProvider->expects('getRanges')
            ->with($this->applicationCountryIds, $this->ranges)
            ->andReturn($matchingRanges);

        $this->highestAvailabilityRangeSelector->expects('getRange')
            ->with($this->result, $matchingRanges)
            ->andReturn($this->range1);

        $this->assertSame(
            $this->range1,
            $this->rangesProvider->selectRange($this->result, $this->ranges, $this->applicationCountryIds)
        );

        $this->assertSame(
            [
                '    - more than one range found with most matching countries:',
                '      - range with id 47 and countries RU, IT',
                '      - range with id 49 and countries AT, GR',
                '      - range with id 55 and countries GR, AT',
                '    - multiple ranges have the fewest non-requested countries'
            ],
            $this->result->getMessages()
        );
    }
}
