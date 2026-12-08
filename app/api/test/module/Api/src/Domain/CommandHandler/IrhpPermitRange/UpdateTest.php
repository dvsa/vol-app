<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\IrhpPermitRange;

use Mockery as m;
use Dvsa\Olcs\Api\Domain\CommandHandler\IrhpPermitRange\Update as UpdateHandler;
use Dvsa\Olcs\Api\Domain\Repository\Country as CountryRepo;
use Dvsa\Olcs\Api\Domain\Repository\IrhpPermitRange as PermitRangeRepo;
use Dvsa\Olcs\Api\Domain\Repository\IrhpPermitStock as PermitStockRepo;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Transfer\Command\IrhpPermitRange\Update as UpdateCmd;
use Dvsa\Olcs\Api\Entity\ContactDetails\Country;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitRange as PermitRangeEntity;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitType;
use Dvsa\Olcs\Api\Entity\Traits\ProcessDateTrait;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;

/**
 * Update IrhpPermitRange Test
 *
 * @author Scott Callaway <scott.callaway@capgemini.com>
 */
final class UpdateTest extends AbstractCommandHandlerTestCase
{
    use ProcessDateTrait;

    public function setUp(): void
    {
        $this->sut = new UpdateHandler();
        $this->mockRepo('Country', CountryRepo::class);
        $this->mockRepo('IrhpPermitRange', PermitRangeRepo::class);
        $this->mockRepo('IrhpPermitStock', PermitStockRepo::class);

        parent::setUp();
    }

    #[\Override]
    protected function initReferences(): void
    {
        $this->refData = [
            RefData::EMISSIONS_CATEGORY_EURO5_REF,
            RefData::EMISSIONS_CATEGORY_EURO6_REF,
            RefData::EMISSIONS_CATEGORY_NA_REF,
            RefData::JOURNEY_SINGLE,
        ];

        $this->references = [
            Country::class => [
                Country::ID_FRANCE => m::mock(Country::class),
            ]
        ];

        parent::initReferences();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpShortTermAnnualTypeCombinations')]
    public function testHandleCommand(mixed $isEcmtShortTerm, mixed $isEcmtAnnual, mixed $isBilateral): void
    {
        $id = 1;
        $cmdData = [
            'irhpPermitStock' => '1',
            'emissionsCategory' => RefData::EMISSIONS_CATEGORY_EURO6_REF,
            'prefix' => 'UK',
            'fromNo' => 1,
            'toNo' => 100,
            'ssReserve' => 0,
            'lostReplacement' => 0,
            'countrys' => [Country::ID_FRANCE],
            'journey' => RefData::JOURNEY_SINGLE,
            'cabotage' => '0',
        ];

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isEcmtShortTerm')->withNoArgs()->andReturn($isEcmtShortTerm);
        $irhpPermitType->shouldReceive('isEcmtAnnual')->withNoArgs()->andReturn($isEcmtAnnual);
        $irhpPermitType->expects('isBilateral')->withNoArgs()->andReturn($isBilateral);

        $stock = m::mock(IrhpPermitStock::class)->makePartial();
        $stock->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);

        $command = UpdateCmd::create($cmdData);

        $entity = m::mock(PermitRangeEntity::class);

        $this->repoMap['IrhpPermitStock']
            ->expects('fetchById')
            ->with($command->getIrhpPermitStock())
            ->andReturn($stock);

        $entity->expects('update')
            ->with(
                $stock,
                $this->refData[RefData::EMISSIONS_CATEGORY_EURO6_REF],
                'UK',
                '1',
                '100',
                '0',
                '0',
                [$this->references[Country::class][Country::ID_FRANCE]],
                $this->refData[RefData::JOURNEY_SINGLE],
                0
            )
            ->andReturn(m::mock(PermitRangeEntity::class));

        $entity->shouldReceive('getId')->withNoArgs()
            ->twice()
            ->andReturn($id);

        $this->repoMap['IrhpPermitRange']
            ->shouldReceive('fetchUsingId')
            ->once()
            ->with($command)
            ->andReturn($entity);

        $this->repoMap['IrhpPermitRange']->expects('findOverlappingRangesByType')
        ->andReturn([]);

        $this->repoMap['IrhpPermitRange']
            ->shouldReceive('save')
            ->once()
            ->with($entity)
            ->andReturnNull();

        $result = $this->sut->handleCommand($command);

        $expected = [
            'id' => ['Irhp Permit Range' => $id],
            'messages' => ["Irhp Permit Range '" . $id . "' updated"]
        ];

        $this->assertEquals($expected, $result->toArray());
    }

    /**
     * Test for overlapping IRHP Permit Ranges - no values are asserted as this tests to ensure that a validation
     * exception is thrown.
     */
    public function testHandleOverlap(): void
    {
        $this->expectException(\Dvsa\Olcs\Api\Domain\Exception\ValidationException::class);
        $cmdData = [
            'irhpPermitStock' => '1',
            'emissionsCategory' => RefData::EMISSIONS_CATEGORY_EURO6_REF,
            'prefix' => 'UK',
            'fromNo' => '1',
            'toNo' => '100',
            'isReserve' => '0',
            'isReplacement' => '0',
            'countrys' => [],
            'journey' => RefData::JOURNEY_SINGLE,
            'cabotage' => '0',
        ];

        $entity = m::mock(PermitRangeEntity::class);

        $command = UpdateCmd::create($cmdData);

        $this->repoMap['IrhpPermitRange']
            ->shouldReceive('fetchUsingId')
            ->once()
            ->with($command)
            ->andReturn($entity);

        $this->repoMap['IrhpPermitRange']
            ->expects('findOverlappingRangesByType')
            ->with(
                $cmdData['irhpPermitStock'],
                $cmdData['prefix'],
                $cmdData['fromNo'],
                $cmdData['toNo'],
                $entity
            )
            ->andReturn([m::mock(PermitRangeEntity::class)]);

        $this->sut->handleCommand($command);
    }

    public function testHandleCommandBilateralNoJourney(): void
    {
        $this->expectException(\Dvsa\Olcs\Api\Domain\Exception\ValidationException::class);

        $cmdData = [
            'irhpPermitStock' => '1',
            'emissionsCategory' => RefData::EMISSIONS_CATEGORY_EURO6_REF,
            'prefix' => 'UK',
            'fromNo' => '1',
            'toNo' => '100',
            'isReserve' => '0',
            'isReplacement' => '0',
            'countrys' => [],
            'cabotage' => '0',
        ];

        $entity = m::mock(PermitRangeEntity::class);

        $command = UpdateCmd::create($cmdData);

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isEcmtShortTerm')->withNoArgs()->andReturn(false);
        $irhpPermitType->expects('isEcmtAnnual')->withNoArgs()->andReturn(false);
        $irhpPermitType->expects('isBilateral')->withNoArgs()->andReturn(true);

        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitStock->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);

        $this->repoMap['IrhpPermitStock']
            ->expects('fetchById')->with(1)
            ->andReturn($irhpPermitStock);

        $this->repoMap['IrhpPermitRange']
            ->shouldReceive('fetchUsingId')
            ->once()
            ->with($command)
            ->andReturn($entity);

        $this->repoMap['IrhpPermitRange']
            ->expects('findOverlappingRangesByType')
            ->with(
                $cmdData['irhpPermitStock'],
                $cmdData['prefix'],
                $cmdData['fromNo'],
                $cmdData['toNo'],
                $entity
            )
            ->andReturn([]);

        $this->sut->handleCommand($command);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpShortTermAnnualTypeCombinations')]
    public function testHandleCommandBadEcmtEmissionsCategory(mixed $isEcmtShortTerm, mixed $isEcmtAnnual, mixed $isBilateral): void
    {
        $this->expectException(\Dvsa\Olcs\Api\Domain\Exception\ValidationException::class);
        $cmdData = [
            'irhpPermitStock' => '1',
            'emissionsCategory' => RefData::EMISSIONS_CATEGORY_NA_REF,
            'prefix' => 'UK',
            'fromNo' => '1',
            'toNo' => '100',
            'isReserve' => '0',
            'isReplacement' => '0',
            'countrys' => [],
            'journey' => RefData::JOURNEY_SINGLE,
            'cabotage' => '0',
        ];

        $command = UpdateCmd::create($cmdData);

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpPermitType->expects('isEcmtShortTerm')->withNoArgs()->andReturn($isEcmtShortTerm);
        $irhpPermitType->shouldReceive('isEcmtAnnual')->withNoArgs()->andReturn($isEcmtAnnual);

        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitStock->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);

        $this->repoMap['IrhpPermitStock']
            ->expects('fetchById')->with(1)
            ->andReturn($irhpPermitStock);

        $entity = m::mock(PermitRangeEntity::class);

        $this->repoMap['IrhpPermitRange']
            ->shouldReceive('fetchUsingId')
            ->once()
            ->with($command)
            ->andReturn($entity);

        $this->repoMap['IrhpPermitRange']
            ->expects('findOverlappingRangesByType')
            ->with(
                $cmdData['irhpPermitStock'],
                $cmdData['prefix'],
                $cmdData['fromNo'],
                $cmdData['toNo'],
                $entity
            )
            ->andReturn([]);

        $this->sut->handleCommand($command);
    }

    public static function dpShortTermAnnualTypeCombinations(): \Iterator
    {
        yield [true, false, false];
        yield [false, true, false];
    }
}
