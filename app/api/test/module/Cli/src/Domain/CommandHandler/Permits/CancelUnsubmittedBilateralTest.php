<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Cli\Domain\CommandHandler\Permits;

use DateTime;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\Repository\IrhpApplication as IrhpApplicationRepo;
use Dvsa\Olcs\Api\Domain\Repository\IrhpPermitWindow as IrhpPermitWindowRepo;
use Dvsa\Olcs\Api\Entity\ContactDetails\Country;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitType;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;
use Dvsa\Olcs\Cli\Domain\Command\Permits\CancelUnsubmittedBilateral as CancelUnsubmittedBilateralCmd;
use Dvsa\Olcs\Cli\Domain\CommandHandler\Permits\CancelUnsubmittedBilateral as CancelUnsubmittedBilateralHandler;
use Dvsa\Olcs\Transfer\Command\IrhpApplication\CancelApplication as CancelApplicationCmd;
use Dvsa\Olcs\Transfer\Command\IrhpApplication\UpdateCountries as UpdateCountriesCmd;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;

/**
 * Test the cancel unsubmitted bilateral command
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class CancelUnsubmittedBilateralTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new CancelUnsubmittedBilateralHandler();
        $this->mockRepo('IrhpApplication', IrhpApplicationRepo::class);
        $this->mockRepo('IrhpPermitWindow', IrhpPermitWindowRepo::class);

        parent::setUp();
    }

    public function testHandleCommand(): void
    {
        $openNorwayWindowId = 6;
        $openFranceWindowId = 8;
        $closedNorwayWindowId = 4;
        $closedFranceWindowId = 10;

        $irhpApplication1NorwayIpa = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $irhpApplication1NorwayIpa->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitWindow->expects('getId')
            ->withNoArgs()
            ->andReturn($closedNorwayWindowId);
        $irhpApplication1Id = 455;
        $irhpApplication1 = m::mock(IrhpApplication::class);
        $irhpApplication1->expects('getId')
            ->withNoArgs()
            ->andReturn($irhpApplication1Id);
        $irhpApplication1->expects('getCountryIds')
            ->withNoArgs()
            ->andReturn([Country::ID_BELARUS, Country::ID_NORWAY]);
        $irhpApplication1->expects('getIrhpPermitApplicationByCountryId')
            ->with(Country::ID_NORWAY)
            ->andReturn($irhpApplication1NorwayIpa);

        $irhpApplication2FranceIpa = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindowMock = m::mock(IrhpPermitWindow::class);
        $irhpApplication2FranceIpa->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock);
        $irhpPermitWindowMock->expects('getId')
            ->withNoArgs()
            ->andReturn($closedFranceWindowId);
        $irhpApplication2Id = 458;
        $irhpApplication2 = m::mock(IrhpApplication::class);
        $irhpApplication2->expects('getId')
            ->withNoArgs()
            ->andReturn($irhpApplication2Id);
        $irhpApplication2->expects('getCountryIds')
            ->withNoArgs()
            ->andReturn([Country::ID_NORWAY, Country::ID_FRANCE]);
        $irhpApplication2->expects('getIrhpPermitApplicationByCountryId')
            ->with(Country::ID_NORWAY)
            ->andReturnNull();
        $irhpApplication2->expects('getIrhpPermitApplicationByCountryId')
            ->with(Country::ID_FRANCE)
            ->andReturn($irhpApplication2FranceIpa);

        $irhpApplication3FranceIpa = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindowMock2 = m::mock(IrhpPermitWindow::class);
        $irhpApplication3FranceIpa->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindowMock2);
        $irhpPermitWindowMock2->expects('getId')
            ->withNoArgs()
            ->andReturn($openFranceWindowId);
        $irhpApplication3Id = 467;
        $irhpApplication3 = m::mock(IrhpApplication::class);
        $irhpApplication3->expects('getId')
            ->withNoArgs()
            ->andReturn($irhpApplication3Id);
        $irhpApplication3->expects('getCountryIds')
            ->withNoArgs()
            ->andReturn([Country::ID_NORWAY, Country::ID_FRANCE]);
        $irhpApplication3->expects('getIrhpPermitApplicationByCountryId')
            ->with(Country::ID_NORWAY)
            ->andReturnNull();
        $irhpApplication3->expects('getIrhpPermitApplicationByCountryId')
            ->with(Country::ID_FRANCE)
            ->andReturn($irhpApplication3FranceIpa);

        $irhpApplications = [
            $irhpApplication1,
            $irhpApplication2,
            $irhpApplication3,
        ];

        $this->repoMap['IrhpApplication']->expects('fetchNotYetSubmittedBilateralApplications')
            ->withNoArgs()
            ->andReturn($irhpApplications);

        $openNorwayWindow = m::mock(IrhpPermitWindow::class);
        $openNorwayWindow->expects('getId')
            ->withNoArgs()
            ->andReturn($openNorwayWindowId);
        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $openNorwayWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $country = m::mock();
        $irhpPermitStock->expects('getCountry')->withNoArgs()->andReturn($country);
        $country->expects('getId')
            ->withNoArgs()
            ->andReturn(Country::ID_NORWAY);

        $openFranceWindow = m::mock(IrhpPermitWindow::class);
        $openFranceWindow->expects('getId')
            ->withNoArgs()
            ->andReturn($openFranceWindowId);
        $irhpPermitStockMock = m::mock(IrhpPermitStock::class);
        $openFranceWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStockMock);
        $countryMock = m::mock();
        $irhpPermitStockMock->expects('getCountry')->withNoArgs()->andReturn($countryMock);
        $countryMock->expects('getId')
            ->withNoArgs()
            ->andReturn(Country::ID_FRANCE);

        $openWindows = [$openNorwayWindow, $openFranceWindow];

        $this->repoMap['IrhpPermitWindow']->expects('fetchOpenWindowsByType')
            ->with(IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL, m::type(DateTime::class), true)
            ->andReturn($openWindows);

        $this->expectedSideEffect(
            CancelApplicationCmd::class,
            [
                'id' => $irhpApplication1Id,
            ],
            new Result()
        );

        $this->expectedSideEffect(
            UpdateCountriesCmd::class,
            [
                'id' => $irhpApplication2Id,
                'countries' => [Country::ID_NORWAY],
            ],
            new Result()
        );

        $cmd = CancelUnsubmittedBilateralCmd::create([]);
        $this->sut->handleCommand($cmd);
    }
}
