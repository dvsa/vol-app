<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Entity\Generic;

use Dvsa\Olcs\Api\Domain\Exception\NotFoundException;
use Dvsa\OlcsTest\Api\Entity\Abstracts\EntityTester;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationStep as Entity;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Generic\Question;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationPath;

/**
 * ApplicationStep Entity Unit Tests
 *
 * Initially auto-generated but won't be overridden
 */
final class ApplicationStepEntityTest extends EntityTester
{
    /**
     * Define the entity to test
     *
     * @var string
     */
    protected $entityClass = Entity::class;

    public function testGetNextStepSlug(): void
    {
        $nextStepSlug = 'number-of-permits';

        $previousApplicationStep = m::mock(Entity::class)->makePartial();

        $currentApplicationStep = m::mock(Entity::class)->makePartial();

        $nextApplicationStep = m::mock(Entity::class)->makePartial();
        $question = m::mock(Question::class);
        $nextApplicationStep->expects('getQuestion')->withNoArgs()->andReturn($question);
        $question->expects('getSlug')->withNoArgs()
            ->andReturn($nextStepSlug);

        $applicationStepsValues = [
            $previousApplicationStep,
            $currentApplicationStep,
            $nextApplicationStep
        ];

        $applicationPath = m::mock(ApplicationPath::class);
        $currentApplicationStep->expects('getApplicationPath')->withNoArgs()->andReturn($applicationPath);
        $applicationSteps = m::mock();
        $applicationPath->expects('getApplicationSteps')->withNoArgs()->andReturn($applicationSteps);
        $applicationSteps->expects('getValues')->withNoArgs()
            ->andReturn($applicationStepsValues);

        $this->assertSame(
            $nextStepSlug,
            $currentApplicationStep->getNextStepSlug()
        );
    }

    public function testGetNextStepSlugCheckAnswers(): void
    {
        $previousApplicationStep = m::mock(Entity::class)->makePartial();

        $currentApplicationStep = m::mock(Entity::class)->makePartial();

        $applicationStepsValues = [
            $previousApplicationStep,
            $currentApplicationStep
        ];

        $applicationPath = m::mock(ApplicationPath::class);
        $currentApplicationStep->expects('getApplicationPath')->withNoArgs()->andReturn($applicationPath);
        $applicationSteps = m::mock();
        $applicationPath->expects('getApplicationSteps')->withNoArgs()->andReturn($applicationSteps);
        $applicationSteps->expects('getValues')->withNoArgs()
            ->andReturn($applicationStepsValues);

        $this->assertSame(
            'check-answers',
            $currentApplicationStep->getNextStepSlug()
        );
    }

    public function testGetPreviousStepSlug(): void
    {
        $previousStepSlug = 'previous-slug';

        $previousApplicationStep = m::mock(Entity::class);
        $question = m::mock(Question::class);
        $previousApplicationStep->expects('getQuestion')->withNoArgs()->andReturn($question);
        $question->expects('getSlug')
            ->withNoArgs()
            ->andReturn($previousStepSlug);

        $currentApplicationStep = m::mock(Entity::class)->makePartial();

        $currentApplicationStep->expects('getPreviousApplicationStep')
            ->withNoArgs()
            ->andReturn($previousApplicationStep);

        $this->assertSame(
            $previousStepSlug,
            $currentApplicationStep->getPreviousStepSlug()
        );
    }

    public function testGetPreviousStepSlugNull(): void
    {
        $currentApplicationStep = m::mock(Entity::class)->makePartial();

        $currentApplicationStep->expects('getPreviousApplicationStep')
            ->withNoArgs()
            ->andThrow(new NotFoundException());

        $this->assertNull(
            $currentApplicationStep->getPreviousStepSlug()
        );
    }

    public function testGetPreviousApplicationStep(): void
    {
        $previousApplicationStep = m::mock(Entity::class)->makePartial();

        $currentApplicationStep = m::mock(Entity::class)->makePartial();

        $nextApplicationStep = m::mock(Entity::class)->makePartial();

        $applicationStepsValues = [
            $previousApplicationStep,
            $currentApplicationStep,
            $nextApplicationStep
        ];

        $applicationPath = m::mock(ApplicationPath::class);
        $currentApplicationStep->expects('getApplicationPath')->withNoArgs()->andReturn($applicationPath);
        $applicationSteps = m::mock();
        $applicationPath->expects('getApplicationSteps')->withNoArgs()->andReturn($applicationSteps);
        $applicationSteps->expects('getValues')->withNoArgs()
            ->andReturn($applicationStepsValues);

        $this->assertSame(
            $previousApplicationStep,
            $currentApplicationStep->getPreviousApplicationStep()
        );
    }

    public function testGetPreviousApplicationStepNotFound(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('No previous application step found');

        $currentApplicationStep = m::mock(Entity::class)->makePartial();

        $nextApplicationStep = m::mock(Entity::class)->makePartial();

        $applicationStepsValues = [
            $currentApplicationStep,
            $nextApplicationStep
        ];

        $applicationPath = m::mock(ApplicationPath::class);
        $currentApplicationStep->expects('getApplicationPath')->withNoArgs()->andReturn($applicationPath);
        $applicationSteps = m::mock();
        $applicationPath->expects('getApplicationSteps')->withNoArgs()->andReturn($applicationSteps);
        $applicationSteps->expects('getValues')->withNoArgs()
            ->andReturn($applicationStepsValues);

        $currentApplicationStep->getPreviousApplicationStep();
    }

    public function testGetFieldsetName(): void
    {
        $applicationStep = m::mock(Entity::class)->makePartial();
        $applicationStep->setId(345);

        $this->assertSame(
            'fieldset345',
            $applicationStep->getFieldsetName()
        );
    }

    public function testGetDecodedOptionSource(): void
    {
        $decodedOptionSource = [
            'option1' => 'value1',
            'option2' => 'value2'
        ];

        $applicationStep = m::mock(Entity::class)->makePartial();
        $question = m::mock(Question::class);
        $applicationStep->expects('getQuestion')->withNoArgs()->andReturn($question);
        $question->expects('getDecodedOptionSource')->withNoArgs()
            ->andReturn($decodedOptionSource);

        $this->assertSame(
            $decodedOptionSource,
            $applicationStep->getDecodedOptionSource()
        );
    }
}
