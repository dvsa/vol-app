<?php

declare(strict_types=1);

namespace OlcsTest\Service\Data;

use Common\Exception\DataServiceException;
use Dvsa\Olcs\Transfer\Query\Irfo\IrfoPsvAuthTypeList as Qry;
use Olcs\Service\Data\IrfoPsvAuthType;
use Mockery as m;
use CommonTest\Common\Service\Data\AbstractDataServiceTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Common\Service\Cqrs\Response;

final class IrfoPsvAuthTypeTest extends AbstractDataServiceTestCase
{
    private IrfoPsvAuthType $sut;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sut = new IrfoPsvAuthType($this->abstractDataServiceServices);
    }

    public function testFormatData(): void
    {
        $this->assertSame(self::SINGLE_EXPECTED, $this->sut->formatData(self::SINGLE_SOURCE));
    }

    #[DataProvider('provideFetchListOptions')]
    public function testFetchListOptions(mixed $input, mixed $expected): void
    {
        $this->sut->setData('IrfoPsvAuthType', $input);

        $this->assertSame($expected, $this->sut->fetchListOptions(''));
    }

    public static function provideFetchListOptions(): \Iterator
    {
        yield [self::SINGLE_SOURCE, self::SINGLE_EXPECTED];
        yield [false, []];
    }

    public function testFetchListData(): void
    {
        $results = ['results' => 'results'];

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturn($this->query);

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
        $this->assertSame($results['results'], $this->sut->fetchListData()); //ensure data is cached
    }

    /**
     * Test fetchListData with exception
     */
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
}
