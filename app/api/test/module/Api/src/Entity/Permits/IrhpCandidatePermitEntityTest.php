<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Entity\Permits;

use Dvsa\Olcs\Api\Entity\Permits\IrhpCandidatePermit as Entity;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitRange;
use Dvsa\OlcsTest\Api\Entity\Abstracts\EntityTester;
use Dvsa\Olcs\Api\Domain\Exception\ForbiddenException;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication as IrhpPermitApplicationEntity;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitRange as IrhpPermitRangeEntity;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;

/**
 * IrhpCandidatePermit Entity Unit Tests
 *
 * Initially auto-generated but won't be overridden
 */
final class IrhpCandidatePermitEntityTest extends EntityTester
{
    /**
     * Define the entity to test
     *
     * @var string
     */
    protected $entityClass = Entity::class;

    public function testCreateNew(): void
    {
        $irhpPermitApplication = m::mock(IrhpPermitApplicationEntity::class);
        $requestedEmissionsCategory = new RefData(RefData::EMISSIONS_CATEGORY_EURO6_REF);
        $intensityOfUse = 1;
        $applicationScore = 2;

        $candidatePermit = Entity::createNew(
            $irhpPermitApplication,
            $requestedEmissionsCategory,
            $intensityOfUse,
            $applicationScore
        );

        $this->assertInstanceOf(Entity::class, $candidatePermit);
        $this->assertSame($irhpPermitApplication, $candidatePermit->getIrhpPermitApplication());
        $this->assertSame($requestedEmissionsCategory, $candidatePermit->getRequestedEmissionsCategory());
        $this->assertEquals($intensityOfUse, $candidatePermit->getIntensityOfUse());
        $this->assertEquals($applicationScore, $candidatePermit->getApplicationScore());
        $this->assertSame(0, $candidatePermit->getSuccessful());
        $this->assertSame(1, $candidatePermit->getWanted());
    }

    public function testCreateForApgg(): void
    {
        $irhpPermitApplication = m::mock(IrhpPermitApplicationEntity::class);

        $emissionsCategory = m::mock(RefData::class);

        $irhpPermitRange = m::mock(IrhpPermitRangeEntity::class);
        $irhpPermitRange->expects('getEmissionsCategory')->withNoArgs()
            ->andReturn($emissionsCategory);

        $candidatePermit = Entity::createForApgg($irhpPermitApplication, $irhpPermitRange);

        $this->assertInstanceOf(Entity::class, $candidatePermit);
        $this->assertSame($irhpPermitApplication, $candidatePermit->getIrhpPermitApplication());
        $this->assertSame($irhpPermitRange, $candidatePermit->getIrhpPermitRange());
        $this->assertSame($emissionsCategory, $candidatePermit->getAssignedEmissionsCategory());
        $this->assertSame(1, $candidatePermit->getSuccessful());
        $this->assertSame(1, $candidatePermit->getWanted());
    }

    public function testPrepareForScoring(): void
    {
        $requestedEmissionsCategory = new RefData(RefData::EMISSIONS_CATEGORY_EURO6_REF);

        $candidatePermit = Entity::createNew(m::mock(IrhpPermitApplicationEntity::class), $requestedEmissionsCategory);
        $candidatePermit->setSuccessful(1);
        $candidatePermit->setAssignedEmissionsCategory(RefData::EMISSIONS_CATEGORY_EURO6_REF);
        $candidatePermit->setIrhpPermitRange(m::mock(IrhpPermitRangeEntity::class));

        $candidatePermit->prepareForScoring();
        $this->assertSame(0, $candidatePermit->getSuccessful());
        $this->assertNull($candidatePermit->getIrhpPermitRange());
        $this->assertNull($candidatePermit->getAssignedEmissionsCategory());
    }

    public function testHasRandomizedScore(): void
    {
        $requestedEmissionsCategory = new RefData(RefData::EMISSIONS_CATEGORY_EURO6_REF);

        $candidatePermit = Entity::createNew(m::mock(IrhpPermitApplicationEntity::class), $requestedEmissionsCategory);

        $this->assertFalse($candidatePermit->hasRandomizedScore());
        $candidatePermit->setRandomizedScore(0.123);
        $this->assertTrue($candidatePermit->hasRandomizedScore());
    }

    public function testApplyRandomizedScore(): void
    {
        $deviationData = [
            'licenceData' => [
                'PD2737280' => [12, 15, 7]
            ],
            'meanDeviation' => 1.5
        ];

        $requestedEmissionsCategory = new RefData(RefData::EMISSIONS_CATEGORY_EURO6_REF);

        $candidatePermit = Entity::createNew(
            m::mock(IrhpPermitApplicationEntity::class),
            $requestedEmissionsCategory
        );

        $candidatePermit->applyRandomizedScore($deviationData, 'PD2737280');
        $this->assertNotNull($candidatePermit->getRandomFactor());
        $this->assertNotNull($candidatePermit->getRandomizedScore());
    }

    public function testApplyRange(): void
    {
        $requestedEmissionsCategory = new RefData(RefData::EMISSIONS_CATEGORY_EURO6_REF);

        $candidatePermit = Entity::createNew(
            m::mock(IrhpPermitApplicationEntity::class),
            $requestedEmissionsCategory
        );
        $candidatePermit->setAssignedEmissionsCategory(RefData::EMISSIONS_CATEGORY_EURO6_REF);

        $range = m::mock(IrhpPermitRangeEntity::class);
        $range->expects('getEmissionsCategory')->withNoArgs()
            ->andReturn(RefData::EMISSIONS_CATEGORY_EURO6_REF);

        $candidatePermit->applyRange($range);
        $this->assertSame($range, $candidatePermit->getIrhpPermitRange());
    }

    public function testApplyRangeExceptionOnEmissionsCategoryMismatch(): void
    {
        $requestedEmissionsCategory = new RefData(RefData::EMISSIONS_CATEGORY_EURO6_REF);

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(
            'A candidate permit can only be assigned to a range with a matching emissions category'
        );

        $candidatePermit = Entity::createNew(
            m::mock(IrhpPermitApplicationEntity::class),
            $requestedEmissionsCategory
        );
        $candidatePermit->setAssignedEmissionsCategory(RefData::EMISSIONS_CATEGORY_EURO5_REF);

        $range = m::mock(IrhpPermitRangeEntity::class);
        $range->expects('getEmissionsCategory')->withNoArgs()
            ->andReturn(RefData::EMISSIONS_CATEGORY_EURO6_REF);

        $candidatePermit->applyRange($range);
    }

    public function testMarkAsSuccessful(): void
    {
        $candidatePermit = m::mock(Entity::class)->makePartial();
        $candidatePermit->setSuccessful(0);

        $assignedEmissionsCategory = m::mock(RefData::class);
        $candidatePermit->markAsSuccessful($assignedEmissionsCategory);

        $this->assertSame(1, $candidatePermit->getSuccessful());
        $this->assertSame($assignedEmissionsCategory, $candidatePermit->getAssignedEmissionsCategory());
    }

    public function testMarkAsSuccessfulExceptionOnAlreadySuccessful(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(
            'This candidate permit has already been marked as successful'
        );

        $candidatePermit = m::mock(Entity::class)->makePartial();
        $candidatePermit->setSuccessful(1);

        $assignedEmissionsCategory = m::mock(RefData::class);
        $candidatePermit->markAsSuccessful($assignedEmissionsCategory);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('canDeleteProvider')]
    public function testCanDelete(mixed $isUc, mixed $expected): void
    {
        $irhpPermitApplication = m::mock(IrhpPermitApplicationEntity::class);

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpPermitApplication->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplication);
        $irhpApplication->expects('isUnderConsideration')->withNoArgs()
            ->andReturn($isUc);

        $emissionsCategory = m::mock(RefData::class);

        $entity = Entity::createNew(
            $irhpPermitApplication,
            $emissionsCategory
        );
        $this->assertSame($expected, $entity->canDelete());
    }

    public static function canDeleteProvider(): \Iterator
    {
        yield [true, true];
        yield [false, false];
    }

    public function testUpdateIrhpPermitRange(): void
    {
        $irhpPermitApplication = m::mock(IrhpPermitApplicationEntity::class);

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpPermitApplication->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplication);
        $irhpApplication->expects('isUnderConsideration')->withNoArgs()
            ->andReturn(true);

        $emissionsCategory = m::mock(RefData::class);

        $newRangeEmissionsCategory = m::mock(RefData::class);

        $newRange = m::mock(IrhpPermitRange::class);
        $newRange
            ->expects('getEmissionsCategory')->withNoArgs()
            ->andReturn($newRangeEmissionsCategory);

        $entity = Entity::createNew(
            $irhpPermitApplication,
            $emissionsCategory
        );

        $entity->updateIrhpPermitRange($newRange);
        $this->assertSame($newRange, $entity->getIrhpPermitRange());
        $this->assertSame($newRangeEmissionsCategory, $entity->getAssignedEmissionsCategory());
    }

    public function testUpdateIrhpPermitRangeWrongStatus(): void
    {
        $this->expectException(\Dvsa\Olcs\Api\Domain\Exception\ForbiddenException::class);

        $irhpPermitApplication = m::mock(IrhpPermitApplicationEntity::class);

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpPermitApplication->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplication);
        $irhpApplication->expects('isUnderConsideration')->withNoArgs()
            ->andReturn(false);

        $emissionsCategory = m::mock(RefData::class);
        $newRange = m::mock(IrhpPermitRange::class);

        $entity = Entity::createNew(
            $irhpPermitApplication,
            $emissionsCategory
        );

        $entity->updateIrhpPermitRange($newRange);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('isApplicationUnderConsiderationProvider')]
    public function testIsApplicationUnderConsideration(mixed $uc, mixed $expected): void
    {
        $irhpPermitApplication = m::mock(IrhpPermitApplicationEntity::class);

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpPermitApplication->shouldReceive('getIrhpApplication')->withNoArgs()->twice()->andReturn($irhpApplication);
        $irhpApplication->shouldReceive('isUnderConsideration')->withNoArgs()->twice()
            ->andReturn($uc);

        $emissionsCategory = m::mock(RefData::class);

        $entity = Entity::createNew(
            $irhpPermitApplication,
            $emissionsCategory
        );

        $entity->isApplicationUnderConsideration();
        $this->assertSame($expected, $entity->isApplicationUnderConsideration());
    }

    public static function isApplicationUnderConsiderationProvider(): \Iterator
    {
        yield [false, false];
        yield [true, true];
    }

    public function testReviveFromUnsuccessful(): void
    {
        $candidatePermit = m::mock(Entity::class)->makePartial();
        $candidatePermit->setSuccessful(1);
        $candidatePermit->setAssignedEmissionsCategory(m::mock(RefData::class));
        $candidatePermit->setIrhpPermitRange(m::mock(IrhpPermitRange::class));
        $candidatePermit->setRandomizedScore(1.5);
        $candidatePermit->setRandomFactor(0.25);

        $candidatePermit->reviveFromUnsuccessful();

        $this->assertSame(0, $candidatePermit->getSuccessful());
        $this->assertNull($candidatePermit->getAssignedEmissionsCategory());
        $this->assertNull($candidatePermit->getIrhpPermitRange());
        $this->assertNull($candidatePermit->getRandomizedScore());
        $this->assertNull($candidatePermit->getRandomFactor());
    }

    public function testUpdateWanted(): void
    {
        $candidatePermit = m::mock(Entity::class)->makePartial();
        $candidatePermit->setWanted(1);

        $candidatePermit->updateWanted(1);
        $this->assertSame(1, $candidatePermit->getWanted());

        $candidatePermit->updateWanted(0);
        $this->assertSame(0, $candidatePermit->getWanted());
    }
}
