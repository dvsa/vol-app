<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Facade\SupplementedApplicationSteps;

use Dvsa\Olcs\Api\Domain\FormControlServiceManager;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationPath;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationStep;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;
use Dvsa\Olcs\Api\Service\Qa\Facade\SupplementedApplicationSteps\SupplementedApplicationStep;
use Dvsa\Olcs\Api\Service\Qa\Facade\SupplementedApplicationSteps\SupplementedApplicationStepFactory;
use Dvsa\Olcs\Api\Service\Qa\Facade\SupplementedApplicationSteps\SupplementedApplicationStepsProvider;
use Dvsa\Olcs\Api\Service\Qa\Strategy\FormControlStrategyInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * SupplementedApplicationStepsProviderTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class SupplementedApplicationStepsProviderTest extends MockeryTestCase
{
    public function testGet(): void
    {
        $applicationStep1 = m::mock(ApplicationStep::class);
        $applicationStep2 = m::mock(ApplicationStep::class);

        $applicationSteps = [
            $applicationStep1,
            $applicationStep2
        ];

        $applicationPath = m::mock(ApplicationPath::class);
        $applicationPath->expects('getApplicationSteps')->withNoArgs()
            ->andReturn($applicationSteps);

        $irhpApplication = m::mock(IrhpApplication::class);
        $irhpApplication->expects('getActiveApplicationPath')->withNoArgs()
            ->andReturn($applicationPath);

        $formControlStrategy1 = m::mock(FormControlStrategyInterface::class);
        $formControlStrategy2 = m::mock(FormControlStrategyInterface::class);

        $formControlServiceManager = m::mock(FormControlServiceManager::class);
        $formControlServiceManager->expects('getByApplicationStep')
            ->with($applicationStep1)
            ->andReturn($formControlStrategy1);
        $formControlServiceManager->expects('getByApplicationStep')
            ->with($applicationStep2)
            ->andReturn($formControlStrategy2);

        $supplementedApplicationStep1 = m::mock(SupplementedApplicationStep::class);
        $supplementedApplicationStep2 = m::mock(SupplementedApplicationStep::class);

        $supplementedApplicationStepFactory = m::mock(SupplementedApplicationStepFactory::class);
        $supplementedApplicationStepFactory->expects('create')
            ->with($applicationStep1, $formControlStrategy1)
            ->andReturn($supplementedApplicationStep1);
        $supplementedApplicationStepFactory->expects('create')
            ->with($applicationStep2, $formControlStrategy2)
            ->andReturn($supplementedApplicationStep2);

        $supplementedApplicationStepsProvider = new SupplementedApplicationStepsProvider(
            $formControlServiceManager,
            $supplementedApplicationStepFactory
        );

        $expected = [
            $supplementedApplicationStep1,
            $supplementedApplicationStep2
        ];

        $this->assertEquals(
            $expected,
            $supplementedApplicationStepsProvider->get($irhpApplication)
        );
    }
}
