<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\Element\Custom\Bilateral;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Entity\ContactDetails\Country;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Service\Permits\Bilateral\ApplicationCountryRemover;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\Custom\Bilateral\ClientReturnCodeHandler;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;

/**
 * ClientReturnCodeHandlerTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class ClientReturnCodeHandlerTest extends MockeryTestCase
{
    private IrhpPermitApplication&m\MockInterface $irhpPermitApplication;

    private QaContext&m\MockInterface $qaContext;

    private ApplicationCountryRemover&m\MockInterface $applicationCountryRemover;

    private ClientReturnCodeHandler $clientReturnCodeHandler;

    #[\Override]
    public function setUp(): void
    {
        $this->irhpPermitApplication = m::mock(IrhpPermitApplication::class);

        $this->qaContext = m::mock(QaContext::class);
        $this->qaContext->expects('getQaEntity')
            ->withNoArgs()
            ->andReturn($this->irhpPermitApplication);

        $this->applicationCountryRemover = m::mock(ApplicationCountryRemover::class);

        $this->clientReturnCodeHandler = new ClientReturnCodeHandler($this->applicationCountryRemover);
    }

    public function testHandleDestinationCancel(): void
    {
        $country1 = m::mock(Country::class);

        $countries = new ArrayCollection([$country1]);

        $irhpApplication = m::mock(IrhpApplication::class);
        $this->irhpPermitApplication->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplication);
        $irhpApplication->expects('getCountrys')
            ->withNoArgs()
            ->andReturn($countries);

        $this->assertSame(
            ClientReturnCodeHandler::FRONTEND_DESTINATION_CANCEL,
            $this->clientReturnCodeHandler->handle($this->qaContext)
        );
    }

    public function testHandleDestinationOverview(): void
    {
        $country1 = m::mock(Country::class);
        $country2 = m::mock(Country::class);
        $country3 = m::mock(Country::class);

        $countries = new ArrayCollection([$country1, $country2, $country3]);

        $irhpApplication = m::mock(IrhpApplication::class);
        $this->irhpPermitApplication->expects('getIrhpApplication')->withNoArgs()->andReturn($irhpApplication);
        $irhpApplication->expects('getCountrys')
            ->withNoArgs()
            ->andReturn($countries);

        $this->applicationCountryRemover->shouldReceive('remove')
            ->with($this->irhpPermitApplication)
            ->once()
            ->andReturnNull();

        $this->assertSame(
            ClientReturnCodeHandler::FRONTEND_DESTINATION_OVERVIEW,
            $this->clientReturnCodeHandler->handle($this->qaContext)
        );
    }
}
