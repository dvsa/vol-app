<?php

declare(strict_types=1);

/**
 * Case decisions controller tests
 */

namespace OlcsTest\Controller\Cases\Processing;

use Olcs\Controller\Cases\Processing\DecisionsController as Sut;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\Service\Cqrs\Response;

/**
 * Case decisions controller tests
 */
final class DecisionsControllerTest extends MockeryTestCase
{
    protected $sut;

    public function setUp(): void
    {
        $this->sut = m::mock(Sut::class)
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('indexActionDataProvider')]
    public function testIndexAction(
        mixed $id,
        mixed $data,
        mixed $expectedRedirRouteName
    ): void {
        $params = m::mock()
            ->expects('fromRoute')->with('case')->andReturn($id)
            ->getMock();

        $redirect = m::mock()
            ->shouldReceive('toRouteAjax')->with(
                $expectedRedirRouteName,
                m::type('array'),
                ['code' => '303'],
                true
            )
            ->once()
            ->andReturn('redirectResponse')
            ->getMock();

        $response = m::mock(Response::class)
            ->expects('isOk')->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('getResult')->withNoArgs()->once()
            ->andReturn($data)
            ->getMock();

        $this->sut
            ->shouldAllowMockingMethod('params')->expects('params')->withNoArgs()
            ->andReturn($params)
            ->getMock()->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')
            ->once()
            ->andReturn($response)
            ->getMock()->shouldAllowMockingMethod('redirect')->shouldReceive('redirect')->withNoArgs()
            ->once()
            ->andReturn($redirect);

        $this->assertSame('redirectResponse', $this->sut->indexAction());
    }

    public static function indexActionDataProvider(): \Iterator
    {
        // non-TM
        yield [
            100,
            [
                'id' => 100,
            ],
            'processing_in_office_revocation',
        ];
        // TM
        yield [
            100,
            [
                'id' => 100,
                'transportManager' => [
                    'id' => 111,
                ],
            ],
            'processing_decisions',
        ];
    }
}
