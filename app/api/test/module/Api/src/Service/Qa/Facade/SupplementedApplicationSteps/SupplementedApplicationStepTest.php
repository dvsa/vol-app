<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Facade\SupplementedApplicationSteps;

use Dvsa\Olcs\Api\Entity\Generic\ApplicationStep;
use Dvsa\Olcs\Api\Service\Qa\Facade\SupplementedApplicationSteps\SupplementedApplicationStep;
use Dvsa\Olcs\Api\Service\Qa\Strategy\FormControlStrategyInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * SupplementedApplicationStepTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class SupplementedApplicationStepTest extends MockeryTestCase
{
    private ApplicationStep&m\MockInterface $applicationStep;

    private FormControlStrategyInterface&m\MockInterface $formControlStrategy;

    private SupplementedApplicationStep $supplementedApplicationStep;

    #[\Override]
    public function setUp(): void
    {
        $this->applicationStep = m::mock(ApplicationStep::class);

        $this->formControlStrategy = m::mock(FormControlStrategyInterface::class);

        $this->supplementedApplicationStep = new SupplementedApplicationStep(
            $this->applicationStep,
            $this->formControlStrategy
        );
    }

    public function testGetApplicationStep(): void
    {
        $this->assertSame(
            $this->applicationStep,
            $this->supplementedApplicationStep->getApplicationStep()
        );
    }

    public function testGetFormControlStrategy(): void
    {
        $this->assertSame(
            $this->formControlStrategy,
            $this->supplementedApplicationStep->getFormControlStrategy()
        );
    }
}
