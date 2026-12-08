<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Fee;

use Doctrine\ORM\Query as DoctrineQuery;
use Dvsa\Olcs\Api\Domain\QueryHandler\Fee\FeeTypeList as QueryHandler;
use Dvsa\Olcs\Api\Domain\Repository;
use Dvsa\Olcs\Api\Entity\Application\Application;
use Dvsa\Olcs\Api\Entity\Fee\FeeType;
use Dvsa\Olcs\Api\Entity\Irfo\IrfoGvPermit;
use Dvsa\Olcs\Api\Entity\Irfo\IrfoPsvAuth;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\TrafficArea\TrafficArea;
use Dvsa\Olcs\Transfer\Query\Fee\FeeTypeList as Qry;
use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Irfo\IrfoGvPermitType;
use Dvsa\Olcs\Api\Entity\Irfo\IrfoPsvAuthType;

/**
 * FeeType List Test
 *
 * @author Dan Eggleston <dan@stolenegg.com>
 */
final class FeeTypeListTest extends QueryHandlerTestCase
{
    public const string IRFO_FEE_REF_ID = 'IRFO0001';

    public const string FEE_REF_1_ID = 'APP';
    public const string FEE_REF_2_ID = 'GRANT';

    public const string FEE_DESC = 'fee type ';

    public const int ORG_ID = 9999;

    public function setUp(): void
    {
        $this->sut = new QueryHandler();
        $this->mockRepo('FeeType', Repository\FeeType::class);
        $this->mockRepo('IrfoGvPermit', Repository\IrfoGvPermit::class);
        $this->mockRepo('IrfoPsvAuth', Repository\IrfoPsvAuth::class);

        parent::setUp();
    }

    public function testTrafficAreaApplication(): void
    {
        $query = Qry::create([]);

        $mockTrafficArea = m::mock(TrafficArea::class);

        $this->repoMap['FeeType']
            ->expects('getReference')
            ->with(Licence::class, null)
            ->andReturn(null)
            //
            ->shouldReceive('getReference')
            ->with(Application::class, null)->once()
            ->andReturn(
                m::mock()->expects('getLicence')->withNoArgs()
                    ->andReturn(
                        m::mock()->expects('getTrafficArea')->withNoArgs()
                            ->andReturn($mockTrafficArea)
                            ->getMock()
                    )
                    ->getMock()
            )
            //
            ->shouldReceive('fetchList')
            ->with($query, DoctrineQuery::HYDRATE_OBJECT)
            ->once()
            ->andReturn(new \ArrayObject());

        $result = $this->sut->handleQuery($query);

        $expected = [
            'result' => [],
            'count' => 0,
            'valueOptions' => [
                'irfoGvPermit' => [],
                'irfoPsvAuth' => [],
            ],
            'showQuantity' => false,
            'showVatRate' => false
        ];

        $this->assertSame($expected, $result);
    }

    public function testIrfo(): void
    {
        $query = Qry::create(['organisation' => self::ORG_ID, 'currentFeeType' => 123]);

        $mockOrganisation = m::mock(Organisation::class);

        $this->repoMap['FeeType']
            ->expects('getReference')
            ->with(Licence::class, null)
            ->andReturn(null)
            //
            ->shouldReceive('getReference')
            ->with(Application::class, null)->once()
            ->andReturn(null)
            //
            ->shouldReceive('getReference')
            ->twice()
            ->with(Organisation::class, self::ORG_ID)
            ->andReturn($mockOrganisation)
            //
            ->shouldReceive('fetchList')
            ->with($query, DoctrineQuery::HYDRATE_OBJECT)
            ->once()
            ->andReturn(new \ArrayObject())
            //
            ->shouldReceive('fetchById')
            ->with(123)
            ->once()
            ->andReturn(
                m::mock(FeeType::class)
                ->shouldReceive('isShowQuantity')->withNoArgs()
                ->andReturn(true)
                ->once()
                ->shouldReceive('getVatRate')->withNoArgs()
                ->andReturn(20)
                ->once()
                ->getMock()
            );

        //  irfo Gv Permit
        $mockPermit = m::mock(IrfoGvPermit::class);
        $mockPermit->shouldReceive('getId')->withNoArgs()
            ->twice()
            ->andReturn(69);
        $irfoGvPermitType = m::mock(IrfoGvPermitType::class);
        $mockPermit->expects('getIrfoGvPermitType')->withNoArgs()->andReturn($irfoGvPermitType);
        $irfoGvPermitType->shouldReceive('getDescription')->withNoArgs()
            ->once()
            ->andReturn('permit description');

        $this->repoMap['IrfoGvPermit']
            ->shouldReceive('fetchByOrganisation')
            ->once()
            ->with($mockOrganisation)
            ->andReturn([$mockPermit]);

        //  irfo Psv Auth
        $mockAuth = m::mock(IrfoPsvAuth::class);
        $mockAuth->shouldReceive('getId')->withNoArgs()
            ->twice()
            ->andReturn(69);
        $irfoPsvAuthType = m::mock(IrfoPsvAuthType::class);
        $mockAuth->expects('getIrfoPsvAuthType')->withNoArgs()->andReturn($irfoPsvAuthType);
        $irfoPsvAuthType->shouldReceive('getDescription')->withNoArgs()
            ->once()
            ->andReturn('auth description');

        $this->repoMap['IrfoPsvAuth']
            ->shouldReceive('fetchByOrganisation')
            ->once()
            ->with($mockOrganisation)
            ->andReturn([$mockAuth]);

        $result = $this->sut->handleQuery($query);

        $expected = [
            'result' => [],
            'count' => 0,
            'valueOptions' => [
                'irfoGvPermit' => [
                    69 => '69 (permit description)',
                ],
                'irfoPsvAuth' => [
                    69 => '69 (auth description)',
                ],
            ],
            'showQuantity' => true,
            'showVatRate' => true
        ];

        $this->assertSame($expected, $result);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dataProviderTestFilter')]
    public function testFilter(array $fees, ?string $trafficAreaKey, mixed $expect): void
    {
        // The provider refers to traffic areas by key; they are built here so the fees and the query
        // share the same mock instance.
        $trafficAreas = ['A' => m::mock(TrafficArea::class)];
        $mockTrafficArea = $trafficAreaKey === null ? null : $trafficAreas[$trafficAreaKey];

        $query = Qry::create([]);

        $mockList = new \ArrayObject();
        foreach ($fees as $fee) {
            $mockList->append(
                $this->getMockFeeType(
                    $fee['id'],
                    $fee['effectiveFrom'],
                    $fee['trafficArea'] === null ? null : $trafficAreas[$fee['trafficArea']],
                    $fee['irfoFeeTypeRefId'],
                    $fee['feeTypeRefId']
                )
            );
        }

        $repo = $this->repoMap['FeeType'];
        $repo->expects('getReference')->with(Licence::class, null)
            ->andReturn(
                m::mock()
                    ->expects('getTrafficArea')->withNoArgs()
                    ->andReturn($mockTrafficArea)
                    ->getMock()
            );
        $repo->shouldReceive('fetchList')
            ->with($query, DoctrineQuery::HYDRATE_OBJECT)
            ->once()
            ->andReturn($mockList);

        $result = $this->sut->handleQuery($query);

        $expected = [
            'result' => $expect['result'],
            'count' => count($expect['result']),
            'valueOptions' => [
                'feeType' => $expect['feeType'],
                'irfoGvPermit' => [],
                'irfoPsvAuth' => [],
            ],
            'showQuantity' => false,
            'showVatRate'  => false
        ];

        $this->assertEquals($expected, $result);
    }

    public static function dataProviderTestFilter(): \Iterator
    {
        //  test effective data and few diff Fee ref types
        yield [
            'fees' => [
                [
                    'id' => 24,
                    'trafficArea' => null,
                    'irfoFeeTypeRefId' => null,
                    'feeTypeRefId' => self::FEE_REF_1_ID,
                    'effectiveFrom' => '2015-01-01',
                ],
                [
                    'id' => 25,
                    'trafficArea' => null,
                    'irfoFeeTypeRefId' => null,
                    'feeTypeRefId' => self::FEE_REF_1_ID,
                    'effectiveFrom' => '2014-01-01',
                ],
                [
                    'id' => 34,
                    'trafficArea' => null,
                    'irfoFeeTypeRefId' => null,
                    'feeTypeRefId' => self::FEE_REF_2_ID,
                    'effectiveFrom' => '2015-01-01',
                ],
            ],
            'trafficAreaKey' => null,
            'expect' => [
                'result' => [
                    ['id' => 24],
                    ['id' => 34],
                ],
                'feeType' => [
                    24 => self::FEE_DESC . '24',
                    34 => self::FEE_DESC . '34',
                ],
            ],
        ];
        //  test take only for specified traffic area
        yield [
            'fees' => [
                [
                    'id' => 24,
                    'trafficArea' => null,
                    'irfoFeeTypeRefId' => null,
                    'feeTypeRefId' => self::FEE_REF_1_ID,
                    'effectiveFrom' => '2015-01-01',
                ],
                [
                    'id' => 25,
                    'trafficArea' => 'A',
                    'irfoFeeTypeRefId' => null,
                    'feeTypeRefId' => self::FEE_REF_1_ID,
                    'effectiveFrom' => '2015-01-01',
                ],
                [
                    'id' => 34,
                    'trafficArea' => null,
                    'irfoFeeTypeRefId' => null,
                    'feeTypeRefId' => self::FEE_REF_2_ID,
                    'effectiveFrom' => '2015-01-01',
                ],
            ],
            'trafficAreaKey' => 'A',
            'expect' => [
                'result' => [
                    ['id' => 25],
                    ['id' => 34],
                ],
                'feeType' => [
                    25 => self::FEE_DESC . '25',
                    34 => self::FEE_DESC . '34',
                ],
            ],
        ];
        //  test group by IfroFeeTypeRefId and FeeTypeRefId
        yield [
            'fees' => [
                [
                    'id' => 24,
                    'trafficArea' => null,
                    'irfoFeeTypeRefId' => self::IRFO_FEE_REF_ID,
                    'feeTypeRefId' => self::FEE_REF_1_ID,
                    'effectiveFrom' => '2015-01-01',
                ],
                [
                    'id' => 25,
                    'trafficArea' => null,
                    'irfoFeeTypeRefId' => self::IRFO_FEE_REF_ID,
                    'feeTypeRefId' => self::FEE_REF_1_ID,
                    'effectiveFrom' => '2016-01-01',
                ],
                [
                    'id' => 26,
                    'trafficArea' => null,
                    'irfoFeeTypeRefId' => self::IRFO_FEE_REF_ID,
                    'feeTypeRefId' => self::FEE_REF_2_ID,
                    'effectiveFrom' => '2015-01-01',
                ],
            ],
            'trafficAreaKey' => 'A',
            'expect' => [
                'result' => [
                    ['id' => 25],
                    ['id' => 26],
                ],
                'feeType' => [
                    25 => self::FEE_DESC . '25',
                    26 => self::FEE_DESC . '26',
                ],
            ],
        ];
    }

    private function getMockFeeType(
        mixed $id,
        mixed $effectiveFrom,
        mixed $trafficArea = null,
        mixed $irfoFeeRefId = null,
        mixed $feeRefId = null
    ): m\MockInterface {
        $irfoFeeTypeRefData = null;
        if ($irfoFeeRefId) {
            $irfoFeeTypeRefData = m::mock(RefData::class)
                ->expects('getId')->withNoArgs()
                ->andReturn($irfoFeeRefId)
                ->getMock();
        }

        $feeTypeRefData = null;
        if ($feeRefId) {
            $feeTypeRefData = m::mock(RefData::class)
                ->expects('getId')->withNoArgs()
                ->andReturn($feeRefId)
                ->getMock();
        }

        return m::mock(FeeType::class)
            ->shouldReceive('getId')
            ->withNoArgs()
            ->andReturn($id)
            //
            ->shouldReceive('getDescription')
            ->withNoArgs()
            ->andReturn(self::FEE_DESC . $id)
            //
            ->shouldReceive('getEffectiveFrom')
            ->withNoArgs()
            ->andReturn($effectiveFrom)
            //
            ->shouldReceive('serialize')
            ->withAnyArgs()
            ->andReturn(['id' => $id])
            //
            ->shouldReceive('getTrafficArea')
            ->withNoArgs()
            ->andReturn($trafficArea)
            //
            ->shouldReceive('getIrfoFeeType')
            ->withNoArgs()->once()
            ->andReturn($irfoFeeTypeRefData)
            //
            ->shouldReceive('getFeeType')
            ->withNoArgs()->once()
            ->andReturn($feeTypeRefData)
            //
            ->getMock();
    }
}
