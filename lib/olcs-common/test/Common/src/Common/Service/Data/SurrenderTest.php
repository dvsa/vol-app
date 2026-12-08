<?php

declare(strict_types=1);

namespace CommonTest\Common\Service\Data;

use Common\Exception\DataServiceException;
use Common\Service\Data\Surrender;
use Dvsa\Olcs\Transfer\Query\Surrender\ByLicence as Qry;
use Mockery as m;
use Common\Service\Cqrs\Response;

final class SurrenderTest extends AbstractDataServiceTestCase
{
    /** @var Surrender */
    private $sut;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->sut = new Surrender($this->abstractDataServiceServices);
    }

    public function testFetchSurrender(): void
    {
        $params = ['id' => 7];
        $expected = [];
        $dto = Qry::create($params);

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturnUsing(
                function ($dto) use ($params) {
                    $this->assertSame($params['id'], $dto->getId());
                    return $this->query;
                }
            );

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()
            ->andReturn(true)
            ->once()
            ->shouldReceive('getResult')->withNoArgs()
            ->andReturn($expected)
            ->once()
            ->getMock();

        $this->mockHandleQuery($mockResponse);

        $this->assertSame($expected, $this->sut->fetchSurrenderData(7));
    }

    public function testThrowsExceptionIfNot200Response(): void
    {
        $this->expectException(DataServiceException::class);

        $params = ['id' => 7];
        $dto = Qry::create($params);

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturnUsing(
                function ($dto) use ($params) {
                    $this->assertSame($params['id'], $dto->getId());
                    return $this->query;
                }
            );

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()
            ->andReturn(false)
            ->once()
            ->getMock();

        $this->mockHandleQuery($mockResponse);
        $this->sut->fetchSurrenderData(7);
    }
}
