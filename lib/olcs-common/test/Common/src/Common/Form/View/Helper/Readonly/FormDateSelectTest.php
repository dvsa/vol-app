<?php

declare(strict_types=1);

namespace CommonTest\Form\View\Helper\Readonly;

use Common\Form\View\Helper\Readonly\FormDateSelect;
use Laminas\Form\Element\Select;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;

/**
 * Class FormdateSelectTest
 * @package CommonTest\Form\View\Helper\Readonly
 */
final class FormDateSelectTest extends TestCase
{
    /**
     * @param $element
     * @param $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideTestInvoke')]
    public function testInvoke($element, $expected): void
    {
        $sut = new FormDateSelect();
        $expected ??= $sut;
        $this->assertEquals($expected, $sut($element));
    }

    /**
     * @return array
     */
    public static function provideTestInvoke()
    {
        $mockDs = m::mock(\Laminas\Form\Element\DateSelect::class);
        $yearElement = m::mock(Select::class);
        $mockDs->shouldReceive('getYearElement')->andReturn($yearElement);
        $yearElement->shouldReceive('getValue')->andReturn('2014');
        $monthElement = m::mock(Select::class);
        $mockDs->shouldReceive('getMonthElement')->andReturn($monthElement);
        $monthElement->shouldReceive('getValue')->andReturn('11');
        $dayElement = m::mock(Select::class);
        $mockDs->shouldReceive('getDayElement')->andReturn($dayElement);
        $dayElement->shouldReceive('getValue')->andReturn('28');

        $mockDsEmpty = m::mock(\Laminas\Form\Element\DateSelect::class);
        $emptyYearElement = m::mock(Select::class);
        $mockDsEmpty->shouldReceive('getYearElement')->andReturn($emptyYearElement);
        $emptyYearElement->shouldReceive('getValue')->andReturn(null);

        return [
            [$mockDs, '28/11/2014'],
            [$mockDsEmpty, ''],
            [null, null],
            [m::mock(\Laminas\Form\ElementInterface::class), '']
        ];
    }
}
