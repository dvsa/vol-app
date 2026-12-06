<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler\Letter\LetterInstanceTodo;

use Dvsa\Olcs\Api\Domain\CommandHandler\Letter\LetterInstanceTodo\UpdateContent as CommandHandler;
use Dvsa\Olcs\Api\Domain\Repository\LetterInstanceTodo as LetterInstanceTodoRepo;
use Dvsa\Olcs\Api\Entity\Letter\LetterInstanceTodo as LetterInstanceTodoEntity;
use Dvsa\Olcs\Api\Entity\Letter\LetterTodoVersion;
use Dvsa\Olcs\Transfer\Command\Letter\LetterInstanceTodo\UpdateContent as Cmd;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\Letter\LetterChangeTestTrait;
use Mockery as m;

/**
 * UpdateContent LetterInstanceTodo Test
 */
final class UpdateContentTest extends AbstractCommandHandlerTestCase
{
    use LetterChangeTestTrait;

    /** The standing wording, shared by every letter that pulls this to-do in. */
    private const STANDING = [
        'blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Standing wording']]],
    ];

    public function setUp(): void
    {
        $this->sut = new CommandHandler();
        $this->mockRepo('LetterInstanceTodo', LetterInstanceTodoRepo::class);

        $this->refData = [\Dvsa\Olcs\Api\Entity\Letter\LetterInstance::STATUS_DRAFT];

        parent::setUp();
    }

    public function testHandleCommand(): void
    {
        $todoId = 42;
        $editedDescription = '{"blocks":[{"type":"paragraph","data":{"text":"Hello world"}}],"version":"2.28.2"}';
        $expectedArray = json_decode($editedDescription, true);

        $command = Cmd::create([
            'id' => $todoId,
            'editedDescription' => $editedDescription,
            'version' => 1,
        ]);

        $entity = m::mock(LetterInstanceTodoEntity::class)->makePartial();
        $entity->setId($todoId);

        $entity->shouldReceive('setEditedDescriptionFromArray')
            ->with($expectedArray)
            ->once()
            ->andReturnSelf();

        $this->repoMap['LetterInstanceTodo']->shouldReceive('fetchUsingId')
            ->with($command)
            ->once()
            ->andReturn($entity);

        $this->repoMap['LetterInstanceTodo']->shouldReceive('save')
            ->with($entity)
            ->once()
            ->andReturnNull();

        $result = $this->sut->handleCommand($command);

        $this->assertSame($todoId, $result->getId('letterInstanceTodo'));
        $this->assertStringContainsString('updated successfully', (string) $result->getMessages()[0]);
    }

    public function testItDoesNotTouchTheSharedWording(): void
    {
        // The safety property of the whole feature: an edit is scoped to one letter, so every
        // other letter using this to-do keeps the standing wording. Uses a real entity rather
        // than a mock so the write actually happens and can be checked.
        $version = new LetterTodoVersion();
        $version->setDescription(self::STANDING);

        $entity = new LetterInstanceTodoEntity();
        $entity->setId(42);
        $entity->setLetterTodoVersion($version);

        $edited = ['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Edited for this operator']]]];
        $command = Cmd::create([
            'id' => 42,
            'editedDescription' => json_encode($edited),
            'version' => 1,
        ]);

        $this->repoMap['LetterInstanceTodo']->shouldReceive('fetchUsingId')->once()->andReturn($entity);
        $this->repoMap['LetterInstanceTodo']->shouldReceive('save')->once()->andReturnNull();

        $this->sut->handleCommand($command);

        $this->assertSame($edited, $entity->getEffectiveDescription());
        $this->assertSame(
            self::STANDING,
            $entity->getLetterTodoVersion()->getDescription(),
            'the shared letter_todo_version must never be written by an instance-scoped edit'
        );
    }

    /**
     * Final review: a sent letter's to-dos are what the operator received.
     */
    public function testCannotChangeASentLetter(): void
    {
        $letter = new \Dvsa\Olcs\Api\Entity\Letter\LetterInstance();
        $letter->setStatus(new \Dvsa\Olcs\Api\Entity\System\RefData(\Dvsa\Olcs\Api\Entity\Letter\LetterInstance::STATUS_SENT));
        $todo = new LetterInstanceTodoEntity();
        $letter->addLetterInstanceTodo($todo);

        $command = Cmd::create(['id' => 42, 'editedDescription' => '{"blocks":[]}', 'version' => 1]);
        $this->repoMap['LetterInstanceTodo']->expects('fetchUsingId')->andReturn($todo);
        $this->repoMap['LetterInstanceTodo']->shouldReceive('save')->never();

        $this->expectException(\Dvsa\Olcs\Api\Domain\Exception\ValidationException::class);
        $this->sut->handleCommand($command);
    }

    private function todoOn(\Dvsa\Olcs\Api\Entity\Letter\LetterInstance $letter): LetterInstanceTodoEntity
    {
        $version = new LetterTodoVersion();
        $version->setDescription(self::STANDING);
        $todo = new LetterInstanceTodoEntity();
        $todo->setLetterTodoVersion($version);
        $letter->addLetterInstanceTodo($todo);

        return $todo;
    }

    /**
     * PR review: changing a prepared letter takes it back to draft
     */
    public function testChangingAPreparedLetterTakesItBackToDraft(): void
    {
        $letter = $this->letterWithStatus(\Dvsa\Olcs\Api\Entity\Letter\LetterInstance::STATUS_READY);
        $this->repoMap['LetterInstanceTodo']->expects('fetchUsingId')->andReturn($this->todoOn($letter));
        $this->repoMap['LetterInstanceTodo']->shouldReceive('save')->once()->andReturnNull();

        $this->sut->handleCommand(Cmd::create(['id' => 42, 'editedDescription' => self::editorJson('New wording'), 'version' => 1]));

        $this->assertTrue($letter->isDraft());
        $this->assertLetterRowWritten($letter);
    }

    public function testSavingWithNothingChangedLeavesAPreparedLetterPrepared(): void
    {
        $letter = $this->letterWithStatus(\Dvsa\Olcs\Api\Entity\Letter\LetterInstance::STATUS_READY);
        $this->repoMap['LetterInstanceTodo']->expects('fetchUsingId')->andReturn($this->todoOn($letter));
        $this->repoMap['LetterInstanceTodo']->shouldReceive('save')->once()->andReturnNull();

        $this->sut->handleCommand(Cmd::create(['id' => 42, 'editedDescription' => self::editorJson('Standing wording', 7), 'version' => 1]));

        $this->assertTrue($letter->isReady());
        $this->assertLetterRowWritten($letter);
    }

    public function testAClashWithAnotherChangeToTheLetterSaysSo(): void
    {
        $letter = $this->letterWithStatus(\Dvsa\Olcs\Api\Entity\Letter\LetterInstance::STATUS_DRAFT);
        $this->repoMap['LetterInstanceTodo']->expects('fetchUsingId')->andReturn($this->todoOn($letter));
        $this->repoMap['LetterInstanceTodo']->shouldReceive('save')->once()->andThrow(self::clash());

        $this->expectClashMessage();
        $this->sut->handleCommand(Cmd::create(['id' => 42, 'editedDescription' => self::editorJson('New wording'), 'version' => 1]));
    }
}
