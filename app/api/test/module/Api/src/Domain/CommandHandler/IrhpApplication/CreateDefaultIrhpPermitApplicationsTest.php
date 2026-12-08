<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\IrhpApplication;

use Dvsa\Olcs\Api\Domain\CommandHandler\IrhpApplication\CreateDefaultIrhpPermitApplications;
use Dvsa\Olcs\Api\Domain\Repository\IrhpApplication as IrhpApplicationRepo;
use Dvsa\Olcs\Api\Domain\Repository\IrhpPermitApplication as IrhpPermitApplicationRepo;
use Dvsa\Olcs\Api\Domain\Repository\IrhpPermitWindow as IrhpPermitWindowRepo;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitType;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitWindow;
use Dvsa\Olcs\Transfer\Command\CommandInterface;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;
use DateTime;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;

final class CreateDefaultIrhpPermitApplicationsTest extends AbstractCommandHandlerTestCase
{
    public function setUp(): void
    {
        $this->mockRepo('IrhpPermitApplication', IrhpPermitApplicationRepo::class);
        $this->mockRepo('IrhpApplication', IrhpApplicationRepo::class);
        $this->mockRepo('IrhpPermitWindow', IrhpPermitWindowRepo::class);
        $this->sut = new CreateDefaultIrhpPermitApplications();

        parent::setUp();
    }

    public function testHandleCommandMultilateral(): void
    {
        $irhpApplicationId = 5;
        $irhpPermitTypeId = IrhpPermitType::IRHP_PERMIT_TYPE_ID_MULTILATERAL;

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')->withNoArgs()
            ->andReturn($irhpPermitTypeId);

        $this->repoMap['IrhpApplication']->expects('fetchById')
            ->with($irhpApplicationId)
            ->andReturn($irhpApplication);

        $openWindow1 = m::mock(IrhpPermitWindow::class);
        $openWindow2 = m::mock(IrhpPermitWindow::class);

        $openWindows = [
            $openWindow1,
            $openWindow2
        ];

        $this->repoMap['IrhpPermitWindow']->shouldReceive('fetchOpenWindowsByType')
            ->once()
            ->andReturnUsing(
                function (int $irhpPermitTypeIdParam, DateTime $now) use ($irhpPermitTypeId, $openWindows) {
                    $this->assertSame($irhpPermitTypeId, $irhpPermitTypeIdParam);
                    $this->assertSame(
                        date('Y-m-d'),
                        $now->format('Y-m-d')
                    );

                    return $openWindows;
                }
            );

        $windowsWithCreatedIrhpPermitApplications = [];

        $this->repoMap['IrhpPermitApplication']->shouldReceive('save')
            ->twice()
            ->andReturnUsing(
                function (
                    IrhpPermitApplication $irhpPermitApplication
                ) use (
                    $irhpApplication,
                    &$windowsWithCreatedIrhpPermitApplications
                ) {
                    $this->assertSame($irhpApplication, $irhpPermitApplication->getIrhpApplication());
                    $windowsWithCreatedIrhpPermitApplications[] = $irhpPermitApplication->getIrhpPermitWindow();
                }
            );

        $command = m::mock(CommandInterface::class);
        $command->shouldAllowMockingMethod('getId')->expects('getId')->withNoArgs()
            ->andReturn($irhpApplicationId);

        $result = $this->sut->handleCommand($command);

        $this->assertSame($openWindow1, $windowsWithCreatedIrhpPermitApplications[0]);
        $this->assertSame($openWindow2, $windowsWithCreatedIrhpPermitApplications[1]);

        $this->assertSame(
            ['Created 2 irhp permit applications'],
            $result->getMessages()
        );
    }

    public function testHandleCommandNotMultilateral(): void
    {
        $irhpApplicationId = 5;
        $irhpPermitTypeId = IrhpPermitType::IRHP_PERMIT_TYPE_ID_BILATERAL;

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')->withNoArgs()
            ->andReturn($irhpPermitTypeId);

        $this->repoMap['IrhpApplication']->expects('fetchById')
            ->with($irhpApplicationId)
            ->andReturn($irhpApplication);

        $command = m::mock(CommandInterface::class);
        $command->shouldAllowMockingMethod('getId')->expects('getId')->withNoArgs()
            ->andReturn($irhpApplicationId);

        $result = $this->sut->handleCommand($command);

        $this->assertSame(
            ['No default irhp permit applications need to be created'],
            $result->getMessages()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestHandleCommandQandAYear')]
    public function testHandleCommandQandAYear(mixed $irhpPermitTypeId): void
    {
        $irhpApplicationId = 5;
        $stockId = 22;

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')->withNoArgs()
            ->andReturn($irhpPermitTypeId);

        $this->repoMap['IrhpApplication']->expects('fetchById')
            ->with($irhpApplicationId)
            ->andReturn($irhpApplication);

        $openWindow1 = m::mock(IrhpPermitWindow::class);

        $this->repoMap['IrhpPermitWindow']->shouldReceive('fetchLastOpenWindowByStockId')->with(22)
            ->once()
            ->andReturn($openWindow1);

        $windowsWithCreatedIrhpPermitApplications = [];

        $this->repoMap['IrhpPermitApplication']->shouldReceive('save')
            ->once()
            ->andReturnUsing(
                function (
                    IrhpPermitApplication $irhpPermitApplication
                ) use (
                    $irhpApplication,
                    &$windowsWithCreatedIrhpPermitApplications
                ) {
                    $this->assertSame($irhpApplication, $irhpPermitApplication->getIrhpApplication());
                    $windowsWithCreatedIrhpPermitApplications[] = $irhpPermitApplication->getIrhpPermitWindow();
                }
            );

        $command = m::mock(CommandInterface::class);

        $command->shouldAllowMockingMethod('getId')->shouldReceive('getId')
            ->once()
            ->withNoArgs()
            ->andReturn($irhpApplicationId);

        $command->shouldAllowMockingMethod('getIrhpPermitStock')->shouldReceive('getIrhpPermitStock')
            ->once()
            ->withNoArgs()
            ->andReturn($stockId);

        $result = $this->sut->handleCommand($command);

        $this->assertSame($openWindow1, $windowsWithCreatedIrhpPermitApplications[0]);

        $this->assertSame(
            ['Created 1 irhp permit applications'],
            $result->getMessages()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestHandleCommandQandANoYear')]
    public function testHandleCommandQandANoYear(mixed $irhpPermitTypeId): void
    {
        $irhpApplicationId = 5;

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpPermitType = m::mock(IrhpPermitType::class);
        $irhpApplication->expects('getIrhpPermitType')->withNoArgs()->andReturn($irhpPermitType);
        $irhpPermitType->expects('getId')->withNoArgs()
            ->andReturn($irhpPermitTypeId);

        $this->repoMap['IrhpApplication']->expects('fetchById')
            ->with($irhpApplicationId)
            ->andReturn($irhpApplication);

        $openWindow1 = m::mock(IrhpPermitWindow::class);

        $openWindows = [
            $openWindow1
        ];

        $this->repoMap['IrhpPermitWindow']->shouldReceive('fetchOpenWindowsByType')
            ->once()
            ->andReturnUsing(
                function (int $irhpPermitTypeIdParam, DateTime $now) use ($irhpPermitTypeId, $openWindows) {
                    $this->assertSame($irhpPermitTypeId, $irhpPermitTypeIdParam);
                    $this->assertSame(
                        date('Y-m-d'),
                        $now->format('Y-m-d')
                    );

                    return $openWindows;
                }
            );

        $windowsWithCreatedIrhpPermitApplications = [];

        $this->repoMap['IrhpPermitApplication']->shouldReceive('save')
            ->once()
            ->andReturnUsing(
                function (
                    IrhpPermitApplication $irhpPermitApplication
                ) use (
                    $irhpApplication,
                    &$windowsWithCreatedIrhpPermitApplications
                ) {
                    $this->assertSame($irhpApplication, $irhpPermitApplication->getIrhpApplication());
                    $windowsWithCreatedIrhpPermitApplications[] = $irhpPermitApplication->getIrhpPermitWindow();
                }
            );

        $command = m::mock(CommandInterface::class);

        $command->shouldAllowMockingMethod('getId')->expects('getId')->withNoArgs()
            ->andReturn($irhpApplicationId);

        $result = $this->sut->handleCommand($command);

        $this->assertSame($openWindow1, $windowsWithCreatedIrhpPermitApplications[0]);

        $this->assertSame(
            ['Created 1 irhp permit applications'],
            $result->getMessages()
        );
    }

    public static function dpTestHandleCommandQandAYear(): \Iterator
    {
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT];
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_SHORT_TERM];
    }

    public static function dpTestHandleCommandQandANoYear(): \Iterator
    {
        yield [IrhpPermitType::IRHP_PERMIT_TYPE_ID_ECMT_REMOVAL];
    }
}
