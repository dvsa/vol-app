<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\ApplyRanges;

use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Entity\Permits\IrhpCandidatePermit;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitRange;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Service\Permits\ApplyRanges\EntityIdsExtractor;
use Dvsa\Olcs\Api\Service\Permits\ApplyRanges\ForCpProvider;
use Dvsa\Olcs\Api\Service\Permits\ApplyRanges\ForCpWithCountriesProvider;
use Dvsa\Olcs\Api\Service\Permits\ApplyRanges\ForCpWithNoCountriesProvider;
use Dvsa\Olcs\Api\Service\Permits\ApplyRanges\RangeSubsetGenerator;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\ContactDetails\Country;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;

/**
 * ForCpProviderTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class ForCpProviderTest extends MockeryTestCase
{
    private Result $result;

    private array $ranges;

    private array $rangeSubset;

    private IrhpCandidatePermit&m\MockInterface $irhpCandidatePermit;

    private ForCpWithCountriesProvider&m\MockInterface $forCpWithCountriesProvider;

    private ForCpWithNoCountriesProvider&m\MockInterface $forCpWithNoCountriesProvider;

    private EntityIdsExtractor&m\MockInterface $entityIdsExtractor;

    private ForCpProvider $forCpProvider;

    #[\Override]
    public function setUp(): void
    {
        $this->result = new Result();

        $this->ranges = [
            [
                'entity' => m::mock(IrhpPermitRange::class),
                'countryIds' => ['IT', 'RU'],
                'emissionsCategory' => RefData::EMISSIONS_CATEGORY_EURO6_REF,
                'permitsRemaining' => 20
            ],
            [
                'entity' => m::mock(IrhpPermitRange::class),
                'countryIds' => ['IT', 'RU'],
                'emissionsCategory' => RefData::EMISSIONS_CATEGORY_EURO5_REF,
                'permitsRemaining' => 20
            ]
        ];

        $this->rangeSubset = [
            [
                'entity' => m::mock(IrhpPermitRange::class),
                'countryIds' => ['IT', 'RU'],
                'emissionsCategory' => RefData::EMISSIONS_CATEGORY_EURO6_REF,
                'permitsRemaining' => 20
            ]
        ];

        $this->irhpCandidatePermit = m::mock(IrhpCandidatePermit::class);

        $this->forCpWithCountriesProvider = m::mock(ForCpWithCountriesProvider::class);

        $this->forCpWithNoCountriesProvider = m::mock(ForCpWithNoCountriesProvider::class);

        $this->entityIdsExtractor = m::mock(EntityIdsExtractor::class);

        $rangeSubsetGenerator = m::mock(RangeSubsetGenerator::class);
        $rangeSubsetGenerator->expects('generate')
            ->with($this->irhpCandidatePermit, $this->ranges)
            ->andReturn($this->rangeSubset);

        $this->forCpProvider = new ForCpProvider(
            $this->forCpWithCountriesProvider,
            $this->forCpWithNoCountriesProvider,
            $this->entityIdsExtractor,
            $rangeSubsetGenerator
        );
    }

    public function testSelectRangeForNoCountriesRequested(): void
    {
        $selectedRangeEntity = m::mock(IrhpPermitRange::class);

        $selectedRange = [
            'entity' => $selectedRangeEntity,
            'countryIds' => ['IT', 'RU'],
            'emissionsCategory' => RefData::EMISSIONS_CATEGORY_EURO6_REF,
            'permitsRemaining' => 20
        ];

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $this->irhpCandidatePermit
            ->expects('getIrhpPermitApplication')
            ->withNoArgs()
            ->andReturn($irhpPermitApplication);
        $irhpApplication = m::mock();
        $irhpPermitApplication->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplication);
        $countrys = m::mock();
        $irhpApplication->expects('getCountrys')->withNoArgs()->andReturn($countrys);
        $countrys->expects('getValues')->withNoArgs()
            ->andReturn([]);

        $this->forCpWithNoCountriesProvider->expects('selectRange')
            ->with($this->result, $this->rangeSubset)
            ->andReturn($selectedRange);

        $this->assertSame(
            $selectedRangeEntity,
            $this->forCpProvider->selectRange($this->result, $this->irhpCandidatePermit, $this->ranges)
        );

        $this->assertSame(
            ['    - has no countries'],
            $this->result->getMessages()
        );
    }

    public function testSelectRangeForOneOrMoreCountriesRequested(): void
    {
        $applicationCountries = [
            m::mock(Country::class),
            m::mock(Country::class)
        ];

        $applicationCountryIds = ['AT', 'GR'];

        $this->entityIdsExtractor->expects('getExtracted')
            ->with($applicationCountries)
            ->andReturn($applicationCountryIds);

        $selectedRangeEntity = m::mock(IrhpPermitRange::class);

        $selectedRange = [
            'entity' => $selectedRangeEntity,
            'countryIds' => ['IT', 'RU'],
            'emissionsCategory' => RefData::EMISSIONS_CATEGORY_EURO6_REF,
            'permitsRemaining' => 20
        ];

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $this->irhpCandidatePermit
            ->expects('getIrhpPermitApplication')
            ->withNoArgs()
            ->andReturn($irhpPermitApplication);
        $irhpApplication = m::mock();
        $irhpPermitApplication->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplication);
        $countrys = m::mock();
        $irhpApplication->expects('getCountrys')->withNoArgs()->andReturn($countrys);
        $countrys->expects('getValues')->withNoArgs()
            ->andReturn($applicationCountries);

        $this->forCpWithCountriesProvider->expects('selectRange')
            ->with($this->result, $this->rangeSubset, $applicationCountryIds)
            ->andReturn($selectedRange);

        $this->assertSame(
            $selectedRangeEntity,
            $this->forCpProvider->selectRange($this->result, $this->irhpCandidatePermit, $this->ranges)
        );

        $this->assertSame(
            ['    - has one or more countries: AT, GR'],
            $this->result->getMessages()
        );
    }
}
