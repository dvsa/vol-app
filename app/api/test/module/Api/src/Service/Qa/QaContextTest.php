<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa;

use Dvsa\Olcs\Api\Entity\Generic\ApplicationStep;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Permits\IrhpApplication;

/**
 * @see QaContext
 */
final class QaContextTest extends MockeryTestCase
{
    private ApplicationStep&m\MockInterface $applicationStep;

    private IrhpApplication&m\MockInterface $qaEntity;

    private QaContext $qaContext;

    #[\Override]
    public function setUp(): void
    {
        $this->applicationStep = m::mock(ApplicationStep::class);

        $this->qaEntity = m::mock(IrhpApplication::class);

        $this->qaContext = new QaContext($this->applicationStep, $this->qaEntity);
    }

    public function testGetApplicationStepEntity(): void
    {
        $this->assertSame(
            $this->applicationStep,
            $this->qaContext->getApplicationStepEntity()
        );
    }

    public function testGetQaEntity(): void
    {
        $this->assertSame(
            $this->qaEntity,
            $this->qaContext->getQaEntity()
        );
    }

    public function testGetAnswerValue(): void
    {
        $answerValue = 'foo';

        $this->qaEntity->expects('getAnswer')
            ->with($this->applicationStep)
            ->andReturn($answerValue);

        $this->assertSame(
            $answerValue,
            $this->qaContext->getAnswerValue()
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsApplicationStepEnabled')]
    public function testIsApplicationStepEnabled(
        mixed $isNotYetSubmitted,
        mixed $isUnderConsideration,
        mixed $enabledAfterSubmission,
        mixed $expected
    ): void {
        $this->qaEntity->expects('isNotYetSubmitted')
            ->withNoArgs()
            ->andReturn($isNotYetSubmitted);

        $this->qaEntity->shouldReceive('isUnderConsideration')
            ->withNoArgs()
            ->andReturn($isUnderConsideration);

        $this->applicationStep->shouldReceive('getEnabledAfterSubmission')
            ->withNoArgs()
            ->andReturn($enabledAfterSubmission);

        $this->assertSame(
            $expected,
            $this->qaContext->isApplicationStepEnabled()
        );
    }

    public static function dpIsApplicationStepEnabled(): \Iterator
    {
        yield [true, true, true, true];
        yield [true, true, false, true];
        yield [true, false, true, true];
        yield [true, false, false, true];
        yield [false, true, true, true];
        yield [false, true, false, true];
        yield [false, false, true, true];
        yield [false, false, false, false];
    }
}
