<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Validation\Handlers\Messaging;

use Dvsa\Olcs\Api\Domain\Repository\MessagingConversation as ConversationRepo;
use Dvsa\Olcs\Api\Domain\Validation\Handlers\Messaging\CanCreateMessageWithConversation;
use Dvsa\Olcs\Api\Entity\Messaging\MessagingConversation;
use Dvsa\Olcs\Api\Entity\User\Permission;
use Dvsa\Olcs\Transfer\Command\CommandInterface;
use Dvsa\OlcsTest\Api\Domain\Validation\Handlers\AbstractHandlerTestCase;
use Mockery as m;

final class CanCreateMessageWithConversationTest extends AbstractHandlerTestCase
{
    /**
     * @var CanCreateMessageWithConversation
     */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = new CanCreateMessageWithConversation();

        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestIsValid')]
    public function testIsValid(mixed $canAccess, mixed $hasPermission, mixed $isOpen, mixed $expected): void
    {
        /** @var CommandInterface $dto */
        $conversationId = 1;
        $permission = Permission::CAN_REPLY_TO_CONVERSATIONS;
        $dto = m::mock(CommandInterface::class);

        $this->setIsGranted($permission, $hasPermission);

        if ($hasPermission === false) {
            $this->assertSame($expected, $this->sut->isValid($dto));
        } else {
            $mockRepo = $this->mockRepo(ConversationRepo::class);

            $mockConversationEntity = m::mock(MessagingConversation::class);
            $mockConversationEntity->expects('getIsClosed')->withNoArgs()->andReturn(!$isOpen);

            $mockRepo->expects('fetchById')->with($conversationId)->andReturn($mockConversationEntity);

            $this->setIsValid('canAccessConversation', [$conversationId], $canAccess);

            $dto->shouldAllowMockingMethod('getConversation')->shouldReceive('getConversation')->withNoArgs()->once()->andReturn($conversationId);

            $this->assertSame($expected, $this->sut->isValid($dto));
        }
    }

    public static function dpTestIsValid(): \Iterator
    {
        yield [true, true, true, true];
        yield [true, true, false, false];
        yield [true, false, true, false];
        yield [true, false, false, false];
        yield [false, true, true, false];
        yield [false, true, false, false];
        yield [false, false, true, false];
        yield [false, false, false, false];
    }
}
