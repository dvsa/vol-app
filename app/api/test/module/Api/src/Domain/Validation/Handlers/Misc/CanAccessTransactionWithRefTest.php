<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Validation\Handlers\Misc;

use Dvsa\Olcs\Api\Domain\Validation\Handlers\Misc\CanAccessTransactionWithRef;
use Dvsa\Olcs\Transfer\Command\CommandInterface;
use Dvsa\OlcsTest\Api\Domain\Validation\Handlers\AbstractHandlerTestCase;
use Mockery as m;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Domain\Validation\Handlers\Misc\CanAccessTransactionWithRef::class)]
final class CanAccessTransactionWithRefTest extends AbstractHandlerTestCase
{
    /**
     * @var CanAccessTransactionWithId
     */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = new CanAccessTransactionWithRef();

        parent::setUp();
    }

    /**
     *
     * @param $expected
     * @param $isValid
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dataProvider')]
    public function testIsValid(mixed $expected, mixed $isValid): void
    {
        /** @var CommandInterface $dto */
        $dto = m::mock(CommandInterface::class);
        $dto->shouldAllowMockingMethod('getReference')->expects('getReference')->withNoArgs()->andReturn('OLCS-12345');

        $this->setIsValid('canAccessTransaction', ['OLCS-12345'], $isValid);

        $this->assertSame($expected, $this->sut->isValid($dto));
    }

    public static function dataProvider(): \Iterator
    {
        yield [true, true];
        yield [false, false];
    }
}
