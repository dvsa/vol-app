<?php

declare(strict_types=1);

/**
 * Can Access Application With Application Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\Validation\Handlers\Misc;

use Dvsa\Olcs\Transfer\Command\CommandInterface;
use Dvsa\OlcsTest\Api\Domain\Validation\Handlers\AbstractHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\Validation\Handlers\Misc\CanAccessApplicationWithApplication;

/**
 * Can Access Application With Application Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class CanAccessApplicationWithApplicationTest extends AbstractHandlerTestCase
{
    /**
     * @var CanAccessApplicationWithApplication
     */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = new CanAccessApplicationWithApplication();

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('provider')]
    public function testIsValid(mixed $canAccess, mixed $expected): void
    {
        /** @var CommandInterface $dto */
        $dto = m::mock(CommandInterface::class);
        $dto->shouldAllowMockingMethod('getApplication')->expects('getApplication')->withNoArgs()->andReturn(111);

        $this->setIsValid('canAccessApplication', [111], $canAccess);

        $this->assertSame($expected, $this->sut->isValid($dto));
    }

    public static function provider(): \Iterator
    {
        yield [true, true];
        yield [false, false];
    }
}
