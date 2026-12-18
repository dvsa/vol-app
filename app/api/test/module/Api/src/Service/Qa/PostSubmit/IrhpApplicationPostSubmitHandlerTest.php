<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\PostSubmit;

use Dvsa\Olcs\Api\Domain\Repository\IrhpPermit as IrhpPermitRepository;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermit;
use Dvsa\Olcs\Api\Service\Qa\PostSubmit\IrhpApplicationPostSubmitHandler;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitType;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;

/**
 * IrhpApplicationPostSubmitHandlerTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class IrhpApplicationPostSubmitHandlerTest extends MockeryTestCase
{
    private IrhpApplication&m\MockInterface $irhpApplication;

    private IrhpPermitRepository&m\MockInterface $irhpPermitRepo;

    private IrhpApplicationPostSubmitHandler $irhpApplicationPostSubmitHandler;

    #[\Override]
    public function setUp(): void
    {
        $this->irhpApplication = m::mock(IrhpApplication::class);

        $this->irhpPermitRepo = m::mock(IrhpPermitRepository::class);

        $this->irhpApplicationPostSubmitHandler = new IrhpApplicationPostSubmitHandler($this->irhpPermitRepo);
    }

    public function testHandleWhenEcmtRemoval(): void
    {
        $irhpPermit1 = m::mock(IrhpPermit::class);
        $irhpPermit1->shouldReceive('regenerateIssueDateAndExpiryDate')
            ->withNoArgs()
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->irhpPermitRepo->shouldReceive('save')
            ->with($irhpPermit1)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $irhpPermit2 = m::mock(IrhpPermit::class);
        $irhpPermit2->shouldReceive('regenerateIssueDateAndExpiryDate')
            ->withNoArgs()
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->irhpPermitRepo->shouldReceive('save')
            ->with($irhpPermit2)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $irhpPermits = [$irhpPermit1, $irhpPermit2];

        $irhpPermitType = m::mock(IrhpPermitType::class);
        $this->irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('isEcmtRemoval')
            ->withNoArgs()
            ->andReturnTrue();
        $firstIrhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $this->irhpApplication
            ->expects('getFirstIrhpPermitApplication')
            ->withNoArgs()
            ->andReturn($firstIrhpPermitApplication);
        $firstIrhpPermitApplication->expects('getIrhpPermits')
            ->withNoArgs()
            ->andReturn($irhpPermits);

        $this->irhpApplicationPostSubmitHandler->handle($this->irhpApplication);
    }

    public function testHandleWhenNotEcmtRemoval(): void
    {
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $this->irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('isEcmtRemoval')
            ->withNoArgs()
            ->andReturnFalse();
        $this->irhpApplication->shouldReceive('getFirstIrhpPermitApplication')
            ->never();

        $this->irhpApplicationPostSubmitHandler->handle($this->irhpApplication);
    }
}
