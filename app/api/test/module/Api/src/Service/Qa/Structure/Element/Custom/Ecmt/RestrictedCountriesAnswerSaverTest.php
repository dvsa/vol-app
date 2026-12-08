<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\Element\Custom\Ecmt;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Domain\Repository\Country as CountryRepository;
use Dvsa\Olcs\Api\Domain\Repository\IrhpApplication as IrhpApplicationRepository;
use Dvsa\Olcs\Api\Entity\ContactDetails\Country;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationStep as ApplicationStepEntity;
use Dvsa\Olcs\Api\Entity\Generic\Question;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication as IrhpApplicationEntity;
use Dvsa\Olcs\Api\Service\Permits\Common\StockBasedRestrictedCountryIdsProvider;
use Dvsa\Olcs\Api\Service\Qa\AnswerSaver\GenericAnswerWriter;
use Dvsa\Olcs\Api\Service\Qa\Common\ArrayCollectionFactory;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Ecmt\RestrictedCountriesAnswerSaver;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\NamedAnswerFetcher;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;

/**
 * RestrictedCountriesAnswerSaverTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class RestrictedCountriesAnswerSaverTest extends MockeryTestCase
{
    private ApplicationStepEntity&m\MockInterface $applicationStep;

    private IrhpApplicationEntity&m\MockInterface $irhpApplication;

    private QaContext&m\MockInterface $qaContext;

    private ArrayCollection&m\MockInterface $arrayCollection;

    private IrhpApplicationRepository&m\MockInterface $irhpApplicationRepo;

    private NamedAnswerFetcher&m\MockInterface $namedAnswerFetcher;

    private GenericAnswerWriter&m\MockInterface $genericAnswerWriter;

    private StockBasedRestrictedCountryIdsProvider&m\MockInterface $stockBasedRestrictedCountryIdsProvider;

    private RestrictedCountriesAnswerSaver $restrictedCountriesAnswerSaver;

    #[\Override]
    public function setUp(): void
    {
        $this->applicationStep = m::mock(ApplicationStepEntity::class);

        $this->irhpApplication = m::mock(IrhpApplicationEntity::class);

        $this->qaContext = m::mock(QaContext::class);
        $this->qaContext->expects('getApplicationStepEntity')
            ->withNoArgs()
            ->andReturn($this->applicationStep);
        $this->qaContext->expects('getQaEntity')
            ->withNoArgs()
            ->andReturn($this->irhpApplication);

        $this->arrayCollection = m::mock(ArrayCollection::class);

        $this->irhpApplicationRepo = m::mock(IrhpApplicationRepository::class);

        $countryRepo = m::mock(CountryRepository::class);

        $arrayCollectionFactory = m::mock(ArrayCollectionFactory::class);
        $arrayCollectionFactory->expects('create')
            ->withNoArgs()
            ->andReturn($this->arrayCollection);

        $this->namedAnswerFetcher = m::mock(NamedAnswerFetcher::class);

        $this->genericAnswerWriter = m::mock(GenericAnswerWriter::class);

        $this->stockBasedRestrictedCountryIdsProvider = m::mock(StockBasedRestrictedCountryIdsProvider::class);

        $this->restrictedCountriesAnswerSaver = new RestrictedCountriesAnswerSaver(
            $this->irhpApplicationRepo,
            $countryRepo,
            $arrayCollectionFactory,
            $this->namedAnswerFetcher,
            $this->genericAnswerWriter,
            $this->stockBasedRestrictedCountryIdsProvider
        );
    }

    public function testSaveWhenYes(): void
    {
        $stockId = 81;

        $selectedCountry1Code = 'HU';
        $selectedCountry1Reference = m::mock(Country::class);

        $selectedCountry2Code = 'IT';
        $selectedCountry2Reference = m::mock(Country::class);

        $restrictedCountries = 'Y';
        $selectedRestrictedCountries = ['HU', 'IT'];

        $postData = [
            'qa' => [
                'fieldset12' => [
                    'restrictedCountries' => $restrictedCountries,
                    'yesContent' => $selectedRestrictedCountries
                ]
            ]
        ];

        $this->namedAnswerFetcher->expects('fetch')
            ->with($this->applicationStep, $postData, 'restrictedCountries')
            ->andReturn($restrictedCountries);
        $this->namedAnswerFetcher->expects('fetch')
            ->with($this->applicationStep, $postData, 'yesContent')
            ->andReturn($selectedRestrictedCountries);

        $this->irhpApplicationRepo->expects('getReference')
            ->with(Country::class, $selectedCountry1Code)
            ->andReturn($selectedCountry1Reference);
        $this->irhpApplicationRepo->expects('getReference')
            ->with(Country::class, $selectedCountry2Code)
            ->andReturn($selectedCountry2Reference);

        $this->arrayCollection->shouldReceive('add')
            ->with($selectedCountry1Reference)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();
        $this->arrayCollection->shouldReceive('add')
            ->with($selectedCountry2Reference)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $firstIrhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $this->irhpApplication
            ->expects('getFirstIrhpPermitApplication')
            ->withNoArgs()
            ->andReturn($firstIrhpPermitApplication);
        $irhpPermitWindow = m::mock();
        $firstIrhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getId')->withNoArgs()
            ->andReturn($stockId);

        $this->irhpApplication->shouldReceive('updateCountries')
            ->with($this->arrayCollection)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->irhpApplicationRepo->shouldReceive('save')
            ->with($this->irhpApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->genericAnswerWriter->shouldReceive('write')
            ->with(
                $this->qaContext,
                true,
                Question::QUESTION_TYPE_BOOLEAN
            )
            ->once()
            ->andReturnNull();

        $this->stockBasedRestrictedCountryIdsProvider->expects('getIds')
            ->with($stockId)
            ->andReturn(['GR', 'HU', 'IT', 'RU']);

        $this->restrictedCountriesAnswerSaver->save($this->qaContext, $postData);
    }

    public function testSaveWhenNo(): void
    {
        $restrictedCountries = 'N';
        $selectedRestrictedCountries = null;

        $postData = [
            'qa' => [
                'fieldset12' => [
                    'restrictedCountries' => $restrictedCountries,
                    'yesContent' => null
                ]
            ]
        ];

        $this->namedAnswerFetcher->expects('fetch')
            ->with($this->applicationStep, $postData, 'restrictedCountries')
            ->andReturn($restrictedCountries);

        $this->irhpApplication->shouldReceive('updateCountries')
            ->with($this->arrayCollection)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->irhpApplicationRepo->shouldReceive('save')
            ->with($this->irhpApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->genericAnswerWriter->shouldReceive('write')
            ->with(
                $this->qaContext,
                false,
                Question::QUESTION_TYPE_BOOLEAN
            )
            ->once()
            ->andReturnNull();

        $this->restrictedCountriesAnswerSaver->save($this->qaContext, $postData);
    }
}
