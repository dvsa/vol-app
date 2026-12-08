<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\Element\Custom\Ecmt;

use Dvsa\Olcs\Api\Domain\Repository\Country as CountryRepository;
use Dvsa\Olcs\Api\Entity\Generic\Answer as AnswerEntity;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationStep as ApplicationStepEntity;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication as IrhpApplicationEntity;
use Dvsa\Olcs\Api\Service\Permits\Common\PermitTypeConfig;
use Dvsa\Olcs\Api\Service\Permits\Common\StockBasedPermitTypeConfigProvider;
use Dvsa\Olcs\Api\Service\Qa\AnswerSaver\GenericAnswerProvider;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Ecmt\RestrictedCountries;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Ecmt\RestrictedCountriesFactory;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Ecmt\RestrictedCountriesGenerator;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Ecmt\RestrictedCountry;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Ecmt\RestrictedCountryFactory;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\ElementGeneratorContext;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\ContactDetails\Country;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;

/**
 * RestrictedCountriesGeneratorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class RestrictedCountriesGeneratorTest extends MockeryTestCase
{
    public function testGenerate(): void
    {
        $yesNoValue = 1;

        $irhpPermitStockId = 43;

        $restrictedCountryIds = ['GR', 'HU', 'IT', 'RU'];
        $restrictedCountriesQuestionKey = 'restricted.countries.question.key';

        $yesNo = m::mock(AnswerEntity::class);
        $yesNo->expects('getValue')->withNoArgs()
            ->andReturn($yesNoValue);

        $irhpApplication = m::mock(IrhpApplicationEntity::class);
        $irhpApplication->expects('hasCountryId')
            ->with('GR')
            ->andReturn(true);
        $irhpApplication->expects('hasCountryId')
            ->with('HU')
            ->andReturn(false);
        $irhpApplication->expects('hasCountryId')
            ->with('IT')
            ->andReturn(true);
        $irhpApplication->expects('hasCountryId')
            ->with('RU')
            ->andReturn(false);
        $firstIrhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpApplication
            ->expects('getFirstIrhpPermitApplication')
            ->withNoArgs()
            ->andReturn($firstIrhpPermitApplication);
        $irhpPermitWindow = m::mock();
        $firstIrhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getId')->withNoArgs()
            ->andReturn($irhpPermitStockId);

        $applicationStep = m::mock(ApplicationStepEntity::class);

        $qaContext = m::mock(QaContext::class);

        $elementGeneratorContext = m::mock(ElementGeneratorContext::class);
        $elementGeneratorContext->expects('getQaEntity')
            ->withNoArgs()
            ->andReturn($irhpApplication);
        $elementGeneratorContext->expects('getQaContext')
            ->withNoArgs()
            ->andReturn($qaContext);

        $greeceRestrictedCountry = m::mock(RestrictedCountry::class);
        $hungaryRestrictedCountry = m::mock(RestrictedCountry::class);
        $italyRestrictedCountry = m::mock(RestrictedCountry::class);
        $russiaRestrictedCountry = m::mock(RestrictedCountry::class);

        $restrictedCountryFactory = m::mock(RestrictedCountryFactory::class);
        $restrictedCountryFactory->expects('create')
            ->with('GR', 'Greece', true)
            ->andReturn($greeceRestrictedCountry);
        $restrictedCountryFactory->expects('create')
            ->with('HU', 'Hungary', false)
            ->andReturn($hungaryRestrictedCountry);
        $restrictedCountryFactory->expects('create')
            ->with('IT', 'Italy', true)
            ->andReturn($italyRestrictedCountry);
        $restrictedCountryFactory->expects('create')
            ->with('RU', 'Russia', false)
            ->andReturn($russiaRestrictedCountry);

        $restrictedCountries = m::mock(RestrictedCountries::class);
        $restrictedCountries->shouldReceive('addRestrictedCountry')
            ->with($greeceRestrictedCountry)
            ->once()
            ->ordered()
            ->andReturnNull();
        $restrictedCountries->shouldReceive('addRestrictedCountry')
            ->with($hungaryRestrictedCountry)
            ->once()
            ->ordered()
            ->andReturnNull();
        $restrictedCountries->shouldReceive('addRestrictedCountry')
            ->with($italyRestrictedCountry)
            ->once()
            ->ordered()
            ->andReturnNull();
        $restrictedCountries->shouldReceive('addRestrictedCountry')
            ->with($russiaRestrictedCountry)
            ->once()
            ->ordered()
            ->andReturnNull();

        $restrictedCountriesFactory = m::mock(RestrictedCountriesFactory::class);
        $restrictedCountriesFactory->expects('create')
            ->with($yesNoValue, $restrictedCountriesQuestionKey)
            ->andReturn($restrictedCountries);

        $greeceCountry = m::mock(Country::class);
        $greeceCountry->expects('getCountryDesc')->withNoArgs()
            ->andReturn('Greece');
        $hungaryCountry = m::mock(Country::class);
        $hungaryCountry->expects('getCountryDesc')->withNoArgs()
            ->andReturn('Hungary');
        $italyCountry = m::mock(Country::class);
        $italyCountry->expects('getCountryDesc')->withNoArgs()
            ->andReturn('Italy');
        $russiaCountry = m::mock(Country::class);
        $russiaCountry->expects('getCountryDesc')->withNoArgs()
            ->andReturn('Russia');

        $countryRepo = m::mock(CountryRepository::class);
        $countryRepo->expects('fetchById')
            ->with('GR')
            ->andReturn($greeceCountry);
        $countryRepo->expects('fetchById')
            ->with('HU')
            ->andReturn($hungaryCountry);
        $countryRepo->expects('fetchById')
            ->with('IT')
            ->andReturn($italyCountry);
        $countryRepo->expects('fetchById')
            ->with('RU')
            ->andReturn($russiaCountry);

        $genericAnswerProvider = m::mock(GenericAnswerProvider::class);
        $genericAnswerProvider->expects('get')
            ->with($qaContext)
            ->andReturn($yesNo);

        $permitTypeConfig = m::mock(PermitTypeConfig::class);
        $permitTypeConfig->expects('getRestrictedCountriesQuestionKey')
            ->withNoArgs()
            ->andReturn($restrictedCountriesQuestionKey);
        $permitTypeConfig->expects('getRestrictedCountryIds')
            ->withNoArgs()
            ->andReturn($restrictedCountryIds);

        $stockBasedPermitTypeConfigProvider = m::mock(StockBasedPermitTypeConfigProvider::class);
        $stockBasedPermitTypeConfigProvider->expects('getPermitTypeConfig')
            ->with($irhpPermitStockId)
            ->andReturn($permitTypeConfig);

        $restrictedCountriesGenerator = new RestrictedCountriesGenerator(
            $restrictedCountriesFactory,
            $restrictedCountryFactory,
            $countryRepo,
            $genericAnswerProvider,
            $stockBasedPermitTypeConfigProvider
        );

        $this->assertSame(
            $restrictedCountries,
            $restrictedCountriesGenerator->generate($elementGeneratorContext)
        );
    }
}
