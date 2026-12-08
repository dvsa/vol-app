<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits;

use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Service\Permits\Availability\CandidatePermitsGrantabilityChecker;
use Dvsa\Olcs\Api\Service\Permits\Availability\EmissionsCategoriesGrantabilityChecker;
use Dvsa\Olcs\Api\Service\Permits\GrantabilityChecker;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use RuntimeException;

/**
 * GrantabilityCheckerTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class GrantabilityCheckerTest extends MockeryTestCase
{
    private IrhpApplication&m\MockInterface $irhpApplication;

    private EmissionsCategoriesGrantabilityChecker&m\MockInterface $emissionsCategoriesGrantabilityChecker;

    private CandidatePermitsGrantabilityChecker&m\MockInterface $candidatePermitsGrantabilityChecker;

    private GrantabilityChecker $grantabilityChecker;

    #[\Override]
    public function setUp(): void
    {
        $this->irhpApplication = m::mock(IrhpApplication::class);

        $this->emissionsCategoriesGrantabilityChecker = m::mock(EmissionsCategoriesGrantabilityChecker::class);

        $this->candidatePermitsGrantabilityChecker = m::mock(CandidatePermitsGrantabilityChecker::class);

        $this->grantabilityChecker = new GrantabilityChecker(
            $this->emissionsCategoriesGrantabilityChecker,
            $this->candidatePermitsGrantabilityChecker
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTrueFalse')]
    public function testIsGrantableEmissionsCategories(mixed $isGrantable): void
    {
        $this->irhpApplication->expects('getAllocationMode')
            ->withNoArgs()
            ->andReturn(IrhpPermitStock::ALLOCATION_MODE_EMISSIONS_CATEGORIES);
        $this->irhpApplication->expects('getBusinessProcess')
            ->withNoArgs()
            ->andReturn(new RefData(RefData::BUSINESS_PROCESS_APGG));

        $this->emissionsCategoriesGrantabilityChecker->shouldReceive('isGrantable')
            ->with($this->irhpApplication)
            ->once()
            ->andReturn($isGrantable);

        $this->assertSame(
            $isGrantable,
            $this->grantabilityChecker->isGrantable($this->irhpApplication)
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTrueFalse')]
    public function testIsGrantableCandidatePermits(mixed $isGrantable): void
    {
        $this->irhpApplication->expects('getAllocationMode')
            ->withNoArgs()
            ->andReturn(IrhpPermitStock::ALLOCATION_MODE_CANDIDATE_PERMITS);
        $this->irhpApplication->expects('getBusinessProcess')
            ->withNoArgs()
            ->andReturn(new RefData(RefData::BUSINESS_PROCESS_APGG));

        $this->candidatePermitsGrantabilityChecker->shouldReceive('isGrantable')
            ->with($this->irhpApplication)
            ->once()
            ->andReturn($isGrantable);

        $this->assertSame(
            $isGrantable,
            $this->grantabilityChecker->isGrantable($this->irhpApplication)
        );
    }

    public static function dpTrueFalse(): \Iterator
    {
        yield [true];
        yield [false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpExceptionUnsupportedBusinessProcess')]
    public function testExceptionUnsupportedBusinessProcess(mixed $businessProcess): void
    {
        $this->irhpApplication->expects('getBusinessProcess')
            ->withNoArgs()
            ->andReturn(new RefData($businessProcess));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('GrantabilityChecker is only implemented for APGG');

        $this->grantabilityChecker->isGrantable($this->irhpApplication);
    }

    public static function dpExceptionUnsupportedBusinessProcess(): \Iterator
    {
        yield [RefData::BUSINESS_PROCESS_AG];
        yield [RefData::BUSINESS_PROCESS_APG];
        yield [RefData::BUSINESS_PROCESS_APSG];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpExceptionUnsupportedAllocationMode')]
    public function testExceptionUnsupportedAllocationMode(mixed $allocationMode): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to grant application due to unsupported allocation mode');

        $this->irhpApplication->expects('getAllocationMode')
            ->withNoArgs()
            ->andReturn($allocationMode);
        $this->irhpApplication->expects('getBusinessProcess')
            ->withNoArgs()
            ->andReturn(new RefData(RefData::BUSINESS_PROCESS_APGG));

        $this->grantabilityChecker->isGrantable($this->irhpApplication);
    }

    public static function dpExceptionUnsupportedAllocationMode(): \Iterator
    {
        yield [IrhpPermitStock::ALLOCATION_MODE_STANDARD];
        yield [IrhpPermitStock::ALLOCATION_MODE_STANDARD_WITH_EXPIRY];
    }
}
