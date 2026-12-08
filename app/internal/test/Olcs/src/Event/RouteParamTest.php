<?php

declare(strict_types=1);

namespace OlcsTest\Event;

use Olcs\Event\RouteParam;

/**
 * Class RouteParamTest
 * @package OlcsTest\Event
 */
final class RouteParamTest extends \PHPUnit\Framework\TestCase
{
    public function testGetSetValue(): void
    {
        $sut = new RouteParam();
        $this->assertNull($sut->getValue());

        $sut->setValue('test');
        $this->assertSame('test', $sut->getValue());
    }

    public function testGetSetContext(): void
    {
        $sut = new RouteParam();
        $this->assertNull($sut->getContext());

        $sut->setContext(['test' => 'value']);
        $this->assertSame(['test' => 'value'], $sut->getContext());
    }
}
