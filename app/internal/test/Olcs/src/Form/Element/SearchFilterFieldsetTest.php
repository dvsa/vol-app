<?php

declare(strict_types=1);

/**
 * SearchFilterFieldset Test
 *
 * @author Valtech <uk@valtech.co.uk>
 */

namespace OlcsTest\Form\Element;

use Olcs\Form\Element\SearchFilterFieldset;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;

/**
 * SearchFilterFieldset Test
 *
 * @author Valtech <uk@valtech.co.uk>
 */
final class SearchFilterFieldsetTest extends TestCase
{
    public function testSearchAwareTraitByProxy(): void
    {
        $service = m::mock(\Common\Service\Data\Search\Search::class);

        $sut = new SearchFilterFieldset();

        $this->assertSame($service, $sut->setSearchService($service)->getSearchService());
    }

    public function initTest(): void
    {
        $filter = m::mock(\stdClass::class);
        $filter->shouldReceive('getKey')->twice()->andReturn('Key');
        $filter->shouldReceive('getTitle')->twice()->andReturn('Title');
        $filters = [$filter, $filter];

        $service = m::mock(\Common\Service\Data\Search\Search::class);
        $service->shouldReceive('getFilters')->withNoArgs()->andReturn($filters);

        $sut = new SearchFilterFieldset();

        $this->assertCount($sut->count(), 2);
    }
}
