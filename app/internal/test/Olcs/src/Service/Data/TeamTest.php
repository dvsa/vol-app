<?php

declare(strict_types=1);

namespace OlcsTest\Service\Data;

use Common\Service\Helper\FlashMessengerHelperService;
use CommonTest\Common\Service\Data\AbstractDataServiceTestCase;
use Dvsa\Olcs\Transfer\Query\Team\TeamListData as Qry;
use Mockery as m;
use Olcs\Service\Data\Team;
use PHPUnit\Framework\Attributes\DataProvider;
use Common\Service\Cqrs\Response;

final class TeamTest extends AbstractDataServiceTestCase
{
    private Team $sut;

    private FlashMessengerHelperService&m\MockInterface $flashMessengerHelper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->flashMessengerHelper = m::mock(FlashMessengerHelperService::class);

        $this->sut = new Team(
            $this->abstractDataServiceServices,
            $this->flashMessengerHelper
        );
    }

    #[DataProvider('provideFetchListOptions')]
    public function testFetchListOptions(mixed $input, mixed $expected): void
    {
        $this->sut->setData('teamlist', $input);

        $this->assertSame($expected, $this->sut->fetchListOptions(''));
    }

    public static function provideFetchListOptions(): \Iterator
    {
        yield [
            [
                ['id' => 'val-1', 'name' => 'Value 1'],
                ['id' => 'val-2', 'name' => 'Value 2'],
                ['id' => 'val-3', 'name' => 'Value 3'],
            ],
            self::SINGLE_EXPECTED,
        ];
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
            ->once()
            ->andReturn(true)
            ->shouldReceive('getResult')->withNoArgs()->twice()
            ->andReturn($results)
            ->getMock();

        $this->mockHandleQuery($mockResponse);

        $this->assertSame($results['results'], $this->sut->fetchTeamListData());
        $this->assertSame($results['results'], $this->sut->fetchTeamListData());  //ensure data is cached
    }

    public function testFetchLicenceDataWithError(): void
    {
        $this->transferAnnotationBuilder->shouldReceive('createQuery')
            ->with(m::type(Qry::class))
            ->once()
            ->andReturn($this->query);

        $mockResponse = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()
            ->once()
            ->andReturn(false)
            ->getMock();

        $this->mockHandleQuery($mockResponse);

        $this->flashMessengerHelper->shouldReceive('addErrorMessage')
            ->with('unknown-error')
            ->once()
            ->andReturnNull();

        $this->sut->fetchTeamListData();
    }
}
