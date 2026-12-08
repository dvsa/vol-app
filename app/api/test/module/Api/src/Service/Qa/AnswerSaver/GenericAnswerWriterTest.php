<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\AnswerSaver;

use Dvsa\Olcs\Api\Domain\Exception\NotFoundException;
use Dvsa\Olcs\Api\Domain\Repository\Answer as AnswerRepository;
use Dvsa\Olcs\Api\Entity\Generic\ApplicationStep;
use Dvsa\Olcs\Api\Entity\Generic\Question;
use Dvsa\Olcs\Api\Entity\Generic\QuestionText;
use Dvsa\Olcs\Api\Service\Qa\AnswerSaver\AnswerFactory;
use Dvsa\Olcs\Api\Service\Qa\AnswerSaver\GenericAnswerProvider;
use Dvsa\Olcs\Api\Service\Qa\AnswerSaver\GenericAnswerWriter;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Dvsa\Olcs\Api\Service\Qa\QaEntityInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Generic\Answer;

/**
 * GenericAnswerWriterTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class GenericAnswerWriterTest extends MockeryTestCase
{
    private int $answerValue;

    private Answer&m\MockInterface $answer;

    private AnswerRepository&m\MockInterface $answerRepo;

    private AnswerFactory&m\MockInterface $answerFactory;

    private Question&m\MockInterface $question;

    private QaEntityInterface&m\MockInterface $qaEntity;

    private QaContext&m\MockInterface $qaContext;

    private GenericAnswerProvider&m\MockInterface $genericAnswerProvider;

    private GenericAnswerWriter $genericAnswerWriter;

    #[\Override]
    public function setUp(): void
    {
        $questionId = 43;

        $questionType = Question::QUESTION_TYPE_STRING;

        $qaEntityId = 47;

        $this->answerValue = 866;

        $this->answer = m::mock(Answer::class);

        $this->answerRepo = m::mock(AnswerRepository::class);

        $this->answerFactory = m::mock(AnswerFactory::class);

        $this->question = m::mock(Question::class);

        $applicationStep = m::mock(ApplicationStep::class);
        $applicationStep->expects('getQuestion')
            ->withNoArgs()
            ->andReturn($this->question);

        $this->qaEntity = m::mock(QaEntityInterface::class);
        $this->qaEntity->shouldAllowMockingMethod('addAnswers')->shouldReceive('addAnswers')
            ->with($this->answer)
            ->once()
            ->andReturnNull();

        $this->qaContext = m::mock(QaContext::class);
        $this->qaContext->expects('getApplicationStepEntity')
            ->withNoArgs()
            ->andReturn($applicationStep);
        $this->qaContext->expects('getQaEntity')
            ->withNoArgs()
            ->andReturn($this->qaEntity);

        $this->genericAnswerProvider = m::mock(GenericAnswerProvider::class);

        $this->genericAnswerWriter = new GenericAnswerWriter(
            $this->genericAnswerProvider,
            $this->answerFactory,
            $this->answerRepo
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpForceQuestionType')]
    public function testSaveAnswerAlreadyExists(mixed $questionType, mixed $forcedType, mixed $expectedType): void
    {
        $this->answer->shouldReceive('setValue')
            ->with($expectedType, $this->answerValue)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();
        $this->answerRepo->shouldReceive('save')
            ->with($this->answer)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->question->expects('getQuestionType')->withNoArgs()
            ->andReturn($questionType);

        $this->genericAnswerProvider->expects('get')
            ->with($this->qaContext)
            ->andReturn($this->answer);

        $this->genericAnswerWriter->write(
            $this->qaContext,
            $this->answerValue,
            $forcedType
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpForceQuestionType')]
    public function testSaveAnswerRequiresCreation(mixed $questionType, mixed $forcedType, mixed $expectedType): void
    {
        $questionText = m::mock(QuestionText::class);

        $this->question->expects('getActiveQuestionText')->withNoArgs()
            ->andReturn($questionText);
        $this->question->expects('getQuestionType')->withNoArgs()
            ->andReturn($questionType);

        $this->genericAnswerProvider->expects('get')
            ->with($this->qaContext)
            ->andThrow(new NotFoundException());

        $this->answer->shouldReceive('setValue')
            ->with($expectedType, $this->answerValue)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->answerRepo->shouldReceive('save')
            ->with($this->answer)
            ->once()
            ->globally()
            ->ordered()
            ->andReturnNull();

        $this->answerFactory->expects('create')
            ->with($questionText, $this->qaEntity)
            ->andReturn($this->answer);

        $this->genericAnswerWriter->write(
            $this->qaContext,
            $this->answerValue,
            $forcedType
        );
    }

    public static function dpForceQuestionType(): \Iterator
    {
        yield [Question::QUESTION_TYPE_INTEGER, null, Question::QUESTION_TYPE_INTEGER];
        yield [Question::QUESTION_TYPE_STRING, null, Question::QUESTION_TYPE_STRING];
        yield [Question::QUESTION_TYPE_STRING, Question::QUESTION_TYPE_INTEGER, Question::QUESTION_TYPE_INTEGER];
        yield [Question::QUESTION_TYPE_STRING, Question::QUESTION_TYPE_BOOLEAN, Question::QUESTION_TYPE_BOOLEAN];
    }
}
