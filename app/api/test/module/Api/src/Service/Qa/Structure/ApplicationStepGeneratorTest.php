<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure;

use Dvsa\Olcs\Api\Domain\FormControlServiceManager;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationStep as ApplicationStepEntity;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Dvsa\Olcs\Api\Service\Qa\Strategy\FormControlStrategyInterface;
use Dvsa\Olcs\Api\Service\Qa\Structure\ApplicationStep;
use Dvsa\Olcs\Api\Service\Qa\Structure\ApplicationStepFactory;
use Dvsa\Olcs\Api\Service\Qa\Structure\ApplicationStepGenerator;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\ElementGeneratorContext;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\ElementGeneratorContextGenerator;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\ElementInterface;
use Dvsa\Olcs\Api\Service\Qa\Structure\ValidatorList;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Generic\Question;
use Dvsa\Olcs\Api\Entity\Generic\QuestionText;

/**
 * ApplicationStepGeneratorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class ApplicationStepGeneratorTest extends MockeryTestCase
{
    public function testGenerate(): void
    {
        $frontendType = 'checkbox';
        $fieldsetName = 'fieldset123';
        $questionShortKey = 'Cabotage';
        $questionId = 47;
        $questionSlug = 'question-slug';
        $applicationStepEnabled = true;
        $elementContainer = 'element-container';

        $question = m::mock(Question::class);
        $activeQuestionText = m::mock(QuestionText::class);
        $question->expects('getActiveQuestionText')->withNoArgs()->andReturn($activeQuestionText);
        $activeQuestionText->expects('getQuestionShortKey')
            ->withNoArgs()
            ->andReturn($questionShortKey);
        $question->expects('getSlug')
            ->withNoArgs()
            ->andReturn($questionSlug);

        $applicationStepEntity = m::mock(ApplicationStepEntity::class);
        $applicationStepEntity->expects('getFieldsetName')->withNoArgs()
            ->andReturn($fieldsetName);
        $applicationStepEntity->expects('getQuestion')->withNoArgs()
            ->andReturn($question);

        $qaContext = m::mock(QaContext::class);
        $qaContext->expects('getApplicationStepEntity')
            ->withNoArgs()
            ->andReturn($applicationStepEntity);
        $qaContext->expects('isApplicationStepEnabled')
            ->withNoArgs()
            ->andReturnTrue();

        $element = m::mock(ElementInterface::class);
        $validatorList = m::mock(ValidatorList::class);

        $elementGeneratorContext = m::mock(ElementGeneratorContext::class);
        $elementGeneratorContext->expects('getValidatorList')
            ->withNoArgs()
            ->andReturn($validatorList);

        $formControlStrategy = m::mock(FormControlStrategyInterface::class);
        $formControlStrategy->expects('getFrontendType')->withNoArgs()
            ->andReturn($frontendType);
        $formControlStrategy->expects('getElement')
            ->with($elementGeneratorContext)
            ->andReturn($element);

        $formControlServiceManager = m::mock(FormControlServiceManager::class);
        $formControlServiceManager->expects('getByApplicationStep')
            ->with($applicationStepEntity)
            ->andReturn($formControlStrategy);

        $applicationStep = m::mock(ApplicationStep::class);

        $applicationStepFactory = m::mock(ApplicationStepFactory::class);
        $applicationStepFactory->expects('create')
            ->with(
                $frontendType,
                $fieldsetName,
                $questionShortKey,
                $questionSlug,
                $applicationStepEnabled,
                $element,
                $validatorList
            )
            ->andReturn($applicationStep);

        $elementGeneratorContextGenerator = m::mock(ElementGeneratorContextGenerator::class);
        $elementGeneratorContextGenerator->expects('generate')
            ->with($qaContext, $elementContainer)
            ->andReturn($elementGeneratorContext);

        $applicationStepGenerator = new ApplicationStepGenerator(
            $formControlServiceManager,
            $applicationStepFactory,
            $elementGeneratorContextGenerator
        );

        $this->assertSame(
            $applicationStep,
            $applicationStepGenerator->generate($qaContext, $elementContainer)
        );
    }
}
