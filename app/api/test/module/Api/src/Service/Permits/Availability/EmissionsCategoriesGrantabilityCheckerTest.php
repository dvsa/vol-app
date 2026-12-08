<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\Availability;

use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Service\Permits\Availability\EmissionsCategoriesGrantabilityChecker;
use Dvsa\Olcs\Api\Service\Permits\Availability\EmissionsCategoryAvailabilityCounter;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;

/**
 * EmissionsCategoriesGrantabilityCheckerTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class EmissionsCategoriesGrantabilityCheckerTest extends MockeryTestCase
{
    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsGrantable')]
    public function testIsGrantable(mixed $requiredEuro5, mixed $availableEuro5, mixed $requiredEuro6, mixed $availableEuro6, mixed $isGrantable): void
    {
        $irhpPermitStockId = 57;

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getId')->withNoArgs()
            ->andReturn($irhpPermitStockId);
        $irhpPermitApplication->expects('getRequiredEuro5')->withNoArgs()
            ->andReturn($requiredEuro5);
        $irhpPermitApplication->shouldReceive('getRequiredEuro6')->withNoArgs()
            ->andReturn($requiredEuro6);

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpApplication->expects('getFirstIrhpPermitApplication')->withNoArgs()
            ->andReturn($irhpPermitApplication);

        $emissionsCategoryAvailabilityCounter = m::mock(EmissionsCategoryAvailabilityCounter::class);
        $emissionsCategoryAvailabilityCounter->expects('getCount')
            ->with($irhpPermitStockId, RefData::EMISSIONS_CATEGORY_EURO5_REF)
            ->andReturn($availableEuro5);
        $emissionsCategoryAvailabilityCounter->shouldReceive('getCount')
            ->with($irhpPermitStockId, RefData::EMISSIONS_CATEGORY_EURO6_REF)
            ->andReturn($availableEuro6);

        $emissionsCategoriesGrantabilityChecker = new EmissionsCategoriesGrantabilityChecker(
            $emissionsCategoryAvailabilityCounter
        );

        $this->assertSame(
            $isGrantable,
            $emissionsCategoriesGrantabilityChecker->isGrantable($irhpApplication)
        );
    }

    public static function dpTestIsGrantable(): \Iterator
    {
        yield [5, 5, 5, 5, true];
        yield [6, 5, 5, 5, false];
        yield [5, 5, 6, 5, false];
        yield [6, 5, 6, 5, false];
        yield [5, 6, 5, 5, true];
        yield [5, 5, 5, 6, true];
        yield [5, 6, 5, 6, true];
        yield [5, 6, 6, 5, false];
    }
}
