<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\Bilateral\Metadata;

use Dvsa\Olcs\Api\Entity\ContactDetails\Country;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Service\Permits\Bilateral\Metadata\Behaviour;
use Dvsa\Olcs\Api\Service\Permits\Bilateral\Metadata\CountryGenerator;
use Dvsa\Olcs\Api\Service\Permits\Bilateral\Metadata\PeriodArrayGenerator;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;

/**
 * CountryGeneratorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class CountryGeneratorTest extends MockeryTestCase
{
    private int $countryId;

    private string $countryName;

    private string $hasCountryId;

    private array $periodArray;

    private Country&m\MockInterface $country;

    private IrhpApplication&m\MockInterface $irhpApplication;

    private PeriodArrayGenerator&m\MockInterface $periodArrayGenerator;

    private CountryGenerator $countryGenerator;

    #[\Override]
    public function setUp(): void
    {
        $this->countryId = 47;

        $this->countryName = 'Norway';

        $this->hasCountryId = 'hasCountryId';

        $this->periodArray = [
            'periodArrayKey1' => 'periodArrayValue1',
            'periodArrayKey2' => 'periodArrayValue2'
        ];

        $this->country = m::mock(Country::class);
        $this->country->expects('getId')
            ->withNoArgs()
            ->andReturn($this->countryId);
        $this->country->expects('getCountryDesc')
            ->withNoArgs()
            ->andReturn($this->countryName);

        $this->irhpApplication = m::mock(IrhpApplication::class);
        $this->irhpApplication->expects('hasCountryId')
            ->with($this->countryId)
            ->andReturn($this->hasCountryId);

        $this->periodArrayGenerator = m::mock(PeriodArrayGenerator::class);

        $this->countryGenerator = new CountryGenerator($this->periodArrayGenerator);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGenerate')]
    public function testGenerate(mixed $isMorocco, mixed $behaviour, mixed $periodLabel): void
    {
        $selectedPeriodId = 42;

        $irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getId')
            ->withNoArgs()
            ->andReturn($selectedPeriodId);

        $this->irhpApplication->expects('getIrhpPermitApplicationByStockCountryId')
            ->with($this->countryId)
            ->andReturn($irhpPermitApplication);

        $this->periodArrayGenerator->expects('generate')
            ->with($behaviour, $this->country, $irhpPermitApplication)
            ->andReturn($this->periodArray);

        $this->country->expects('isMorocco')
            ->withNoArgs()
            ->andReturn($isMorocco);

        $expected = [
            'id' => $this->countryId,
            'name' => $this->countryName,
            'type' => $behaviour,
            'visible' => $this->hasCountryId,
            'selectedPeriodId' => $selectedPeriodId,
            'periodLabel' => $periodLabel,
            'periods' => $this->periodArray
        ];

        $this->assertSame(
            $expected,
            $this->countryGenerator->generate($this->country, $this->irhpApplication)
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGenerate')]
    public function testGenerateNoPeriodSelected(mixed $isMorocco, mixed $behaviour, mixed $periodLabel): void
    {
        $this->irhpApplication->expects('getIrhpPermitApplicationByStockCountryId')
            ->with($this->countryId)
            ->andReturnNull();

        $this->periodArrayGenerator->expects('generate')
            ->with($behaviour, $this->country, null)
            ->andReturn($this->periodArray);

        $this->country->expects('isMorocco')
            ->withNoArgs()
            ->andReturn($isMorocco);

        $expected = [
            'id' => $this->countryId,
            'name' => $this->countryName,
            'type' => $behaviour,
            'visible' => $this->hasCountryId,
            'selectedPeriodId' => null,
            'periodLabel' => $periodLabel,
            'periods' => $this->periodArray
        ];

        $this->assertSame(
            $expected,
            $this->countryGenerator->generate($this->country, $this->irhpApplication)
        );
    }

    public static function dpGenerate(): \Iterator
    {
        yield [false, Behaviour::STANDARD, 'Select period'];
        yield [true, Behaviour::MOROCCO, 'Select stock'];
    }
}
