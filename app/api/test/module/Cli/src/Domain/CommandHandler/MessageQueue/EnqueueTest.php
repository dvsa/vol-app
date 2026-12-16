<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Cli\Domain\CommandHandler\MessageQueue;

use Aws\Command;
use Aws\Exception\AwsException;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Cli\Domain\Command\MessageQueue\Enqueue as EnqueueCmd;
use Dvsa\Olcs\Cli\Domain\CommandHandler\MessageQueue\Enqueue;
use Dvsa\Olcs\Queue\Service\Message\CompaniesHouse\CompanyProfile;
use Dvsa\Olcs\Queue\Service\Message\MessageBuilder;
use Dvsa\Olcs\Queue\Service\Queue;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Mockery as m;
use Olcs\Logging\Log\Logger;
use Psr\Log\NullLogger;
use Psr\Log\LoggerInterface;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
final class EnqueueTest extends AbstractCommandHandlerTestCase
{
    protected $sut;
    private LoggerInterface&m\MockInterface $logger;

    public function setUp(): void
    {
        $this->sut = new Enqueue();

        $queueService = m::mock(Queue::class);
        $messageBuilderService = m::mock(MessageBuilder::class);

        $this->mockedSmServices = [
            MessageBuilder::class => m::mock(MessageBuilder::class),
            Queue::class => m::mock(Queue::class),
            'config' => [
                'message_queue' => ['companies_house_initial_queue_url' => '_URL_']
            ]
        ];

        parent::setUp();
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
        $this->mockedSmServices[MessageBuilder::class]->expects('buildMessages')->andReturn([
            new CompanyProfile(['companyOrLlpNo' => 123], 'queue_url'),
            new CompanyProfile(['companyOrLlpNo' => 754], 'queue_url'),
            new CompanyProfile(['companyOrLlpNo' => 938], 'queue_url'),
            new CompanyProfile(['companyOrLlpNo' => 345], 'queue_url'),
            new CompanyProfile(['companyOrLlpNo' => 456], 'queue_url'),
        ]);
        $this->mockedSmServices[Queue::class]->shouldReceive('sendMessage')->times(3)->andReturnNull();

        $context = [
            'message' => 'message failed',
            'code' => 'contents error'
        ];
        $exceptionCommand = new Command('name', []);
        $this->mockedSmServices[Queue::class]->shouldReceive('sendMessage')->twice()->andThrow(
            new AwsException('invalid message format', $exceptionCommand, $context)
        );

        $command = EnqueueCmd::create([
            'messageData' => [
                [123],
                [754],
                [938],
                [345],
                [456]
            ],
            'messageType' => 'CompanyProfile',
            $this->mockedSmServices['config']
        ]);

        /**
         * @var $result Result
         */
        $result = $this->sut->handleCommand($command);

        $this->assertSame(
            [
                '3 messages of type CompanyProfile successfully added to the queue.',
                '2 messages of type CompanyProfile could not be added to the queue.'
            ],
            $result->getMessages()
        );
    }

    public function testExceptionHandling(): void
    {
        $this->mockedSmServices[MessageBuilder::class]->expects('buildMessages')->andReturn([
            new CompanyProfile(['companyOrLlpNo' => 123], 'queue_url'),
        ]);
        $this->mockedSmServices[Queue::class]->shouldReceive('sendMessage')
            ->with(['QueueUrl' => 'queue_url', 'MessageBody' => 123, 'DelaySeconds' => 1])->times(1)->andThrow(\Exception::class);

        $this->logger = m::mock(\Psr\Log\LoggerInterface::class);
        $this->logger->shouldReceive('notice')->once()->andReturnNull();

        Logger::setLogger($this->logger);

        $command = EnqueueCmd::create([
            'messageData' => [
                [123],
                [754],
                [938],
                [345],
                [456]
            ],
            'messageType' => 'CompanyProfile',
            $this->mockedSmServices['config']
        ]);

        $result = $this->sut->handleCommand($command);
    }
}
