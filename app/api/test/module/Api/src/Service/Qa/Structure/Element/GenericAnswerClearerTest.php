<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Qa\Structure\Element;

use Dvsa\Olcs\Api\Domain\Exception\NotFoundException;
use Dvsa\Olcs\Api\Domain\Repository\Answer as AnswerRepository;
use Dvsa\Olcs\Api\Entity\Generic\Answer;
use Dvsa\Olcs\Api\Service\Qa\AnswerSaver\GenericAnswerProvider;
use Dvsa\Olcs\Api\Service\Qa\QaContext;
use Dvsa\Olcs\Api\Service\Qa\Structure\Element\GenericAnswerClearer;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * GenericAnswerClearerTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class GenericAnswerClearerTest extends MockeryTestCase
{
    private QaContext&m\MockInterface $qaContext;

    private GenericAnswerProvider&m\MockInterface $genericAnswerProvider;

    private AnswerRepository&m\MockInterface $answerRepo;

    private GenericAnswerClearer $genericAnswerClearer;

    #[\Override]
    public function setUp(): void
    {
        $this->qaContext = m::mock(QaContext::class);

        $this->genericAnswerProvider = m::mock(GenericAnswerProvider::class);

        $this->answerRepo = m::mock(AnswerRepository::class);

        $this->genericAnswerClearer = new GenericAnswerClearer(
            $this->genericAnswerProvider,
            $this->answerRepo
        );
    }

    public function testClear(): void
    {
        $answer = m::mock(Answer::class);

        $qaEntity = m::mock();
        $this->qaContext->expects('getQaEntity')->withNoArgs()->andReturn($qaEntity);
        $answers = m::mock();
        $qaEntity->expects('getAnswers')->withNoArgs()->andReturn($answers);
        $answers->shouldReceive('remove')
            ->with($answer)
            ->once()
            ->andReturnNull();

        $this->genericAnswerProvider->expects('get')
            ->with($this->qaContext)
            ->andReturn($answer);

        $this->answerRepo->shouldReceive('delete')
            ->with($answer)
            ->once()
            ->andReturnNull();

        $this->genericAnswerClearer->clear($this->qaContext);
    }

    public function testClearDeleteNotRequired(): void
    {
        $this->genericAnswerProvider->expects('get')
            ->with($this->qaContext)
            ->andThrow(new NotFoundException());

        $this->answerRepo->shouldReceive('delete')
            ->never();

        $this->genericAnswerClearer->clear($this->qaContext);
    }
}
