<?php

/**
 * Flash Messenger Helper Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

declare(strict_types=1);

namespace CommonTest\Service\Helper;

use Common\Service\FlashMessenger\FlashMessengerInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\Service\Helper\FlashMessengerHelperService;

/**
 * Flash Messenger Helper Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class FlashMessengerHelperServiceTest extends MockeryTestCase
{
    /**
     * Holds the SUT
     *
     * @var \Common\Service\Helper\FlashMessengerHelperService
     */
    private $sut;

    private $mockFlashMessenger;

    /**
     * Setup the sut
     */
    #[\Override]
    protected function setUp(): void
    {
        $this->mockFlashMessenger = m::mock(FlashMessengerInterface::class);

        $this->sut = new FlashMessengerHelperService($this->mockFlashMessenger);
    }

    #[\PHPUnit\Framework\Attributes\Group('helper_service')]
    #[\PHPUnit\Framework\Attributes\Group('flash_messenger_helper_service')]
    public function testAddErrorMessage(): void
    {
        $message = 'foo';

        $this->mockFlashMessenger->shouldReceive('addErrorMessage')
            ->once()
            ->with($message)
            ->andReturnSelf();

        $this->assertSame($this->mockFlashMessenger, $this->sut->addErrorMessage($message));
    }

    #[\PHPUnit\Framework\Attributes\Group('helper_service')]
    #[\PHPUnit\Framework\Attributes\Group('flash_messenger_helper_service')]
    public function testAddProminentErrorMessage(): void
    {
        $message = 'foo';

        $this->mockFlashMessenger->shouldReceive('getNamespace')->withNoArgs()->once()->andReturn('default');
        $this->mockFlashMessenger->shouldReceive('setNamespace')->once()->with('prominent-error')->andReturnSelf();
        $this->mockFlashMessenger->shouldReceive('addMessage')->once()->with('foo')->andReturnSelf();
        $this->mockFlashMessenger->shouldReceive('setNamespace')->once()->with('default')->andReturnSelf();

        $this->sut->addProminentErrorMessage($message);
    }

    #[\PHPUnit\Framework\Attributes\Group('helper_service')]
    #[\PHPUnit\Framework\Attributes\Group('flash_messenger_helper_service')]
    public function testAddSuccessMessage(): void
    {
        $message = 'foo';

        $this->mockFlashMessenger->shouldReceive('addSuccessMessage')
            ->once()
            ->with($message)
            ->andReturnSelf();

        $this->assertSame($this->mockFlashMessenger, $this->sut->addSuccessMessage($message));
    }

    #[\PHPUnit\Framework\Attributes\Group('helper_service')]
    #[\PHPUnit\Framework\Attributes\Group('flash_messenger_helper_service')]
    public function testAddWarningMessage(): void
    {
        $message = 'foo';

        $this->mockFlashMessenger->shouldReceive('addWarningMessage')
            ->once()
            ->with($message)
            ->andReturnSelf();

        $this->assertSame($this->mockFlashMessenger, $this->sut->addWarningMessage($message));
    }

    #[\PHPUnit\Framework\Attributes\Group('helper_service')]
    #[\PHPUnit\Framework\Attributes\Group('flash_messenger_helper_service')]
    public function testAddInfoMessage(): void
    {
        $message = 'foo';

        $this->mockFlashMessenger->shouldReceive('addInfoMessage')
            ->once()
            ->with($message)
            ->andReturnSelf();

        $this->assertSame($this->mockFlashMessenger, $this->sut->addInfoMessage($message));
    }

    public function testCurrentMessages(): void
    {
        $this->sut->addCurrentInfoMessage('info message');
        $this->sut->addCurrentInfoMessage('info message 2');
        $this->sut->addCurrentErrorMessage('error message');
        $this->sut->addCurrentWarningMessage('warning message');
        $this->sut->addCurrentSuccessMessage('success message');
        $this->sut->addCurrentMessage('success', 'success message 2');
        $this->sut->addCurrentUnknownError();

        $this->assertSame(['info message', 'info message 2'], $this->sut->getCurrentMessages('info'));
        $this->assertSame(['success message', 'success message 2'], $this->sut->getCurrentMessages('success'));
        $this->assertSame(['error message', 'unknown-error'], $this->sut->getCurrentMessages('error'));
        $this->assertSame(['warning message'], $this->sut->getCurrentMessages('warning'));
    }

    public function testAddUnknownError(): void
    {
        $this->mockFlashMessenger->shouldReceive('addErrorMessage')
            ->once()
            ->with('unknown-error')
            ->andReturnSelf();

        $this->assertSame($this->mockFlashMessenger, $this->sut->addUnknownError());
    }

    public function testAddConflictError(): void
    {
        $this->mockFlashMessenger->shouldReceive('addErrorMessage')
            ->once()
            ->with('conflict-error')
            ->andReturnSelf();

        $this->assertSame($this->mockFlashMessenger, $this->sut->addConflictError());
    }

    public static function dpAddErrorMessages(): array
    {
        return [
            'wrapped in messages, keyed string' => [
                ['messages' => ['err_team_exists' => 'Team with such a name already exists']],
                ['Team with such a name already exists'],
            ],
            'wrapped in messages, nested' => [
                ['messages' => ['role' => ['ERR_A'], 'other' => ['ERR_B', 'ERR_C']]],
                ['ERR_A', 'ERR_B', 'ERR_C'],
            ],
            'flat list' => [
                ['FOO', 'BAR'],
                ['FOO', 'BAR'],
            ],
            'non-strings and blanks skipped' => [
                ['messages' => ['', '  ', null, [], 123, 'KEEP']],
                ['KEEP'],
            ],
            'empty messages' => [
                ['messages' => []],
                [],
            ],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpAddErrorMessages')]
    public function testAddErrorMessages(array $errors, array $expected): void
    {
        foreach ($expected as $message) {
            $this->mockFlashMessenger->shouldReceive('addErrorMessage')
                ->once()
                ->with($message)
                ->ordered()
                ->andReturnSelf();
        }

        if ($expected === []) {
            $this->mockFlashMessenger->shouldNotReceive('addErrorMessage');
        }

        $this->assertSame(count($expected), $this->sut->addErrorMessages($errors));
    }
}
