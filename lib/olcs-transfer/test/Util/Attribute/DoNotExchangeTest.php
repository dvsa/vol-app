<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Transfer\Util\Attribute;

use Dvsa\Olcs\Transfer\Util\Attribute\DoNotExchange;

/**
 * DoNotExchange test
 */
final class DoNotExchangeTest extends \PHPUnit\Framework\TestCase
{
    public function testInstantiationNoValue(): void
    {
        $sut = new DoNotExchange();

        $this->assertTrue($sut->getDoNotExchange());
    }

    /**
     * @param  mixed $value    value passed from annotation
     * @param  bool $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('valueProvider')]
    public function testInstantiationValue(mixed $value, $expected): void
    {
        $sut = new DoNotExchange($value);
        $this->assertSame($expected, $sut->getDoNotExchange());
    }

    /**
     * @return \Iterator<(int | string), mixed>
     */
    public static function valueProvider(): \Iterator
    {
        yield [
            true, true,
        ];
        yield [
            false, false,
        ];
    }
}
