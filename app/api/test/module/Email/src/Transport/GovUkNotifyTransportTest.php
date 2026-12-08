<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Email\Transport;

use Alphagov\Notifications\Client as NotifyClient;
use Alphagov\Notifications\Exception\NotifyException;
use Dvsa\Olcs\Email\Exception\EmailNotSentException;
use Dvsa\Olcs\Email\Transport\GovUkNotifyTransport;
use Dvsa\Olcs\Email\Transport\NotifyMessageRecorderInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Logging\Log\Logger;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email as SymfonyEmail;

final class GovUkNotifyTransportTest extends MockeryTestCase
{
    private const string EN_TEMPLATE_ID = '11111111-2222-3333-4444-555555555555';
    private const string CY_TEMPLATE_ID = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';

    /** @var NotifyClient&\Mockery\MockInterface */
    private $notifyClient;

    private GovUkNotifyTransport $sut;

    /** @var NotifyMessageRecorderInterface&\Mockery\MockInterface */
    private $recorder;

    #[\Override]
    public function setUp(): void
    {
        Logger::setLogger(new \Psr\Log\NullLogger());

        $this->notifyClient = m::mock(NotifyClient::class);
        $this->sut = new GovUkNotifyTransport(
            $this->notifyClient,
            [
                GovUkNotifyTransport::LOCALE_EN_GB => self::EN_TEMPLATE_ID,
                'cy_GB' => self::CY_TEMPLATE_ID,
            ],
            null,
            null,
            $this->recorder = m::mock(NotifyMessageRecorderInterface::class),
        );
        $this->recorder->shouldReceive('recordEmail')->zeroOrMoreTimes()->andReturnNull()->byDefault();
    }

    public function testRecordsAcceptedRecipient(): void
    {
        $email = $this->buildEmail(['markdownBody' => 'Hi', 'context' => ['licence' => 7, 'templateName' => 'tpl']]);
        $email->addTo('second@example.com');

        $this->notifyClient->shouldReceive('sendEmail')->twice()
            ->andReturn(['id' => 'id-1'], ['id' => 'id-2']);

        $this->recorder->shouldReceive('recordEmail')->once()->with(
            'user@example.com',
            m::on(fn($c) => $c['licence'] === 7 && $c['templateName'] === 'tpl' && $c['notifyTemplateId'] === self::EN_TEMPLATE_ID),
            'id-1',
            null,
            null
        )->andReturnNull();
        $this->recorder->shouldReceive('recordEmail')->once()->with('second@example.com', ['licence' => 7, 'templateName' => 'tpl', 'notifyTemplateId' => '11111111-2222-3333-4444-555555555555'], 'id-2', null, null)
            ->andReturnNull();

        $this->sut->send($email);
    }

    public function testRecordsRedirectedRecipient(): void
    {
        $email = $this->buildEmail(['markdownBody' => 'Hi', 'context' => ['originalTo' => ['real@example.com'], 'redirectTo' => 'user@example.com']]);
        $this->notifyClient->expects('sendEmail')->andReturn(['id' => 'id-1']);

        $this->recorder->shouldReceive('recordEmail')->once()->with(
            'real@example.com',
            m::on(fn($c) => $c['redirectedTo'] === 'user@example.com'),
            'id-1',
            null,
            null
        )->andReturnNull();

        $this->sut->send($email);
    }

    public function testCcRecipientIsNotMarkedRedirected(): void
    {
        $email = $this->buildEmail(['markdownBody' => 'Hi', 'context' => []]);
        $email->addCc('cc@example.com');
        $this->notifyClient->shouldReceive('sendEmail')->twice()->andReturn(['id' => 'id-1'], ['id' => 'id-2']);

        $this->recorder->shouldReceive('recordEmail')->once()->with('user@example.com', ['notifyTemplateId' => '11111111-2222-3333-4444-555555555555'], 'id-1', null, null)
            ->andReturnNull();
        $this->recorder->shouldReceive('recordEmail')->once()->with(
            'cc@example.com',
            m::on(fn($c) => !isset($c['redirectedTo'])),
            'id-2',
            null,
            null
        )->andReturnNull();

        $this->sut->send($email);
    }

    public function testRecordsPermanentFailure(): void
    {
        $email = $this->buildEmail(['markdownBody' => 'Hi']);
        $email->addTo('second@example.com');

        $this->notifyClient->shouldReceive('sendEmail')->twice()->andReturnUsing(
            function ($to) {
                if ($to === 'user@example.com') {
                    throw new NotifyException('bad address', 400);
                }
                return ['id' => 'id-2'];
            }
        );

        $this->recorder->shouldReceive('recordEmail')->once()->with('user@example.com', ['notifyTemplateId' => '11111111-2222-3333-4444-555555555555'], null, '400', 'bad address')
            ->andReturnNull();
        $this->recorder->shouldReceive('recordEmail')->once()->with('second@example.com', ['notifyTemplateId' => '11111111-2222-3333-4444-555555555555'], 'id-2', null, null)
            ->andReturnNull();

        $this->sut->send($email);
    }

    public function testTransientRecordsNothing(): void
    {
        $email = $this->buildEmail(['markdownBody' => 'Hi']);
        $this->notifyClient->expects('sendEmail')->andThrow(new NotifyException('rate limited', 429));
        $this->recorder->shouldReceive('recordEmail')->never();

        $this->expectException(EmailNotSentException::class);
        $this->sut->send($email);
    }

    public function testRecorderFailureDoesNotBreakSend(): void
    {
        $email = $this->buildEmail(['markdownBody' => 'Hi']);
        $this->notifyClient->shouldReceive('sendEmail')->once()->andReturn(['id' => 'id-1']);
        $this->recorder->shouldReceive('recordEmail')->once()->andThrow(new \RuntimeException('db down'));

        $this->sut->send($email);
        $this->addToAssertionCount(1);
    }

    public function testSendsEmailViaNotify(): void
    {
        $email = $this->buildEmail([
            'locale' => 'en_GB',
            'personalisation' => ['foo' => 'bar'],
            'markdownBody' => 'Hello **world**',
        ]);

        $this->notifyClient->shouldReceive('sendEmail')
            ->once()
            ->withArgs(function ($to, $templateId, $personalisation, $ref, $replyToId) {
                $this->assertSame('user@example.com', $to);
                $this->assertSame(self::EN_TEMPLATE_ID, $templateId);
                $this->assertSame('Subj', $personalisation['subject']);
                $this->assertSame('Hello **world**', $personalisation['body']);
                $this->assertSame('bar', $personalisation['foo']);
                return true;
            })
            ->andReturn(['id' => 'notify-msg-id-1']);

        $this->sut->send($email);

        // Symfony's AbstractTransport::send() clones the message before doSend(), so the
        // internal PAYLOAD_HEADER is consumed on the clone and the caller's original $email is
        // left untouched. The Notify API call (asserted via withArgs above) is the behaviour of
        // record; header stripping on the sent message is covered by DevNotifyTransportTest.
        $this->assertTrue($email->getHeaders()->has(GovUkNotifyTransport::PAYLOAD_HEADER));
    }

    public function testUsesWelshTemplateForCyLocale(): void
    {
        $email = $this->buildEmail(['locale' => 'cy_GB', 'markdownBody' => 'Helo']);

        $this->notifyClient->shouldReceive('sendEmail')
            ->once()
            ->withArgs(function ($to, $templateId) {
                $this->assertSame(self::CY_TEMPLATE_ID, $templateId);
                return true;
            })
            ->andReturn(['id' => 'notify-cy']);

        $this->sut->send($email);
    }

    public function testRetryableOn429(): void
    {
        $email = $this->buildEmail(['markdownBody' => 'x']);
        $this->notifyClient->expects('sendEmail')->andThrow(new NotifyException('rate limited', 429));

        $this->expectException(EmailNotSentException::class);
        try {
            $this->sut->send($email);
        } catch (EmailNotSentException $e) {
            $this->assertNotInstanceOf(\DomainException::class, $e->getPrevious());
            throw $e;
        }
    }

    public function testRetryableOnConnectionError(): void
    {
        // The Notify SDK surfaces connection/DNS/timeout/proxy failures (no HTTP response) as a
        // NotifyException with getCode() === 0. These are transient and must be retried, not read as
        // a permanent drop — so the thrown exception must NOT carry the \DomainException (DLQ) marker.
        $email = $this->buildEmail(['markdownBody' => 'x']);
        $this->notifyClient->expects('sendEmail')->andThrow(new NotifyException('cURL error 28: timeout', 0));

        $this->expectException(EmailNotSentException::class);
        try {
            $this->sut->send($email);
        } catch (EmailNotSentException $e) {
            $this->assertNotInstanceOf(\DomainException::class, $e->getPrevious());
            throw $e;
        }
    }

    public function testPermanentOn4xx(): void
    {
        $email = $this->buildEmail(['markdownBody' => 'x']);
        $this->notifyClient->expects('sendEmail')->andThrow(new NotifyException('bad request', 400));

        $this->expectException(EmailNotSentException::class);
        try {
            $this->sut->send($email);
        } catch (EmailNotSentException $e) {
            $this->assertInstanceOf(\DomainException::class, $e->getPrevious());
            throw $e;
        }
    }

    public function testMissingPayloadHeaderFails(): void
    {
        $email = new SymfonyEmail()
            ->from('from@example.com')
            ->to('user@example.com')
            ->subject('Subj')
            ->text('plain');

        $this->expectException(EmailNotSentException::class);
        $this->expectExceptionMessage('expected header');
        $this->sut->send($email);
    }

    public function testUnknownLocaleFails(): void
    {
        $email = $this->buildEmail(['locale' => 'fr_FR', 'markdownBody' => 'x']);

        $this->expectException(EmailNotSentException::class);
        $this->expectExceptionMessage('No Notify passthrough template configured for locale "fr_FR"');
        $this->sut->send($email);
    }

    public function testFansOutOneSendPerRecipient(): void
    {
        // To + Cc + Bcc — SMTP delivered to all four; Notify has no cc/bcc, so it's one send each.
        $email = $this->buildMultiRecipientEmail(
            ['a@example.com', 'b@example.com'],
            ['c@example.com'],
            ['d@example.com'],
        );

        $recipients = [];
        $this->notifyClient->shouldReceive('sendEmail')
            ->times(4)
            ->andReturnUsing(function ($to) use (&$recipients) {
                $recipients[] = $to;
                return ['id' => 'x'];
            });

        $this->sut->send($email);

        sort($recipients);
        $this->assertSame(['a@example.com', 'b@example.com', 'c@example.com', 'd@example.com'], $recipients);
    }

    public function testDedupesRecipientsCaseInsensitively(): void
    {
        // Same mailbox in To and Bcc (different case) ⇒ a single Notify send, not two.
        $email = $this->buildMultiRecipientEmail(['user@example.com'], [], ['USER@example.com']);

        $this->notifyClient->shouldReceive('sendEmail')->once()->andReturn(['id' => 'x']);

        $this->sut->send($email);
    }

    public function testPermanentlyFailedRecipientIsSkippedNotFatal(): void
    {
        // One bad address (permanent 400) must not fail the batch; the good recipient still gets it.
        $email = $this->buildMultiRecipientEmail(['bad@example.com'], [], ['good@example.com']);

        $this->notifyClient->shouldReceive('sendEmail')
            ->with('bad@example.com', '11111111-2222-3333-4444-555555555555', ['subject' => 'Subj', 'body' => 'x'], '', null)
            ->once()->andThrow(new NotifyException('bad request', 400));
        $this->notifyClient->shouldReceive('sendEmail')
            ->with('good@example.com', '11111111-2222-3333-4444-555555555555', ['subject' => 'Subj', 'body' => 'x'], '', null)
            ->once()->andReturn(['id' => 'ok']);

        $this->sut->send($email);

        $this->addToAssertionCount(1); // reached here ⇒ no exception thrown
    }

    public function testTransientFailureRetriesWholeMessage(): void
    {
        $email = $this->buildMultiRecipientEmail(['a@example.com'], [], ['b@example.com']);

        $this->notifyClient->expects('sendEmail')
            ->with('a@example.com', '11111111-2222-3333-4444-555555555555', ['subject' => 'Subj', 'body' => 'x'], '', null)
            ->andThrow(new NotifyException('rate limited', 429));
        $this->notifyClient->expects('sendEmail')
            ->with('b@example.com', '11111111-2222-3333-4444-555555555555', ['subject' => 'Subj', 'body' => 'x'], '', null)
            ->andReturn(['id' => 'ok']);

        $this->expectException(EmailNotSentException::class);
        try {
            $this->sut->send($email);
        } catch (EmailNotSentException $e) {
            // Retryable — not a permanent DomainException.
            $this->assertNotInstanceOf(\DomainException::class, $e->getPrevious());
            throw $e;
        }
    }

    public function testAllRecipientsPermanentlyFailedIsFatal(): void
    {
        $email = $this->buildMultiRecipientEmail(['x@example.com', 'y@example.com']);

        $this->notifyClient->shouldReceive('sendEmail')->twice()->andThrow(new NotifyException('bad', 400));

        $this->expectException(EmailNotSentException::class);
        try {
            $this->sut->send($email);
        } catch (EmailNotSentException $e) {
            // Total non-delivery ⇒ permanent (DLQ) so ops sees it.
            $this->assertInstanceOf(\DomainException::class, $e->getPrevious());
            throw $e;
        }
    }

    /**
     * @param list<string> $to
     * @param list<string> $cc
     * @param list<string> $bcc
     */
    private function buildMultiRecipientEmail(array $to, array $cc = [], array $bcc = []): SymfonyEmail
    {
        $email = new SymfonyEmail()
            ->from(new Address('from@example.com'))
            ->subject('Subj')
            ->text('plain body');

        $toAddresses = array_map(static fn (string $a): Address => new Address($a), $to);
        $email->to(...$toAddresses);

        if ($cc !== []) {
            $email->cc(...array_map(static fn (string $a): Address => new Address($a), $cc));
        }
        if ($bcc !== []) {
            $email->bcc(...array_map(static fn (string $a): Address => new Address($a), $bcc));
        }

        $email->getHeaders()->addTextHeader(
            GovUkNotifyTransport::PAYLOAD_HEADER,
            json_encode(['markdownBody' => 'x'], JSON_THROW_ON_ERROR),
        );

        return $email;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function buildEmail(array $payload): SymfonyEmail
    {
        $email = new SymfonyEmail()
            ->from(new Address('from@example.com'))
            ->to(new Address('user@example.com'))
            ->subject('Subj')
            ->text('plain body');

        $email->getHeaders()->addTextHeader(
            GovUkNotifyTransport::PAYLOAD_HEADER,
            json_encode($payload, JSON_THROW_ON_ERROR),
        );

        return $email;
    }
}
