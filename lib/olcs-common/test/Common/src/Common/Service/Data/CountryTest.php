<?php

declare(strict_types=1);

namespace CommonTest\Common\Service\Data;

use Common\Exception\DataServiceException;
use Common\Service\Data\Country;
use Mockery as m;
use Dvsa\Olcs\Transfer\Query\ContactDetail\CountryList as Qry;
use Common\Service\Cqrs\Response;

/**
 * Class Country Test
 * @package CommonTest\Service
 */
final class CountryTest extends AbstractDataServiceTestCase
{
    /** @var Country */
    private $sut;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->sut = new Country($this->abstractDataServiceServices);
    }

    public function testFormatData(): void
    {
        $source = self::getSingleSource();
        $expected = self::getSingleExpected();

        $this->assertSame($expected, $this->sut->formatData($source));
    }

    /**
     * @param $input
     * @param $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideFetchListOptions')]
    public function testFetchListOptions($input, $category, $expected): void
    {
        $this->sut->setData('Country', $input);

        $this->assertSame($expected, $this->sut->fetchListOptions($category));
    }

    /**
     * @return \Iterator<(int | string), array<(array<mixed> | string | false)>>
     *
     * @psalm-return list{list{array, '', array}, list{false, '', array<never, never>}, list{array, 'isMemberState', array{'val-1': 'Value 1', 'val-2': 'Value 2', 'val-3': 'Value 3'}}, list{array, 'ecmtConstraint', array{'val-2': 'Value 2', 'val-5': 'Value 5'}}, list{array, 'isPermitState', array{'val-3': 'Value 3', 'val-6': 'Value 6'}}}
     */
    public static function provideFetchListOptions(): \Iterator
    {
        yield [self::getSingleSource(), '', self::getSingleExpected()];
        yield [false, '', []];
        yield [
            self::getSingleSource(),
            'isMemberState',
            [
                'val-1' => 'Value 1',
                'val-2' => 'Value 2',
                'val-3' => 'Value 3',
            ],
        ];
        yield [
            self::getSingleSource(),
            'ecmtConstraint',
            [
                'val-2' => 'Value 2',
                'val-5' => 'Value 5',
            ],
        ];
        yield [
            self::getSingleSource(),
            'isPermitState',
            [
                'val-3' => 'Value 3',
                'val-6' => 'Value 6',
            ],
        ];
    }

    public function testFetchListData(): void
    {
        $results = ['results' => 'results'];
        $params = [
            'sort' => 'countryDesc',
            'order' => 'ASC',
        ];
        $dto = Qry::create($params);

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturnUsing(
                function ($dto) use ($params) {
                    $this->assertSame($params['sort'], $dto->getSort());
                    $this->assertSame($params['order'], $dto->getOrder());
                    return $this->query;
                }
            );

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()
            ->andReturn(true)
            ->once()
            ->shouldReceive('getResult')->withNoArgs()
            ->andReturn($results)
            ->twice()
            ->getMock();

        $this->mockHandleQuery($mockResponse);

        $this->assertSame($results['results'], $this->sut->fetchListData());
    }

    public function testFetchListDataWithException(): void
    {
        $this->expectException(DataServiceException::class);

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturn($this->query);

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()
            ->andReturn(false)
            ->once()
            ->getMock();

        $this->mockHandleQuery($mockResponse);

        $this->sut->fetchListData();
    }

    /**
     * @return array
     */
    protected static function getSingleExpected()
    {
        return [
            'val-1' => 'Value 1',
            'val-2' => 'Value 2',
            'val-3' => 'Value 3',
            'val-4' => 'Value 4',
            'val-5' => 'Value 5',
            'val-6' => 'Value 6',
        ];
    }

    /**
     * @return array
     */
    protected static function getSingleSource()
    {
        return [
            [
                'id' => 'val-1',
                'countryDesc' => 'Value 1',
                'isMemberState' => 'Y',
                'constraints' => [],
                'isPermitState' => false,
            ],
            [
                'id' => 'val-2',
                'countryDesc' => 'Value 2',
                'isMemberState' => 'Y',
                'constraints' => ['A'],
                'isPermitState' => false,
            ],
            [
                'id' => 'val-3',
                'countryDesc' => 'Value 3',
                'isMemberState' => 'Y',
                'constraints' => [],
                'isPermitState' => true,
            ],
            [
                'id' => 'val-4',
                'countryDesc' => 'Value 4',
                'isMemberState' => 'N',
                'constraints' => [],
                'isPermitState' => false,
            ],
            [
                'id' => 'val-5',
                'countryDesc' => 'Value 5',
                'isMemberState' => 'N',
                'constraints' => ['A'],
                'isPermitState' => false,
            ],
            [
                'id' => 'val-6',
                'countryDesc' => 'Value 6',
                'isMemberState' => 'N',
                'constraints' => [],
                'isPermitState' => true,
            ],
        ];
    }
}
