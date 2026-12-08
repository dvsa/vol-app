<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\CandidatePermits;

use Dvsa\Olcs\Api\Domain\Repository\IrhpCandidatePermit as IrhpCandidatePermitRepository;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpCandidatePermit;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitRange;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Service\Permits\Allocate\EmissionsStandardCriteria;
use Dvsa\Olcs\Api\Service\Permits\Allocate\EmissionsStandardCriteriaFactory;
use Dvsa\Olcs\Api\Service\Permits\CandidatePermits\ApggCandidatePermitFactory;
use Dvsa\Olcs\Api\Service\Permits\CandidatePermits\ApggEmissionsCatCandidatePermitsCreator;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;

/**
 * ApggEmissionsCatCandidatePermitsCreatorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
final class ApggEmissionsCatCandidatePermitsCreatorTest extends MockeryTestCase
{
    private IrhpPermitApplication&m\MockInterface $irhpPermitApplication;

    private IrhpApplication&m\MockInterface $irhpApplication;

    private ApggCandidatePermitFactory&m\MockInterface $apggCandidatePermitFactory;

    private IrhpCandidatePermitRepository&m\MockInterface $irhpCandidatePermitRepo;

    private EmissionsStandardCriteriaFactory&m\MockInterface $emissionsStandardCriteriaFactory;

    private ApggEmissionsCatCandidatePermitsCreator $apggEmissionsCatCandidatePermitsCreator;

    #[\Override]
    public function setUp(): void
    {
        $this->irhpPermitApplication = m::mock(IrhpPermitApplication::class);

        $this->irhpApplication = m::mock(IrhpApplication::class);
        $this->irhpApplication->expects('getFirstIrhpPermitApplication')->withNoArgs()
            ->andReturn($this->irhpPermitApplication);

        $this->apggCandidatePermitFactory = m::mock(ApggCandidatePermitFactory::class);

        $this->irhpCandidatePermitRepo = m::mock(IrhpCandidatePermitRepository::class);

        $this->emissionsStandardCriteriaFactory = m::mock(EmissionsStandardCriteriaFactory::class);

        $this->apggEmissionsCatCandidatePermitsCreator = new ApggEmissionsCatCandidatePermitsCreator(
            $this->apggCandidatePermitFactory,
            $this->irhpCandidatePermitRepo,
            $this->emissionsStandardCriteriaFactory
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpEmissionsCategories')]
    public function testCreateOneOrMoreRequired(mixed $emissionsCategoryId): void
    {
        $permitsRequired = 3;

        $this->irhpPermitApplication->expects('getRequiredPermitsByEmissionsCategory')
            ->with($emissionsCategoryId)
            ->andReturn($permitsRequired);

        $irhpPermitRange = m::mock(IrhpPermitRange::class);

        $emissionsStandardCriteria = m::mock(EmissionsStandardCriteria::class);

        $this->emissionsStandardCriteriaFactory->expects('create')
            ->with($emissionsCategoryId)
            ->andReturn($emissionsStandardCriteria);

        $associatedStock = m::mock(IrhpPermitStock::class);
        $this->irhpApplication->expects('getAssociatedStock')->withNoArgs()->andReturn($associatedStock);
        $associatedStock->expects('getFirstAvailableRangePreferWithNoCountries')
            ->with($emissionsStandardCriteria)
            ->andReturn($irhpPermitRange);

        $irhpCandidatePermit1 = m::mock(IrhpCandidatePermit::class);
        $irhpCandidatePermit2 = m::mock(IrhpCandidatePermit::class);
        $irhpCandidatePermit3 = m::mock(IrhpCandidatePermit::class);

        $this->irhpCandidatePermitRepo->shouldReceive('save')
            ->with($irhpCandidatePermit1)
            ->once()
            ->andReturnNull();
        $this->irhpCandidatePermitRepo->shouldReceive('save')
            ->with($irhpCandidatePermit2)
            ->once()
            ->andReturnNull();
        $this->irhpCandidatePermitRepo->shouldReceive('save')
            ->with($irhpCandidatePermit3)
            ->once()
            ->andReturnNull();

        $this->apggCandidatePermitFactory->shouldReceive('create')
            ->with($this->irhpPermitApplication, $irhpPermitRange)
            ->times($permitsRequired)
            ->andReturn($irhpCandidatePermit1, $irhpCandidatePermit2, $irhpCandidatePermit3);

        $this->apggEmissionsCatCandidatePermitsCreator->createIfRequired($this->irhpApplication, $emissionsCategoryId);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpEmissionsCategories')]
    public function testZeroRequired(mixed $emissionsCategoryId): void
    {
        $permitsRequired = 0;

        $this->irhpPermitApplication->expects('getRequiredPermitsByEmissionsCategory')
            ->with($emissionsCategoryId)
            ->andReturn($permitsRequired);

        $this->apggEmissionsCatCandidatePermitsCreator->createIfRequired($this->irhpApplication, $emissionsCategoryId);
    }

    public static function dpEmissionsCategories(): \Iterator
    {
        yield [RefData::EMISSIONS_CATEGORY_EURO5_REF];
        yield [RefData::EMISSIONS_CATEGORY_EURO6_REF];
    }
}
