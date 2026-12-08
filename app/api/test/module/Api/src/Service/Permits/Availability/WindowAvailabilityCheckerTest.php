<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\Availability;

use DateTime;
use Dvsa\Olcs\Api\Domain\Repository\IrhpPermitWindow as IrhpPermitWindowRepository;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitType;
use Dvsa\Olcs\Api\Service\Permits\Availability\StockAvailabilityChecker;
use Dvsa\Olcs\Api\Service\Permits\Availability\WindowAvailabilityChecker;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;

/**
 * WindowAvailabilityCheckerTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class WindowAvailabilityCheckerTest extends MockeryTestCase
{
    public WindowAvailabilityChecker $windowAvailabilityChecker;
    private DateTime&m\MockInterface $now;

    private int $irhpPermitStock1Id;

    private int $irhpPermitStock2Id;

    private int $irhpPermitStock3Id;

    private StockAvailabilityChecker&m\MockInterface $stockAvailabilityChecker;

    #[\Override]
    public function setUp(): void
    {
        $this->now = m::mock(DateTime::class);

        $this->irhpPermitStock1Id = 20;
        $this->irhpPermitStock2Id = 40;
        $this->irhpPermitStock3Id = 60;

        $irhpPermitWindow1 = m::mock(IrhpPermitWindow::class);
        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitWindow1->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getId')->withNoArgs()
            ->andReturn($this->irhpPermitStock1Id);

        $irhpPermitWindow2 = m::mock(IrhpPermitWindow::class);
        $irhpPermitStockMock = m::mock(IrhpPermitStock::class);
        $irhpPermitWindow2->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStockMock);
        $irhpPermitStockMock->expects('getId')->withNoArgs()
            ->andReturn($this->irhpPermitStock2Id);

        $irhpPermitWindow3 = m::mock(IrhpPermitWindow::class);
        $irhpPermitStockMock2 = m::mock(IrhpPermitStock::class);
        $irhpPermitWindow3
            ->shouldReceive('getIrhpPermitStock')
            ->withNoArgs()
            ->zeroOrMoreTimes()
            ->andReturn($irhpPermitStockMock2);
        $irhpPermitStockMock2->shouldReceive('getId')->withNoArgs()
            ->andReturn($this->irhpPermitStock3Id);

        $this->stockAvailabilityChecker = m::mock(StockAvailabilityChecker::class);

        $irhpPermitWindows = [
            $irhpPermitWindow1,
            $irhpPermitWindow2,
            $irhpPermitWindow3
        ];

        $irhpPermitWindowRepo = m::mock(IrhpPermitWindowRepository::class);
        $irhpPermitWindowRepo->expects('fetchOpenWindowsByType')
            ->with(IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM, $this->now)
            ->andReturn($irhpPermitWindows);

        $this->windowAvailabilityChecker = new WindowAvailabilityChecker(
            $irhpPermitWindowRepo,
            $this->stockAvailabilityChecker
        );
    }

    public function testHasAvailabilityTrue(): void
    {
        $this->stockAvailabilityChecker->expects('hasAvailability')
            ->with($this->irhpPermitStock1Id)
            ->andReturn(false);
        $this->stockAvailabilityChecker->expects('hasAvailability')
            ->with($this->irhpPermitStock2Id)
            ->andReturn(true);

        $this->assertTrue($this->windowAvailabilityChecker->hasAvailability($this->now));
    }

    public function testAvailabilityFalse(): void
    {
        $this->stockAvailabilityChecker->expects('hasAvailability')
            ->with($this->irhpPermitStock1Id)
            ->andReturn(false);
        $this->stockAvailabilityChecker->expects('hasAvailability')
            ->with($this->irhpPermitStock2Id)
            ->andReturn(false);
        $this->stockAvailabilityChecker->expects('hasAvailability')
            ->with($this->irhpPermitStock3Id)
            ->andReturn(false);

        $this->assertFalse($this->windowAvailabilityChecker->hasAvailability($this->now));
    }
}
