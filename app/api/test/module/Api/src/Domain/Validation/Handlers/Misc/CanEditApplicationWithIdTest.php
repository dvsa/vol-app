<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Validation\Handlers\Misc;

use Dvsa\Olcs\Transfer\Command\CommandInterface;
use Dvsa\OlcsTest\Api\Domain\Validation\Handlers\AbstractHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\Validation\Handlers\Misc\CanEditApplicationWithId;

/**
 * Can Edit Application With Id Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class CanEditApplicationWithIdTest extends AbstractHandlerTestCase
{
    /**
     * @var CanAccessApplicationWithId
     */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = new CanEditApplicationWithId();

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('provider')]
    public function testIsValid(mixed $canEdit, mixed $expected): void
    {
        /** @var CommandInterface $dto */
        $dto = m::mock(CommandInterface::class);
        $dto->shouldAllowMockingMethod('getId')->expects('getId')->withNoArgs()->andReturn(111);

        $this->setIsValid('canEditApplication', [111], $canEdit);

        $this->assertSame($expected, $this->sut->isValid($dto));
    }

    public static function provider(): \Iterator
    {
        yield [true, true];
        yield [false, false];
    }
}
