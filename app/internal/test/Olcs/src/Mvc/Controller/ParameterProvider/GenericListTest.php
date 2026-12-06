<?php

declare(strict_types=1);

namespace OlcsTest\Mvc\Controller\ParameterProvider;

use Olcs\Mvc\Controller\ParameterProvider\GenericList;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Mockery as m;
use Laminas\Mvc\Controller\Plugin\Params;

/**
 * Class GenericListTest
 *
 * @package OlcsTest\Mvc\Controller\ParameterProvider
 */
final class GenericListTest extends TestCase
{
    /** @var  Params | m\MockInterface */
    private $mockParams;

    #[\Override]
    public function setUp(): void
    {
        $this->mockParams = m::mock(Params::class)->makePartial();
    }

    public function testProvideParameters(): void
    {
        $expected = [
            'page' => 7,
            'sort' => 'test',
            'order' => 'DESC',
            'limit' => 50,
            'id' => 75,
            'otherOption' => 'other',
            'startDate' => '2016-4-1',
            'endDate' => '2016-4-30',
        ];

        $this->mockParams
            ->expects('fromQuery')->with('page')->andReturn(7)
            ->shouldReceive('fromQuery')->with('sort')->once()->andReturn('')
            ->shouldReceive('fromQuery')->with('order')->once()->andReturn(null)
            ->shouldReceive('fromQuery')->with('limit')->once()->andReturn(50)
            ->shouldReceive('fromQuery')->with()->once()->andReturn(
                [
                    'emptyOption' => '',
                    'otherOption' => 'other',
                    'startDate' => ['day' => 1, 'month' => 4, 'year' => 2016],
                    'endDate' => ['day' => 30, 'month' => 4, 'year' => 2016],
                ]
            )
            ->shouldReceive('fromRoute')->with('case')->once()->andReturn(null)
            ->shouldReceive('fromRoute')->with('application')->once()->andReturn(75);

        $sut = new GenericList(['case', 'id' => 'application'], 'test');
        $sut->setParams($this->mockParams);

        $this->assertEquals($expected, $sut->provideParameters());
    }

    public function testDefaults(): void
    {
        $sut = new GenericList(['case', 'id' => 'application'], 'unit_defSort', 'unit_DefOrder');
        $sut->setDefaultLimit(9999);

        $this->mockParams
            ->shouldReceive('fromQuery')->times(5)->andReturn([])
            ->shouldReceive('fromRoute')->twice()->andReturnNull();

        $sut->setParams($this->mockParams);

        $this->assertEquals([
            'page' => 1,
            'sort' => 'unit_defSort',
            'order' => 'unit_DefOrder',
            'limit' => 9999,
        ], $sut->provideParameters());
    }
}
