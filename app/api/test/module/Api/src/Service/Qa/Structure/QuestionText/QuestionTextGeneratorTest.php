<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\QuestionText;

use Dvsa\Olcs\Api\Entity\Generic\QuestionText as QuestionTextEntity;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Dvsa\Olcs\Api\Service\Qa\Structure\FilteredTranslateableText;
use Dvsa\Olcs\Api\Service\Qa\Structure\JsonDecodingFilteredTranslateableTextGenerator;
use Dvsa\Olcs\Api\Service\Qa\Structure\QuestionText\QuestionText;
use Dvsa\Olcs\Api\Service\Qa\Structure\QuestionText\QuestionTextFactory;
use Dvsa\Olcs\Api\Service\Qa\Structure\QuestionText\QuestionTextGenerator;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationStep;
use Dvsa\Olcs\Api\Entity\Generic\Question;

/**
 * QuestionTextGeneratorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class QuestionTextGeneratorTest extends MockeryTestCase
{
    public function testGenerate(): void
    {
        $questionKey = '{"questionKeyJson"}';
        $questionSummaryKey = '{"questionSummaryKeyJson"}';
        $detailsKey = '{"detailsKeyJson"}';
        $guidanceKey = '{"guidanceKeyJson"}';
        $additionalGuidanceKey = '{"additionalGuidanceKeyJson"}';

        $transformedQuestionKey = m::mock(FilteredTranslateableText::class);
        $transformedQuestionSummaryKey = m::mock(FilteredTranslateableText::class);
        $transformedDetailsKey = m::mock(FilteredTranslateableText::class);
        $transformedGuidanceKey = m::mock(FilteredTranslateableText::class);
        $transformedAdditionalGuidanceKey = m::mock(FilteredTranslateableText::class);

        $questionText = m::mock(QuestionText::class);

        $questionTextEntity = m::mock(QuestionTextEntity::class);
        $questionTextEntity->expects('getQuestionKey')->withNoArgs()
            ->andReturn($questionKey);
        $questionTextEntity->expects('getQuestionSummaryKey')->withNoArgs()
            ->andReturn($questionSummaryKey);
        $questionTextEntity->expects('getDetailsKey')->withNoArgs()
            ->andReturn($detailsKey);
        $questionTextEntity->expects('getGuidanceKey')->withNoArgs()
            ->andReturn($guidanceKey);
        $questionTextEntity->expects('getAdditionalGuidanceKey')->withNoArgs()
            ->andReturn($additionalGuidanceKey);

        $questionTextFactory = m::mock(QuestionTextFactory::class);
        $questionTextFactory->expects('create')
            ->with(
                $transformedQuestionKey,
                $transformedQuestionSummaryKey,
                $transformedDetailsKey,
                $transformedGuidanceKey,
                $transformedAdditionalGuidanceKey
            )
            ->andReturn($questionText);

        $jsonDecodingFilteredTranslateableTextGenerator = m::mock(
            JsonDecodingFilteredTranslateableTextGenerator::class
        );
        $jsonDecodingFilteredTranslateableTextGenerator->expects('generate')
            ->with($questionKey)
            ->andReturn($transformedQuestionKey);
        $jsonDecodingFilteredTranslateableTextGenerator->expects('generate')
            ->with($questionSummaryKey)
            ->andReturn($transformedQuestionSummaryKey);
        $jsonDecodingFilteredTranslateableTextGenerator->expects('generate')
            ->with($detailsKey)
            ->andReturn($transformedDetailsKey);
        $jsonDecodingFilteredTranslateableTextGenerator->expects('generate')
            ->with($guidanceKey)
            ->andReturn($transformedGuidanceKey);
        $jsonDecodingFilteredTranslateableTextGenerator->expects('generate')
            ->with($additionalGuidanceKey)
            ->andReturn($transformedAdditionalGuidanceKey);

        $qaContext = m::mock(QaContext::class);
        $applicationStepEntity = m::mock(ApplicationStep::class);
        $qaContext->expects('getApplicationStepEntity')->withNoArgs()->andReturn($applicationStepEntity);
        $question = m::mock(Question::class);
        $applicationStepEntity->expects('getQuestion')->withNoArgs()->andReturn($question);
        $question->expects('getActiveQuestionText')->withNoArgs()
            ->andReturn($questionTextEntity);

        $questionTextGenerator = new QuestionTextGenerator(
            $questionTextFactory,
            $jsonDecodingFilteredTranslateableTextGenerator
        );

        $this->assertSame(
            $questionText,
            $questionTextGenerator->generate($qaContext)
        );
    }
}
