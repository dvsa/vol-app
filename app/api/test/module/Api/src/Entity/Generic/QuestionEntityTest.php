<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Entity\Generic;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Domain\Util\DateTime\DateTime;
use Dvsa\Olcs\Api\Entity\Generic\Answer;
use Dvsa\Olcs\Api\Entity\Generic\Question as Entity;
use Dvsa\Olcs\Api\Entity\Generic\QuestionText as QuestionTextEntity;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Service\Qa\QaEntityInterface;
use Dvsa\OlcsTest\Api\Entity\Abstracts\EntityTester;
use Mockery as m;

/**
 * Question Entity Unit Tests
 *
 * Initially auto-generated but won't be overridden
 */
final class QuestionEntityTest extends EntityTester
{
    /**
     * Define the entity to test
     *
     * @var string
     */
    protected $entityClass = Entity::class;

    #[\Override]
    public function setUp(): void
    {
        $this->entity = $this->instantiate($this->entityClass);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpIsCustom')]
    public function testIsCustom(mixed $id, mixed $expected): void
    {
        $questionType = new RefData($id);

        $this->entity->setQuestionType($questionType);

        $this->assertSame($expected, $this->entity->isCustom());
    }

    public static function dpIsCustom(): \Iterator
    {
        yield [Entity::QUESTION_TYPE_STRING, false];
        yield [Entity::QUESTION_TYPE_INTEGER, false];
        yield [Entity::QUESTION_TYPE_BOOLEAN, false];
        yield [Entity::QUESTION_TYPE_CUSTOM, true];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetActiveQuestionText')]
    public function testGetActiveQuestionText(mixed $questionTexts, mixed $dateToCheck, mixed $expected): void
    {
        $this->entity->setQuestionTexts($questionTexts);

        $this->assertSame($expected, $this->entity->getActiveQuestionText($dateToCheck));
    }

    public static function dpGetActiveQuestionText(): array
    {
        $inPast = new DateTime('last year');
        $lastWeek = new DateTime('-1 week');
        $yesterday = new DateTime('yesterday');
        $inFuture = new DateTime('next year');

        $questionTextInPast = new QuestionTextEntity();
        $questionTextInPast->setEffectiveFrom($inPast);

        $questionTextYesterday = new QuestionTextEntity();
        $questionTextYesterday->setEffectiveFrom($yesterday);

        $questionTextInFuture = new QuestionTextEntity();
        $questionTextInFuture->setEffectiveFrom($inFuture);

        return [
            'only one app path - in the past' => [
                'questionTexts' => new ArrayCollection([$questionTextInPast]),
                'dateToCheck' => null,
                'expected' => $questionTextInPast,
            ],
            'two app paths - both in the past' => [
                'questionTexts' => new ArrayCollection([$questionTextInPast, $questionTextYesterday]),
                'dateToCheck' => null,
                'expected' => $questionTextYesterday,
            ],
            'two app paths - both in the past - check against yesterdays date' => [
                'questionTexts' => new ArrayCollection([$questionTextInPast, $questionTextYesterday]),
                'dateToCheck' => $yesterday,
                'expected' => $questionTextYesterday,
            ],
            'two app paths - both in the past - check against last weeks date' => [
                'questionTexts' => new ArrayCollection([$questionTextInPast, $questionTextYesterday]),
                'dateToCheck' => $lastWeek,
                'expected' => $questionTextInPast,
            ],
            'three app paths - two in the past and one in the future' => [
                'questionTexts' => new ArrayCollection(
                    [$questionTextInPast, $questionTextYesterday, $questionTextInFuture]
                ),
                'dateToCheck' => null,
                'expected' => $questionTextYesterday,
            ],
            'only one app path - in the future' => [
                'questionTexts' => new ArrayCollection([$questionTextInFuture]),
                'dateToCheck' => null,
                'expected' => null,
            ],
        ];
    }

    public function testGetDecodedOptionSource(): void
    {
        $optionSourceAsJson = '{"option1": "value1", "option2": "value2"}';

        $optionSourceAsArray = [
            'option1' => 'value1',
            'option2' => 'value2'
        ];

        $entity = m::mock(Entity::class)->makePartial();
        $entity->setOptionSource($optionSourceAsJson);

        $this->assertSame(
            $optionSourceAsArray,
            $entity->getDecodedOptionSource()
        );
    }

    public function testGetStandardAnswer(): void
    {
        $activeQuestionTextId = 77;

        $answerValue = 'foo';

        $answer1 = m::mock(Answer::class);
        $questionText = m::mock(QuestionTextEntity::class);
        $answer1->expects('getQuestionText')->withNoArgs()->andReturn($questionText);
        $questionText->expects('getId')
            ->withNoArgs()
            ->andReturn(70);

        $answer2 = m::mock(Answer::class);
        $answer2->expects('getValue')
            ->withNoArgs()
            ->andReturn($answerValue);
        $questionTextMock = m::mock(QuestionTextEntity::class);
        $answer2->expects('getQuestionText')->withNoArgs()->andReturn($questionTextMock);
        $questionTextMock->expects('getId')
            ->withNoArgs()
            ->andReturn($activeQuestionTextId);

        $answer3 = m::mock(Answer::class);

        $answersArrayCollection = new ArrayCollection([$answer1, $answer2, $answer3]);

        $qaEntity = m::mock(QaEntityInterface::class);
        $qaEntity->shouldAllowMockingMethod('getAnswers')->expects('getAnswers')
            ->withNoArgs()
            ->andReturn($answersArrayCollection);

        $applicationPathLockedOn = m::mock(\DateTime::class);

        $activeQuestionText = m::mock(QuestionTextEntity::class);
        $activeQuestionText->expects('getId')
            ->withNoArgs()
            ->andReturn($activeQuestionTextId);

        $entity = m::mock(Entity::class)->makePartial();
        $entity->expects('getActiveQuestionText')
            ->with($applicationPathLockedOn)
            ->andReturn($activeQuestionText);

        $this->assertSame(
            $answerValue,
            $entity->getStandardAnswer($qaEntity, $applicationPathLockedOn)
        );
    }

    public function testGetActiveQuestionTextReturnsTheLaterOfTwoLoadedDateStringsBeforeTheDate(): void
    {
        $earlier = new QuestionTextEntity();
        $earlier->setEffectiveFrom('2020-01-02T03:04:05+0000');
        $later = new QuestionTextEntity();
        $later->setEffectiveFrom('2021-01-02T03:04:05+0000');

        $sut = $this->entity;
        $sut->setQuestionTexts(new ArrayCollection([$earlier, $later]));

        $this->assertSame($later, $sut->getActiveQuestionText(new DateTime('2022-06-01')));
    }

    #[\PHPUnit\Framework\Attributes\Group('pins-current-behaviour')]
    public function testGetActiveQuestionTextReturnsALoadedDateStringAfterTheDate(): void
    {
        $before = new QuestionTextEntity();
        $before->setEffectiveFrom('2020-01-02T03:04:05+0000');
        $after = new QuestionTextEntity();
        $after->setEffectiveFrom('2099-01-02T03:04:05+0000');

        $sut = $this->entity;
        $sut->setQuestionTexts(new ArrayCollection([$before, $after]));

        $this->assertSame($after, $sut->getActiveQuestionText(new DateTime('2022-06-01')));
    }
}
