<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\Element\Custom\Bilateral;

use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Bilateral\CabotageOnly;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Bilateral\CabotageOnlyFactory;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Bilateral\CabotageOnlyGenerator;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\ElementGeneratorContext;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;
use Dvsa\Olcs\Api\Entity\ContactDetails\Country;

/**
 * CabotageOnlyGeneratorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class CabotageOnlyGeneratorTest extends MockeryTestCase
{
    #[\PHPUnit\Framework\Attributes\DataProvider('dpGenerate')]
    public function testGenerate(mixed $answerValue, mixed $expectedYesNo): void
    {
        $countryName = 'Germany';

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $country = m::mock(Country::class);
        $irhpPermitStock->expects('getCountry')->withNoArgs()->andReturn($country);
        $country->expects('getCountryDesc')
            ->withNoArgs()
            ->andReturn($countryName);

        $elementGeneratorContext = m::mock(ElementGeneratorContext::class);
        $elementGeneratorContext->expects('getAnswerValue')
            ->withNoArgs()
            ->andReturn($answerValue);
        $elementGeneratorContext->expects('getQaEntity')
            ->withNoArgs()
            ->andReturn($irhpPermitApplication);

        $cabotageOnly = m::mock(CabotageOnly::class);

        $cabotageOnlyFactory = m::mock(CabotageOnlyFactory::class);
        $cabotageOnlyFactory->expects('create')
            ->with($expectedYesNo, $countryName)
            ->andReturn($cabotageOnly);

        $cabotageOnlyGenerator = new CabotageOnlyGenerator($cabotageOnlyFactory);

        $this->assertSame(
            $cabotageOnly,
            $cabotageOnlyGenerator->generate($elementGeneratorContext)
        );
    }

    public static function dpGenerate(): \Iterator
    {
        yield ['string_value', 'Y'];
        yield [null, null];
    }
}
