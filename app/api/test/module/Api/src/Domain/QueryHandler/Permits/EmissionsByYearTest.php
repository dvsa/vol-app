<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Permits;

use Dvsa\Olcs\Api\Domain\QueryHandler\Permits\EmissionsByYear;
use Dvsa\Olcs\Api\Domain\Repository\IrhpPermitWindow as IrhpPermitWindowRepo;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitType;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Transfer\Query\Permits\EmissionsByYear as EmissionsByYearQuery;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use DateTime;

final class EmissionsByYearTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new EmissionsByYear();
        $this->mockRepo('IrhpPermitWindow', IrhpPermitWindowRepo::class);

        parent::setUp();
    }

    public function testHandleQuery(): void
    {
        $ipw1 = m::mock(IrhpPermitWindow::class)->makePartial();
        $ips = m::mock(IrhpPermitStock::class);
        $ipw1->setIrhpPermitStock($ips);

        $query = EmissionsByYearQuery::create(
            [
                'irhpPermitType' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT,
                'year' => 3000
            ]
        );

        $this->repoMap['IrhpPermitWindow']->expects('fetchOpenWindowsByTypeYear')
            ->with(
                $query->getIrhpPermitType(),
                m::type(DateTime::class),
                3000
            )
            ->andReturn([$ipw1]);

        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $ipw1->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $validTo = m::mock();
        $irhpPermitStock->expects('getValidTo')->with(true)->andReturn($validTo);
        $validTo->shouldReceive('format')
            ->with('Y')
            ->once()
            ->andReturn(3000);

        $irhpPermitStock->shouldReceive('hasEuro5Range')->withNoArgs()
            ->once()
            ->andReturn(true);

        $irhpPermitStock->shouldReceive('hasEuro6Range')->withNoArgs()
            ->once()
            ->andReturn(true);

        $this->assertSame(
            [
                'yearEmissions' => [3000 => ['euro5' => true, 'euro6' => true]],
            ],
            $this->sut->handleQuery($query)
        );
    }


    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestHandleQueryUnsupportedType')]
    public function testHandleQueryUnsupportedType(mixed $unsupportedTypeId): void
    {
        $query = EmissionsByYearQuery::create(
            [
                'irhpPermitType' => $unsupportedTypeId,
                'year' => 3000
            ]
        );

        $this->assertSame(
            [
                'yearEmissions' => []
            ],
            $this->sut->handleQuery($query)
        );
    }

    public static function dpTestHandleQueryUnsupportedType(): \Iterator
    {
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL];
    }

    public function testHandleQueryNoYears(): void
    {
        $query = EmissionsByYearQuery::create(
            [
                'irhpPermitType' => IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT,
                'year' => 3000
            ]
        );

        $this->repoMap['IrhpPermitWindow']->expects('fetchOpenWindowsByTypeYear')
            ->with(
                $query->getIrhpPermitType(),
                m::type(DateTime::class),
                3000
            )
            ->andReturn([]);

        $this->assertSame(
            [
                'yearEmissions' => [],
            ],
            $this->sut->handleQuery($query)
        );
    }
}
