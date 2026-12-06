<?php

declare(strict_types=1);

/**
 * Process Inspection Request Email Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Email\Domain\CommandHandler;

use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\Exception\NotFoundException;
use Dvsa\Olcs\Email\Domain\Command\UpdateInspectionRequest;
use Dvsa\Olcs\Email\Service\Imap;
use Mockery as m;
use Dvsa\Olcs\Email\Domain\CommandHandler\ProcessInspectionRequestEmail;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Dvsa\Olcs\Email\Domain\Command\ProcessInspectionRequestEmail as Cmd;
use Olcs\Logging\Log\Logger;
use Olcs\Logging\Test\RecordingLogger;
use Psr\Log\NullLogger;

/**
 * Process Inspection Request Email Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
final class ProcessInspectionRequestEmailTest extends AbstractCommandHandlerTestCase
{
    /**
     * @var ProcessInspectionRequestEmail
     */
    protected $sut;

    protected RecordingLogger $logRecorder;

    public function setUp(): void
    {
        $this->sut = new ProcessInspectionRequestEmail();

        $this->mockedSmServices['ImapService'] = m::mock(Imap::class);

        parent::setUp();

        $this->logRecorder = new RecordingLogger();
        Logger::setLogger($this->logRecorder);
    }

    /**
     * Restores the static Logger facade. Without this, the mock this test installs stays
     * installed for whatever test runs next, which then fails on log calls it never made.
     */
    protected function tearDown(): void
    {
        Logger::setLogger(new NullLogger());

        parent::tearDown();
    }

    public function testHandleCommand(): void
    {
        // stub data
        $emails = [
            1 => '4355',
            2 => '4356',
        ];
        $email1 = [
            'subject' => '[ Maintenance Inspection ] REQUEST=23456,STATUS=S',
        ];
        $email2 = [
            'subject' => '[ Maintenance Inspection ] REQUEST=23457,STATUS=U',
        ];

        $this->mockedSmServices['ImapService']->shouldReceive('connect')->once()->with('inspection_request')
            ->andReturnNull();

        $this->mockedSmServices['ImapService']->shouldReceive('getMessages')->withNoArgs()
            ->once()
            ->andReturn($emails);

        $this->mockedSmServices['ImapService']->shouldReceive('getMessage')
            ->once()
            ->with(4355)
            ->andReturn($email1);

        $this->mockedSmServices['ImapService']->shouldReceive('getMessage')
            ->once()
            ->with(4356)
            ->andReturn($email2);

        $result = new Result();
        $data = ['id' => '23456', 'status' => 'S'];
        $this->expectedSideEffect(UpdateInspectionRequest::class, $data, $result);

        $data = ['id' => '23457', 'status' => 'U'];
        $this->expectedSideEffectThrowsException(UpdateInspectionRequest::class, $data, new \RuntimeException());

        // should only delete on success
        $this->mockedSmServices['ImapService']->shouldReceive('removeMessage')->once()->with(4355)->andReturnNull();

        $this->sut->handleCommand(Cmd::create([]));
    }

    public function testHandleCommandEmailFail(): void
    {
        $emails = [1 => '4355'];
        $email1 = ['error'];

        $this->mockedSmServices['ImapService']->shouldReceive('connect')->once()->with('inspection_request')
            ->andReturnNull();

        $this->mockedSmServices['ImapService']->shouldReceive('getMessages')->withNoArgs()
            ->once()
            ->andReturn($emails);

        $this->mockedSmServices['ImapService']->shouldReceive('getMessage')
            ->once()
            ->with(4355)
            ->andReturn($email1);

        $this->sut->handleCommand(Cmd::create([]));

        $this->assertMatchesRegularExpression('/Could not retrieve email 4355/', $this->logRecorder->records[0]['message']);
    }

    public function testHandleCommandEmailInvalidSubject(): void
    {
        $emails = [1 => '4355'];
        $email1 = ['subject' => 'spam!'];

        $this->mockedSmServices['ImapService']->shouldReceive('connect')->once()->with('inspection_request')
            ->andReturnNull();

        $this->mockedSmServices['ImapService']->shouldReceive('getMessages')->withNoArgs()
            ->once()
            ->andReturn($emails);

        $this->mockedSmServices['ImapService']->shouldReceive('getMessage')
            ->once()
            ->with(4355)
            ->andReturn($email1);

        $this->sut->handleCommand(Cmd::create([]));

        $this->assertMatchesRegularExpression('/Unable to parse email subject line: spam!/', $this->logRecorder->records[0]['message']);
    }

    public function testHandleCommandNoEmails(): void
    {
        // stub data
        $emails = [];

        $this->mockedSmServices['ImapService']->shouldReceive('connect')->once()->with('inspection_request')
            ->andReturnNull();

        $this->mockedSmServices['ImapService']->shouldReceive('getMessages')->withNoArgs()
            ->once()
            ->andReturn($emails);

        $this->sut->handleCommand(Cmd::create([]));
    }

    public function testHandleCommandNotFound(): void
    {
        $emails = [1 => '4355'];
        $email1 = ['subject' => '[ Maintenance Inspection ] REQUEST=23456,STATUS=S',];

        $this->mockedSmServices['ImapService']->shouldReceive('connect')->once()->with('inspection_request')
            ->andReturnNull();

        $this->mockedSmServices['ImapService']->shouldReceive('getMessages')->withNoArgs()
            ->once()
            ->andReturn($emails);

        $this->mockedSmServices['ImapService']->shouldReceive('getMessage')
            ->once()
            ->with(4355)
            ->andReturn($email1);

        $data = ['id' => '23456', 'status' => 'S'];
        $this->expectedSideEffectThrowsException(UpdateInspectionRequest::class, $data, new NotFoundException());

        $this->sut->handleCommand(Cmd::create([]));

        // assertions
        $expectedLogMessage = '==Unable to find the inspection request from the email subject line: '
            . '[ Maintenance Inspection ] REQUEST=23456,STATUS=S';

        $this->assertEquals($expectedLogMessage, $this->logRecorder->records[0]['message']);
    }
}
