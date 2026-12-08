<?php

declare(strict_types=1);

namespace CommonTest\Helper;

use Common\Service\Helper\ResponseHelperService;
use Common\Service\Table\TableBuilder;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Http\Headers;

#[\PHPUnit\Framework\Attributes\CoversClass(\Common\Service\Helper\ResponseHelperService::class)]
final class ResponseHelperServiceTest extends MockeryTestCase
{
    /** @var  ResponseHelperService */
    protected $sut;

    #[\Override]
    protected function setUp(): void
    {
        $this->sut = new ResponseHelperService();
    }

    public function testTableToCsv(): void
    {
        $body = 'unit_body';

        $dummyColumns = [
            [
                'name' => 'action',
            ],
            [
                'name' => 'action2',
                'type' => 'ActionLinks',
            ],
        ];

        /** @var TableBuilder $table */
        $table = m::mock(TableBuilder::class)
            ->shouldReceive('getColumns')->withNoArgs()->once()->andReturn($dummyColumns)
            ->shouldReceive('removeColumn')->once()->with('action')->andReturnNull()
            ->shouldReceive('removeColumn')->once()->with('action2')->andReturnNull()
            ->shouldReceive('setContentType')->once()->with(TableBuilder::CONTENT_TYPE_CSV)->andReturnNull()
            ->shouldReceive('render')->withNoArgs()->once()->andReturn($body)
            ->getMock();

        $mockHeaders = m::mock(Headers::class)
            ->expects('addHeaderLine')->with('Content-Type', 'text/csv')->andReturnSelf()
            ->shouldReceive('addHeaderLine')
            ->once()
            ->with('Content-Disposition', 'attachment; filename="foo.csv"')
            ->andReturnSelf()
            ->shouldReceive('addHeaderLine')->with('Content-Length', 9)->once()->andReturnSelf()
            ->getMock();

        /** @var \Laminas\Http\Response|m\MockInterface $response */
        $response = m::mock(\Laminas\Http\Response::class)
            ->shouldReceive('getHeaders')->withNoArgs()->once()->andReturn($mockHeaders)
            ->shouldReceive('setContent')->with($body)->once()->andReturnNull()
            ->getMock();

        $result = $this->sut->tableToCsv($response, $table, 'foo');

        $this->assertSame($response, $result);
    }
}
