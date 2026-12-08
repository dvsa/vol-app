<?php

declare(strict_types=1);

/**
 * Modify List Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\Validation\Handlers\Vehicle\Application;

use Dvsa\Olcs\Transfer\Command\CommandInterface;
use Dvsa\OlcsTest\Api\Domain\Validation\Handlers\AbstractHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\Validation\Handlers\Vehicle\Application\ModifyList;

/**
 * Modify List Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ModifyListTest extends AbstractHandlerTestCase
{
    /**
     * @var ModifyList
     */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = new ModifyList();

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('provider')]
    public function testIsValid(mixed $canAccessApplication, mixed $canAccess1, mixed $canAccess2, mixed $expected): void
    {
        /** @var CommandInterface $dto */
        $dto = m::mock(CommandInterface::class);
        $dto->shouldAllowMockingMethod('getIds')->shouldReceive('getIds')->withNoArgs()->andReturn([111, 222]);
        $dto->shouldAllowMockingMethod('getApplication')->expects('getApplication')->withNoArgs()->andReturn(123);

        $this->setIsValid('canAccessApplication', [123], $canAccessApplication);
        $this->setIsValid('canAccessLicenceVehicle', [111], $canAccess1);
        $this->setIsValid('canAccessLicenceVehicle', [222], $canAccess2);

        $this->assertSame($expected, $this->sut->isValid($dto));
    }

    public static function provider(): \Iterator
    {
        yield [true, true, true, true];
        yield [false, true, true, false];
        yield [true, false, false, false];
        yield [true, false, true, false];
        yield [true, true, false, false];
    }
}
