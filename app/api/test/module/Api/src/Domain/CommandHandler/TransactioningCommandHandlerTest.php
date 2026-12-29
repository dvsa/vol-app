<?php

declare(strict_types=1);

/**
 * Transactioning Command Handler Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Api\Domain\CommandHandler;

use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\CommandHandler\CommandHandlerInterface;
use Dvsa\Olcs\Api\Domain\Exception\DisabledHandlerException;
use Dvsa\Olcs\Api\Domain\Repository\TransactionManagerInterface;
use Dvsa\Olcs\Transfer\Command\CommandInterface;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\CommandHandler\TransactioningCommandHandler;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * Transactioning Command Handler Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class TransactioningCommandHandlerTest extends MockeryTestCase
{
    private CommandHandlerInterface&m\MockInterface $wrapped;

    private TransactionManagerInterface&m\MockInterface $repo;

    private TransactioningCommandHandler $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->wrapped = m::mock(CommandHandlerInterface::class);
        $this->repo = m::mock(TransactionManagerInterface::class);

        $this->sut = new TransactioningCommandHandler($this->wrapped, $this->repo);
    }

    public function testGetWrapped(): void
    {
        $this->assertSame($this->wrapped, $this->sut->getWrapped());
    }

    public function testHandleCommand(): void
    {
        $command = m::mock(CommandInterface::class);

        $this->repo->shouldReceive('beginTransaction')->withNoArgs()->once()->andReturnNull();

        $this->wrapped->shouldReceive('handleCommand')->once()->with($command)->andReturn(['result']);

        $this->repo->shouldReceive('commit')->withNoArgs()->once()->andReturnNull();

        $this->assertSame(['result'], $this->sut->handleCommand($command));
    }

    public function testHandleCommandException(): void
    {
        $this->expectException(\Exception::class);

        $command = m::mock(CommandInterface::class);

        $this->repo->shouldReceive('beginTransaction')->withNoArgs()->once()->andReturnNull();

        $this->wrapped->shouldReceive('handleCommand')->once()->with($command)->andReturn(['result']);

        $this->repo->shouldReceive('commit')->withNoArgs()->once()->andThrow(new \Exception());

        $this->repo->shouldReceive('rollback')->withNoArgs()->once()->andReturnNull();

        $this->sut->handleCommand($command);
    }

    public function testHandleCommandErrorRollsBackAndRethrows(): void
    {
        $this->expectException(\Error::class);
        $this->expectExceptionMessage('Call to a member function getId() on null');

        $command = m::mock(CommandInterface::class);

        $this->repo->expects('beginTransaction')->withNoArgs()->andReturnNull();

        $this->wrapped->expects('handleCommand')
            ->with($command)
            ->andThrow(new \Error('Call to a member function getId() on null'));

        $this->repo->expects('rollback')->withNoArgs()->andReturnNull();
        $this->repo->shouldReceive('commit')->never();

        $this->sut->handleCommand($command);
    }

    public function testAfterCommitRunsOnceTheOutermostTransactionHasCommitted(): void
    {
        $command = m::mock(CommandInterface::class);
        $wrapped = $this->handlerWithAfterCommit();

        $this->repo->expects('beginTransaction')->withNoArgs()->andReturnNull();
        $this->repo->expects('commit')->withNoArgs()->andReturnNull();
        $this->repo->expects('isTransactionActive')->withNoArgs()->andReturnFalse();

        $this->assertSame(['handled', 'after commit'], (new TransactioningCommandHandler($wrapped, $this->repo))->handleCommand($command)->getMessages());
    }

    public function testAfterCommitWaitsWhenAnotherHandlersTransactionIsStillOpen(): void
    {
        $command = m::mock(CommandInterface::class);
        $wrapped = $this->handlerWithAfterCommit();

        $this->repo->expects('beginTransaction')->withNoArgs()->andReturnNull();
        $this->repo->expects('commit')->withNoArgs()->andReturnNull();
        $this->repo->expects('isTransactionActive')->withNoArgs()->andReturnTrue();

        $this->assertSame(['handled'], (new TransactioningCommandHandler($wrapped, $this->repo))->handleCommand($command)->getMessages());
    }

    public function testAfterCommitDoesNotRunWhenTheCommitFails(): void
    {
        $command = m::mock(CommandInterface::class);
        $wrapped = $this->handlerWithAfterCommit();

        $this->repo->expects('beginTransaction')->withNoArgs()->andReturnNull();
        $this->repo->expects('commit')->withNoArgs()->andThrow(new \Exception('commit failed'));
        $this->repo->expects('rollback')->withNoArgs()->andReturnNull();
        $this->repo->shouldReceive('isTransactionActive')->never();

        try {
            (new TransactioningCommandHandler($wrapped, $this->repo))->handleCommand($command);
            $this->fail('The commit failure was not rethrown');
        } catch (\Exception $e) {
            $this->assertSame('commit failed', $e->getMessage());
        }

        $this->assertSame(['handled'], $wrapped->result->getMessages());
    }

    private function handlerWithAfterCommit(): CommandHandlerInterface
    {
        return new class implements CommandHandlerInterface {
            public Result $result;

            #[\Override]
            public function handleCommand(CommandInterface $command)
            {
                $this->result = new Result();
                $this->result->addMessage('handled');

                return $this->result;
            }

            public function afterCommit(): void
            {
                $this->result->addMessage('after commit');
            }

            #[\Override]
            public function checkEnabled(): bool
            {
                return true;
            }
        };
    }

    public function testCheckEnabled(): void
    {
        $isEnabled = true;
        $this->wrapped->shouldReceive('checkEnabled')->withNoArgs()->once()->andReturn($isEnabled);
        $this->assertSame($isEnabled, $this->sut->checkEnabled());
    }

    public function testCheckEnabledExceptionPassedBack(): void
    {
        $this->expectException(DisabledHandlerException::class);
        $this->wrapped->shouldReceive('checkEnabled')->withNoArgs()->once()->andThrow(DisabledHandlerException::class);
        $this->sut->checkEnabled();
    }
}
