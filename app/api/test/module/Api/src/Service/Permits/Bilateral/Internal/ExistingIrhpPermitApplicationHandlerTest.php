<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\Bilateral\Internal;

use Dvsa\Olcs\Api\Domain\Repository\IrhpPermitApplication as IrhpPermitApplicationRepository;
use Dvsa\Olcs\Api\Domain\Repository\IrhpPermitStock as IrhpPermitStockRepository;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationStep;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;
use Dvsa\Olcs\Api\Service\Permits\Bilateral\Internal\ExistingIrhpPermitApplicationHandler;
use Dvsa\Olcs\Api\Service\Permits\Bilateral\Internal\QuestionHandlerDelegator;
use Dvsa\Olcs\Api\Service\Qa\AnswerSaver\ApplicationAnswersClearer;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationPath;

/**
 * ExistingIrhpPermitApplicationHandlerTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class ExistingIrhpPermitApplicationHandlerTest extends MockeryTestCase
{
    public const int EXISTING_STOCK_ID = 10;

    public const array REQUIRED_PERMITS = [
        'requiredPermitsKey1' => 'requiredPermitsValue1',
        'requiredPermitsKey2' => 'requiredPermitsValue2'
    ];

    private ApplicationStep&m\MockInterface $applicationStep1;

    private ApplicationStep&m\MockInterface $applicationStep2;

    private IrhpPermitApplication&m\MockInterface $irhpPermitApplication;

    private IrhpPermitApplicationRepository&m\MockInterface $irhpPermitApplicationRepo;

    private IrhpPermitStockRepository&m\MockInterface $irhpPermitStockRepo;

    private ApplicationAnswersClearer&m\MockInterface $applicationAnswersClearer;

    private QuestionHandlerDelegator&m\MockInterface $questionHandlerDelegator;

    private ExistingIrhpPermitApplicationHandler $existingIrhpPermitApplicationHandler;

    #[\Override]
    public function setUp(): void
    {
        $this->applicationStep1 = m::mock(ApplicationStep::class);

        $this->applicationStep2 = m::mock(ApplicationStep::class);

        $applicationSteps = [$this->applicationStep1, $this->applicationStep2];

        $this->irhpPermitApplication = m::mock(IrhpPermitApplication::class);
        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);
        $this->irhpPermitApplication->expects('getIrhpPermitWindow')->withNoArgs()->andReturn($irhpPermitWindow);
        $irhpPermitStock = m::mock();
        $irhpPermitWindow->expects('getIrhpPermitStock')->withNoArgs()->andReturn($irhpPermitStock);
        $irhpPermitStock->expects('getId')
            ->withNoArgs()
            ->andReturn(self::EXISTING_STOCK_ID);
        $activeApplicationPath = m::mock(ApplicationPath::class);
        $this->irhpPermitApplication
            ->expects('getActiveApplicationPath')
            ->withNoArgs()
            ->andReturn($activeApplicationPath);
        $activeApplicationPath->expects('getApplicationSteps')
            ->withNoArgs()
            ->andReturn($applicationSteps);

        $this->irhpPermitApplicationRepo = m::mock(IrhpPermitApplicationRepository::class);

        $this->irhpPermitStockRepo = m::mock(IrhpPermitStockRepository::class);

        $this->applicationAnswersClearer = m::mock(ApplicationAnswersClearer::class);

        $this->questionHandlerDelegator = m::mock(QuestionHandlerDelegator::class);

        $this->existingIrhpPermitApplicationHandler = new ExistingIrhpPermitApplicationHandler(
            $this->irhpPermitApplicationRepo,
            $this->irhpPermitStockRepo,
            $this->applicationAnswersClearer,
            $this->questionHandlerDelegator
        );
    }

    public function testHandleStockChanged(): void
    {
        $newStockId = 11;

        $irhpPermitWindow = m::mock(IrhpPermitWindow::class);

        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitStock->expects('getOpenWindow')
            ->withNoArgs()
            ->andReturn($irhpPermitWindow);

        $this->irhpPermitStockRepo->expects('fetchById')
            ->with($newStockId)
            ->andReturn($irhpPermitStock);

        $this->applicationAnswersClearer->shouldReceive('clear')
            ->with($this->irhpPermitApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->irhpPermitApplication->shouldReceive('updateIrhpPermitWindow')
            ->with($irhpPermitWindow)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->questionHandlerDelegator->shouldReceive('delegate')
            ->with($this->irhpPermitApplication, $this->applicationStep1, self::REQUIRED_PERMITS)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->questionHandlerDelegator->shouldReceive('delegate')
            ->with($this->irhpPermitApplication, $this->applicationStep2, self::REQUIRED_PERMITS)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->irhpPermitApplication->shouldReceive('updateCheckAnswers')
            ->withNoArgs()
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->irhpPermitApplicationRepo->shouldReceive('save')
            ->with($this->irhpPermitApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->existingIrhpPermitApplicationHandler->handle(
            $this->irhpPermitApplication,
            $newStockId,
            self::REQUIRED_PERMITS
        );
    }

    public function testHandleStockNotChanged(): void
    {
        $this->questionHandlerDelegator->shouldReceive('delegate')
            ->with($this->irhpPermitApplication, $this->applicationStep1, self::REQUIRED_PERMITS)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->questionHandlerDelegator->shouldReceive('delegate')
            ->with($this->irhpPermitApplication, $this->applicationStep2, self::REQUIRED_PERMITS)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->irhpPermitApplication->shouldReceive('updateCheckAnswers')
            ->withNoArgs()
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->irhpPermitApplicationRepo->shouldReceive('save')
            ->with($this->irhpPermitApplication)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->existingIrhpPermitApplicationHandler->handle(
            $this->irhpPermitApplication,
            self::EXISTING_STOCK_ID,
            self::REQUIRED_PERMITS
        );
    }
}
