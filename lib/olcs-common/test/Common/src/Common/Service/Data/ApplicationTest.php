<?php

declare(strict_types=1);

namespace CommonTest\Common\Service\Data;

use Common\Exception\DataServiceException;
use Common\Service\Data\Application;
use Dvsa\Olcs\Transfer\Query\Application\Application as ApplicationQry;
use Dvsa\Olcs\Transfer\Query\Application\OperatingCentres as OcQry;
use Common\RefData as CommonRefData;
use Mockery as m;
use Common\Service\Cqrs\Response;

/**
 * Class Application Test
 * @package CommonTest\Service
 */
final class ApplicationTest extends AbstractDataServiceTestCase
{
    private Application $sut;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->sut = new Application($this->abstractDataServiceServices);
    }

    public function testSetId(): void
    {
        $this->sut->setId(78);
        $this->assertSame(78, $this->sut->getId());
    }

    public function testGetId(): void
    {
        $this->assertNull($this->sut->getId());
    }

    public function testFetchData(): void
    {
        $id = 1;
        $data = ['id' => 99];
        $this->sut->setData(1, $data);

        $result = $this->sut->fetchData($id);

        $this->assertSame($data, $result);
    }

    /**
     * Test canHaveCases
     *
     * @param array $application
     * @param int $expectedResult
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('canHaveCasesDataProvider')]
    public function testCanHaveCases($application, $expectedResult): void
    {
        $this->sut->setData($application['id'], $application);
        $this->assertSame($expectedResult, $this->sut->canHaveCases($application['id']));
    }

    public function testFetchOperatingCentreData(): void
    {
        $application = [
            'id' => 78,
            'operatingCentres' => [
                'operatingCentre' => 'oc',
            ],
        ];

        $params = [
            'id' => 78
        ];
        $dto = OcQry::create($params);

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(OcQry::class))
            ->once()
            ->andReturnUsing(
                function (OcQry $dto) use ($params) {
                    $this->assertSame($params['id'], $dto->getId());
                    return $this->query;
                }
            );

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()
            ->andReturn(true)
            ->once()
            ->shouldReceive('getResult')->withNoArgs()
            ->andReturn($application)
            ->once()
            ->getMock();

        $this->mockHandleQuery($mockResponse);

        $this->assertSame($application, $this->sut->fetchOperatingCentreData(78));
    }

    public function testFetchOperatingCentreDataWithException(): void
    {
        $this->expectException(DataServiceException::class);

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(OcQry::class))
            ->once()
            ->andReturn($this->query);

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()
            ->andReturn(false)
            ->once()
            ->getMock();

        $this->mockHandleQuery($mockResponse);

        $this->sut->fetchOperatingCentreData(78);
    }

    /**
     * Data provider for canHaveCases.
     *
     * @return \Iterator<(int | string), mixed>
     */
    public static function canHaveCasesDataProvider(): \Iterator
    {
        // status / licence not set
        yield [
            ['id' => 100],
            false
        ];
        // licence without licNo
        yield [
            [
                'id' => 100,
                'licence' => ['licNo' => null]
            ],
            false
        ];
        // status NOT_SUBMITTED
        yield [
            [
                'id' => 100,
                'status' => ['id' => CommonRefData::APPLICATION_STATUS_NOT_SUBMITTED]
            ],
            false
        ];
        // licence with licNo and status different than NOT_SUBMITTED
        yield [
            [
                'id' => 100,
                'status' => ['id' => CommonRefData::APPLICATION_STATUS_GRANTED],
                'licence' => ['licNo' => 'ABC']
            ],
            true
        ];
    }

    public function testFetchApplicationData(): void
    {
        $application = ['foo' => 'bar'];

        $params = [
            'id' => 78
        ];
        $dto = ApplicationQry::create($params);

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(ApplicationQry::class))
            ->once()
            ->andReturnUsing(
                function (ApplicationQry $dto) use ($params) {
                    $this->assertSame($params['id'], $dto->getId());
                    return $this->query;
                }
            );

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()
            ->andReturn(true)
            ->once()
            ->shouldReceive('getResult')->withNoArgs()
            ->andReturn($application)
            ->once()
            ->getMock();

        $this->mockHandleQuery($mockResponse);

        $this->assertSame($application, $this->sut->fetchApplicationData(78));
    }

    public function testFetchApplicationDataWithException(): void
    {
        $this->expectException(DataServiceException::class);

        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(ApplicationQry::class))
            ->once()
            ->andReturn($this->query);

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()
            ->andReturn(false)
            ->once()
            ->getMock();

        $this->mockHandleQuery($mockResponse);

        $this->sut->fetchApplicationData(78);
    }
}
