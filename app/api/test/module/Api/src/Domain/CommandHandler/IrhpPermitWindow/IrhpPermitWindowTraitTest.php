<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\IrhpPermitWindow;

use Dvsa\Olcs\Api\Domain\Exception\ValidationException;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationPathGroup;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitType;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
final class IrhpPermitWindowTraitTest extends AbstractCommandHandlerTestCase
{
    /** @var IrhpPermitWindowTraitStub $sut */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = new IrhpPermitWindowTraitStub();

        parent::setUp();
    }

    public function testValidateStockRangesNonBilateral(): void
    {
        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitStock->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('isBilateral')
            ->withNoArgs()
            ->andReturnFalse();

        $this->sut->validateStockRanges($irhpPermitStock);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpValidateStockRangesBilateral')]
    public function testValidateStockRangesBilateral(
        mixed $isBilateralCabotageOnly,
        mixed $isBilateralStandardOnly,
        mixed $isBilateralStandardAndCabotage,
        mixed $hasCabotageRange,
        mixed $hasStandardRange,
        mixed $expectedErr
    ): void {
        $applicationPathGroup = m::mock(ApplicationPathGroup::class);
        $applicationPathGroup->expects('isBilateralCabotageOnly')
            ->withNoArgs()
            ->andReturn($isBilateralCabotageOnly)
            ->shouldReceive('isBilateralStandardOnly')
            ->withNoArgs()
            ->andReturn($isBilateralStandardOnly)
            ->shouldReceive('isBilateralStandardAndCabotage')
            ->withNoArgs()
            ->andReturn($isBilateralStandardAndCabotage);

        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitStock->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('isBilateral')
            ->withNoArgs()
            ->andReturnTrue();
        $irhpPermitStock->expects('getApplicationPathGroup')
            ->withNoArgs()
            ->andReturn($applicationPathGroup)
            ->shouldReceive('hasCabotageRange')
            ->withNoArgs()->once()
            ->andReturn($hasCabotageRange)
            ->shouldReceive('hasStandardRange')
            ->withNoArgs()->once()
            ->andReturn($hasStandardRange);

        if (isset($expectedErr)) {
            $this->expectException(ValidationException::class);
            $this->expectExceptionMessage($expectedErr);
        }

        $this->sut->validateStockRanges($irhpPermitStock);
    }

    public static function dpValidateStockRangesBilateral(): \Iterator
    {
        yield [
            'isBilateralCabotageOnly' => false,
            'isBilateralStandardOnly' => false,
            'isBilateralStandardAndCabotage' => false,
            'hasCabotageRange' => false,
            'hasStandardRange' => false,
            'expectedErr' => null,
        ];
        // isBilateralCabotageOnly
        yield [
            'isBilateralCabotageOnly' => true,
            'isBilateralStandardOnly' => false,
            'isBilateralStandardAndCabotage' => false,
            'hasCabotageRange' => false,
            'hasStandardRange' => false,
            'expectedErr' => 'ERR_IRHP_BIL_CAB_ONLY_STOCK_WITHOUT_CAB_RANGE',
        ];
        yield [
            'isBilateralCabotageOnly' => true,
            'isBilateralStandardOnly' => false,
            'isBilateralStandardAndCabotage' => false,
            'hasCabotageRange' => true,
            'hasStandardRange' => false,
            'expectedErr' => null,
        ];
        yield [
            'isBilateralCabotageOnly' => true,
            'isBilateralStandardOnly' => false,
            'isBilateralStandardAndCabotage' => false,
            'hasCabotageRange' => true,
            'hasStandardRange' => true,
            'expectedErr' => 'ERR_IRHP_BIL_CAB_ONLY_STOCK_WITH_STD_RANGE',
        ];
        yield [
            'isBilateralCabotageOnly' => true,
            'isBilateralStandardOnly' => false,
            'isBilateralStandardAndCabotage' => false,
            'hasCabotageRange' => false,
            'hasStandardRange' => true,
            'expectedErr' => 'ERR_IRHP_BIL_CAB_ONLY_STOCK_WITHOUT_CAB_RANGE_WITH_STD_RANGE',
        ];
        // isBilateralStandardOnly
        yield [
            'isBilateralCabotageOnly' => false,
            'isBilateralStandardOnly' => true,
            'isBilateralStandardAndCabotage' => false,
            'hasCabotageRange' => false,
            'hasStandardRange' => false,
            'expectedErr' => 'ERR_IRHP_BIL_STD_ONLY_STOCK_WITHOUT_STD_RANGE',
        ];
        yield [
            'isBilateralCabotageOnly' => false,
            'isBilateralStandardOnly' => true,
            'isBilateralStandardAndCabotage' => false,
            'hasCabotageRange' => true,
            'hasStandardRange' => false,
            'expectedErr' => 'ERR_IRHP_BIL_STD_ONLY_STOCK_WITHOUT_STD_RANGE_WITH_CAB_RANGE',
        ];
        yield [
            'isBilateralCabotageOnly' => false,
            'isBilateralStandardOnly' => true,
            'isBilateralStandardAndCabotage' => false,
            'hasCabotageRange' => true,
            'hasStandardRange' => true,
            'expectedErr' => 'ERR_IRHP_BIL_STD_ONLY_STOCK_WITH_CAB_RANGE',
        ];
        yield [
            'isBilateralCabotageOnly' => false,
            'isBilateralStandardOnly' => true,
            'isBilateralStandardAndCabotage' => false,
            'hasCabotageRange' => false,
            'hasStandardRange' => true,
            'expectedErr' => null,
        ];
        // isBilateralStandardAndCabotage
        yield [
            'isBilateralCabotageOnly' => false,
            'isBilateralStandardOnly' => false,
            'isBilateralStandardAndCabotage' => true,
            'hasCabotageRange' => false,
            'hasStandardRange' => false,
            'expectedErr' => 'ERR_IRHP_BIL_STD_AND_CAB_STOCK_WITHOUT_STD_RANGE_WITHOUT_CAB_RANGE',
        ];
        yield [
            'isBilateralCabotageOnly' => false,
            'isBilateralStandardOnly' => false,
            'isBilateralStandardAndCabotage' => true,
            'hasCabotageRange' => true,
            'hasStandardRange' => false,
            'expectedErr' => 'ERR_IRHP_BIL_STD_AND_CAB_STOCK_WITHOUT_STD_RANGE',
        ];
        yield [
            'isBilateralCabotageOnly' => false,
            'isBilateralStandardOnly' => false,
            'isBilateralStandardAndCabotage' => true,
            'hasCabotageRange' => true,
            'hasStandardRange' => true,
            'expectedErr' => null,
        ];
        yield [
            'isBilateralCabotageOnly' => false,
            'isBilateralStandardOnly' => false,
            'isBilateralStandardAndCabotage' => true,
            'hasCabotageRange' => false,
            'hasStandardRange' => true,
            'expectedErr' => 'ERR_IRHP_BIL_STD_AND_CAB_STOCK_WITH_CAB_RANGE',
        ];
    }
}
