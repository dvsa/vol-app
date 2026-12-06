<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Permits;

use Dvsa\Olcs\Api\Domain\QueryHandler\Permits\AvailableYears;
use Dvsa\Olcs\Api\Domain\Repository\IrhpPermitWindow as IrhpPermitWindowRepo;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitType;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;
use Dvsa\Olcs\Api\Service\Permits\Availability\StockAvailabilityChecker;
use Dvsa\Olcs\Transfer\Query\Permits\AvailableYears as AvailableYearsQuery;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use DateTime;

final class AvailableYearsTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new AvailableYears();
        $this->mockRepo('IrhpPermitWindow', IrhpPermitWindowRepo::class);

        $this->mockedSmServices = [
            'PermitsAvailabilityStockAvailabilityChecker' => m::mock(StockAvailabilityChecker::class)
        ];

        parent::setUp();
    }

    public function testHandleQueryEcmtShortTerm(): void
    {
        $ips1Id = 20;
        $ips2Id = 40;
        $ips3Id = 60;

        $ips1 = m::mock(IrhpPermitStock::class);
        $ips1->expects('getId')->withNoArgs()
            ->andReturn($ips1Id);
        $ips1->expects('getValidityYear')->withNoArgs()
            ->andReturn(3030);

        $ips2 = m::mock(IrhpPermitStock::class);
        $ips2->expects('getId')->withNoArgs()
            ->andReturn($ips2Id);
        $ips2->expects('getValidityYear')->withNoArgs()
            ->andReturn(3031);

        $ips3 = m::mock(IrhpPermitStock::class);
        $ips3->expects('getId')->withNoArgs()
            ->andReturn($ips3Id);

        $ipw1 = m::mock(IrhpPermitWindow::class);
        $ipw1->expects('getIrhpPermitStock')->withNoArgs()
            ->andReturn($ips1);

        $ipw2 = m::mock(IrhpPermitWindow::class);
        $ipw2->expects('getIrhpPermitStock')->withNoArgs()
            ->andReturn($ips2);

        $ipw3 = m::mock(IrhpPermitWindow::class);
        $ipw3->expects('getIrhpPermitStock')->withNoArgs()
            ->andReturn($ips3);

        $irhpPermitWindows = [
            $ipw1,
            $ipw2,
            $ipw3,
        ];

        $query = AvailableYearsQuery::create(
            [
                'type' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM,
            ]
        );

        $this->repoMap['IrhpPermitWindow']->expects('fetchOpenWindowsByType')
            ->with(
                $query->getType(),
                m::type(DateTime::class),
                false
            )
            ->andReturn($irhpPermitWindows);

        $this->mockedSmServices['PermitsAvailabilityStockAvailabilityChecker']->expects('hasAvailability')
            ->with($ips1Id)
            ->andReturn(true);
        $this->mockedSmServices['PermitsAvailabilityStockAvailabilityChecker']->expects('hasAvailability')
            ->with($ips2Id)
            ->andReturn(true);
        $this->mockedSmServices['PermitsAvailabilityStockAvailabilityChecker']->expects('hasAvailability')
            ->with($ips3Id)
            ->andReturn(false);

        $this->assertEquals(
            [
                'hasYears' => true,
                'years' => [
                    20 => 3030,
                    40 => 3031
                ],
            ],
            $this->sut->handleQuery($query)
        );
    }

    public function testHandleQueryEcmtAnnual(): void
    {
        $ips1Id = 20;
        $ips2Id = 40;

        $ips1 = m::mock(IrhpPermitStock::class);
        $ips1->expects('getId')->withNoArgs()
            ->andReturn($ips1Id);
        $ips1->expects('getValidityYear')->withNoArgs()
            ->andReturn(3030);

        $ips2 = m::mock(IrhpPermitStock::class);
        $ips2->expects('getId')->withNoArgs()
            ->andReturn($ips2Id);
        $ips2->expects('getValidityYear')->withNoArgs()
            ->andReturn(3031);

        $ipw1 = m::mock(IrhpPermitWindow::class);
        $ipw1->expects('getIrhpPermitStock')->withNoArgs()
            ->andReturn($ips1);

        $ipw2 = m::mock(IrhpPermitWindow::class);
        $ipw2->expects('getIrhpPermitStock')->withNoArgs()
            ->andReturn($ips2);

        $irhpPermitWindows =
            [
                $ipw1,
                $ipw2
            ];

        $query = AvailableYearsQuery::create(
            [
                'type' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT,
            ]
        );

        $this->repoMap['IrhpPermitWindow']->expects('fetchOpenWindowsByType')
            ->with(
                $query->getType(),
                m::type(DateTime::class),
                false
            )
            ->andReturn($irhpPermitWindows);

        $this->assertEquals(
            [
                'hasYears' => true,
                'years' => [
                    20 => 3030,
                    40 => 3031
                ]
            ],
            $this->sut->handleQuery($query)
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestHandleQueryUnsupportedType')]
    public function testHandleQueryUnsupportedType(mixed $unsupportedTypeId): void
    {
        $query = AvailableYearsQuery::create(
            [
                'type' => $unsupportedTypeId
            ]
        );

        $this->assertEquals(
            [
                'hasYears' => false,
                'years' => []
            ],
            $this->sut->handleQuery($query)
        );
    }

    public static function dpTestHandleQueryUnsupportedType(): \Iterator
    {
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestHandleQueryNoYears')]
    public function testHandleQueryNoYears(mixed $irhpPermitTypeId): void
    {
        $query = AvailableYearsQuery::create(
            [
                'type' => $irhpPermitTypeId,
            ]
        );

        $this->repoMap['IrhpPermitWindow']->expects('fetchOpenWindowsByType')
            ->with(
                $query->getType(),
                m::type(DateTime::class),
                false
            )
            ->andReturn([]);

        $this->assertEquals(
            [
                'hasYears' => false,
                'years' => []
            ],
            $this->sut->handleQuery($query)
        );
    }

    public static function dpTestHandleQueryNoYears(): \Iterator
    {
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM];
    }
}
