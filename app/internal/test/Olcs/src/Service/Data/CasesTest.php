<?php

declare(strict_types=1);

namespace OlcsTest\Service\Data;

use Common\Exception\ResourceNotFoundException;
use CommonTest\Common\Service\Data\AbstractDataServiceTestCase;
use Dvsa\Olcs\Transfer\Query\Cases\Cases as Qry;
use Mockery as m;
use Olcs\Service\Data\Cases;
use Common\Service\Cqrs\Response;

/**
 * Class CasesTest
 * @package OlcsTest\Service\Data
 */
final class CasesTest extends AbstractDataServiceTestCase
{
    /** @var Cases */
    private $sut;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sut = new Cases($this->abstractDataServiceServices);
    }

    public function testFetchData(): void
    {
        $id = 123;
        $caseData = ['id' => $id];

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturn($this->query);

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()
            ->andReturn(true)
            ->once()
            ->shouldReceive('getResult')->withNoArgs()
            ->andReturn($caseData)
            ->once()
            ->getMock();

        $this->mockHandleQuery($mockResponse);

        $this->assertSame($caseData, $this->sut->fetchData($id));
        $this->assertSame($caseData, $this->sut->fetchData($id)); //ensure data is cached
    }

    /**
     * Test fetchListData with exception
     */
    public function testFetchListDataWithException(): void
    {
        $this->expectException(ResourceNotFoundException::class);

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

        $this->sut->fetchData(123);
    }
}
