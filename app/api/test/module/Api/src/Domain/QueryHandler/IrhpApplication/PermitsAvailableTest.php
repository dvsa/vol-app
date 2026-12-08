<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\IrhpApplication;

use Dvsa\Olcs\Api\Domain\QueryHandler\IrhpApplication\PermitsAvailable;
use Dvsa\Olcs\Api\Domain\Repository\IrhpApplication as IrhpApplicationRepo;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;
use Dvsa\Olcs\Api\Service\Permits\Availability\StockAvailabilityChecker;
use Dvsa\Olcs\Transfer\Query\IrhpApplication\PermitsAvailable as PermitsAvailableQry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitType;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;

final class PermitsAvailableTest extends QueryHandlerTestCase
{
    private IrhpApplication&m\MockInterface $irhpApplication;

    private $query;

    public function setUp(): void
    {
        $this->sut = new PermitsAvailable();

        $this->mockRepo('IrhpApplication', IrhpApplicationRepo::class);

        $this->mockedSmServices = [
            'PermitsAvailabilityStockAvailabilityChecker' => m::mock(StockAvailabilityChecker::class),
        ];

        $this->irhpApplication = m::mock(IrhpApplication::class);

        $this->query = PermitsAvailableQry::create(['id' => 47]);

        $this->repoMap['IrhpApplication']->expects('fetchUsingId')
            ->with($this->query)
            ->andReturn($this->irhpApplication);

        parent::setUp();
    }

    public function testReturnTrueWhenWindowOpenAndHasAvailability(): void
    {
        $irhpPermitStockId = 47;

        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitWindow->expects('isActive')
            ->withNoArgs()
            ->andReturn(true);
        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getId')->withNoArgs()
            ->andReturn($irhpPermitStockId);

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $this->irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('isEcmtShortTerm')
            ->withNoArgs()
            ->andReturn(true);
        $firstIrhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $this->irhpApplication
            ->expects('getFirstIrhpPermitApplication')
            ->withNoArgs()
            ->andReturn($firstIrhpPermitApplication);
        $firstIrhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()
            ->andReturn($irhpPermitWindow);

        $this->mockedSmServices['PermitsAvailabilityStockAvailabilityChecker']->expects('hasAvailability')
            ->with($irhpPermitStockId)
            ->andReturn(true);

        $this->assertSame(
            ['permitsAvailable' => true],
            $this->sut->handleQuery($this->query)
        );
    }

    public function testReturnFalseWhenWindowOpenButNoAvailability(): void
    {
        $irhpPermitStockId = 47;

        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitWindow->expects('isActive')
            ->withNoArgs()
            ->andReturn(true);
        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getId')->withNoArgs()
            ->andReturn($irhpPermitStockId);

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $this->irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('isEcmtShortTerm')
            ->withNoArgs()
            ->andReturn(true);
        $firstIrhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $this->irhpApplication
            ->expects('getFirstIrhpPermitApplication')
            ->withNoArgs()
            ->andReturn($firstIrhpPermitApplication);
        $firstIrhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()
            ->andReturn($irhpPermitWindow);

        $this->mockedSmServices['PermitsAvailabilityStockAvailabilityChecker']->expects('hasAvailability')
            ->with($irhpPermitStockId)
            ->andReturn(false);

        $this->assertSame(
            ['permitsAvailable' => false],
            $this->sut->handleQuery($this->query)
        );
    }

    public function testReturnFalseWhenWindowClosed(): void
    {
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitWindow->expects('isActive')
            ->withNoArgs()
            ->andReturn(false);

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $this->irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('isEcmtShortTerm')
            ->withNoArgs()
            ->andReturn(true);
        $firstIrhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $this->irhpApplication
            ->expects('getFirstIrhpPermitApplication')
            ->withNoArgs()
            ->andReturn($firstIrhpPermitApplication);
        $firstIrhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()
            ->andReturn($irhpPermitWindow);

        $this->assertSame(
            ['permitsAvailable' => false],
            $this->sut->handleQuery($this->query)
        );
    }

    public function testReturnTrueWhenNotShortTerm(): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $this->irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('isEcmtShortTerm')
            ->withNoArgs()
            ->andReturn(false);

        $this->assertSame(
            ['permitsAvailable' => true],
            $this->sut->handleQuery($this->query)
        );
    }
}
