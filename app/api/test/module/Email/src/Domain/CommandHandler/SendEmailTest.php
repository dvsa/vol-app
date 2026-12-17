<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Email\Domain\CommandHandler;

use Dvsa\Olcs\Email\Service\Email;
use Mockery as m;
use Dvsa\Olcs\Email\Domain\CommandHandler\SendEmail;
use Dvsa\OlcsTest\Api\Domain\CommandHandler\AbstractCommandHandlerTestCase;
use Laminas\I18n\Translator\Translator;
use Dvsa\Olcs\Email\Domain\Command\SendEmail as Cmd;
use Dvsa\Olcs\Api\Service\File\ContentStoreFileUploader;
use Dvsa\Olcs\DocumentShare\Data\Object\File;
use Dvsa\Olcs\Api\Entity\Doc\Document as DocumentEntity;
use Dvsa\Olcs\Api\Domain\Repository\Document as DocumentRepo;

/**
 * Send Email Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
final class SendEmailTest extends AbstractCommandHandlerTestCase
{
    /**
     * @var SendEmail
     */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = new SendEmail();
        $this->mockRepo('Document', DocumentRepo::class);

        $this->mockedSmServices['config'] = [
            'email' => [
                'from_name' => 'Terry',
                'from_email' => 'terry.valtech@gmail.com',
                'send_all_mail_to' => 'terry.valtech@gmail.com',
                'selfserve_uri' => 'http://olcs-selfserve/',
                'internal_uri' => 'http://olcs-internal/'
            ]
        ];

        $this->mockedSmServices['FileUploader'] = m::mock(ContentStoreFileUploader::class);

        $this->mockedSmServices['translator'] = m::mock(Translator::class);
        $this->mockedSmServices['translator']->shouldReceive('translate')
            ->with('Some subject', 'default', 'en_GB')->andReturnUsing(
                fn(string $message) => 'translated-' . $message
            );

        $this->mockedSmServices['EmailService'] = m::mock(Email::class);

        parent::setUp();
    }

    public function testHandleCommandEmptyBody(): void
    {
        $this->expectException(\RuntimeException::class);

        $data = [
            'plainBody' => ''
        ];

        $command = Cmd::create($data);

        $this->sut->handleCommand($command);
    }

    public function testHandleCommand(): void
    {
        $data = [
            'to' => 'foo@bar.com',
            'cc' => ['bar@foo.com'],
            'bcc' => ['bcc@foobar.com'],
            'docs' => [],
            'subject' => 'Some subject',
            'plainBody' => 'This is the email',
            'htmlBody' => null,
            'highPriority' => false,
            'subjectVariables' => []
        ];

        $command = Cmd::create($data);

        $this->repoMap['Document']
            ->shouldReceive('fetchByIds')
            ->once()
            ->with([])
            ->andReturn([]);

        $this->mockedSmServices['EmailService']->shouldReceive('send')
            ->once()
            ->with(
                'terry.valtech@gmail.com',
                'Terry',
                'terry.valtech@gmail.com',
                'foo@bar.com : translated-Some subject',
                'This is the email',
                null,
                [],
                [],
                [],
                false,
                null
            )
            ->andReturnNull();

        $this->sut->handleCommand($command);
    }

    public function testHandleCommandAlt(): void
    {
        $docId1 = 33;
        $docIdentifier1 = 'abcde123';
        $docFileName1 = 'filename1';
        $docPath1 = '/path/to/' . $docFileName1;
        $docContent1 = 'content1';

        $docId2 = 66;
        $docIdentifier2 = 'fghij456';
        $docFileName2 = 'filename2';
        $docPath2 = '/path/to/' . $docFileName2;
        $docContent2 = 'content2';

        $docIds = [$docId1, $docId2];

        $data = [
            'fromName' => 'Foo',
            'fromEmail' => 'foobar@cake.com',
            'to' => 'foo@bar.com',
            'cc' => ['bar@foo.com'],
            'bcc' => ['bcc@foobar.com'],
            'docs' => $docIds,
            'subject' => 'Some subject',
            'plainBody' => 'This is the email http://selfserve/ http://internal/',
            'htmlBody' => 'This is the html email http://selfserve/ http://internal/',
            'highPriority' => true,
            'subjectVariables' => []
        ];

        $command = Cmd::create($data);

        $this->sut->setSendAllMailTo(null);

        $document1 = m::mock(DocumentEntity::class);
        $document1->shouldReceive('getIdentifier')->withNoArgs()->once()->andReturn($docIdentifier1);
        $document1->shouldReceive('getFilename')->withNoArgs()->once()->andReturn($docPath1);
        $document2 = m::mock(DocumentEntity::class);
        $document2->shouldReceive('getIdentifier')->withNoArgs()->once()->andReturn($docIdentifier2);
        $document2->shouldReceive('getFilename')->withNoArgs()->once()->andReturn($docPath2);

        $docFile1 = m::mock(File::class);
        $docFile1->shouldReceive('getContent')->withNoArgs()->once()->andReturn($docContent1);

        $docFile2 = m::mock(File::class);
        $docFile2->shouldReceive('getContent')->withNoArgs()->once()->andReturn($docContent2);

        $this->repoMap['Document']
            ->shouldReceive('fetchByIds')
            ->once()
            ->with($docIds)
            ->andReturn([$document1, $document2]);

        $this->mockedSmServices['FileUploader']
            ->shouldReceive('download')
            ->once()
            ->with($docIdentifier1)
            ->andReturn($docFile1);

        $this->mockedSmServices['FileUploader']
            ->shouldReceive('download')
            ->once()
            ->with($docIdentifier2)
            ->andReturn($docFile2);

        $expectedDocs = [
            0 => [
                'fileName' => $docFileName1,
                'content' => $docContent1
            ],
            1 => [
                'fileName' => $docFileName2,
                'content' => $docContent2
            ]
        ];

        $this->mockedSmServices['EmailService']->shouldReceive('send')
            ->once()
            ->with(
                'foobar@cake.com',
                'Foo',
                'foo@bar.com',
                'translated-Some subject',
                'This is the email http://olcs-selfserve/ http://olcs-internal/',
                'This is the html email http://olcs-selfserve/ http://olcs-internal/',
                ['bar@foo.com'],
                ['bcc@foobar.com'],
                $expectedDocs,
                true,
                null
            )
            ->andReturnNull();

        $this->sut->handleCommand($command);
    }

    public function testHandleCommandNoAttachment(): void
    {
        $this->expectException(\RuntimeException::class);

        $docId1 = 33;
        $docIdentifier1 = 'abcde123';

        $docIds = [$docId1];

        $data = [
            'fromName' => 'Foo',
            'fromEmail' => 'foobar@cake.com',
            'to' => 'foo@bar.com',
            'cc' => ['bar@foo.com'],
            'bcc' => ['bcc@foobar.com'],
            'docs' => $docIds,
            'subject' => 'Some subject',
            'plainBody' => 'This is the email http://selfserve/ http://internal/',
            'htmlBody' => 'This is the html email http://selfserve/ http://internal/',
            'highPriority' => false,
            'subjectVariables' => []
        ];

        $command = Cmd::create($data);

        $this->sut->setSendAllMailTo(null);

        $document1 = m::mock(DocumentEntity::class);
        $document1->shouldReceive('getIdentifier')->withNoArgs()->once()->andReturn($docIdentifier1);

        $this->repoMap['Document']
            ->shouldReceive('fetchByIds')
            ->once()
            ->with($docIds)
            ->andReturn([$document1]);

        $this->mockedSmServices['FileUploader']
            ->shouldReceive('download')
            ->once()
            ->with($docIdentifier1)
            ->andReturn(null);

        $this->sut->handleCommand($command);
    }

    public static function sendAllMailToSentinelProvider(): \Iterator
    {
        yield 'single space' => [' '];
        yield 'multiple spaces' => ['   '];
        yield 'literal null' => ['null'];
        yield 'literal NULL' => ['NULL'];
        yield 'empty string' => [''];
    }

    /**
     * A blank/whitespace-only value or the literal "null" sentinel must NOT redirect: SSM String
     * params cannot be empty, so non-prod envs disable the catch-all with " " or "null" (VOL-7240).
     * The real recipient, cc and bcc are preserved and the subject is not prefixed.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('sendAllMailToSentinelProvider')]
    public function testHandleCommandSendAllMailToSentinelDoesNotRedirect(string $sentinel): void
    {
        $data = [
            'to' => 'foo@bar.com',
            'cc' => ['bar@foo.com'],
            'bcc' => ['bcc@foobar.com'],
            'docs' => [],
            'subject' => 'Some subject',
            'plainBody' => 'This is the email',
            'htmlBody' => null,
            'highPriority' => false,
            'subjectVariables' => []
        ];

        $command = Cmd::create($data);

        $this->sut->setSendAllMailTo($sentinel);

        $this->repoMap['Document']
            ->shouldReceive('fetchByIds')
            ->once()
            ->with([])
            ->andReturn([]);

        $this->mockedSmServices['EmailService']->shouldReceive('send')
            ->once()
            ->with(
                'terry.valtech@gmail.com',
                'Terry',
                'foo@bar.com',
                'translated-Some subject',
                'This is the email',
                null,
                ['bar@foo.com'],
                ['bcc@foobar.com'],
                [],
                false,
                null
            )
            ->andReturnNull();

        $this->sut->handleCommand($command);
    }

    /**
     * A real address in send_all_mail_to redirects every recipient to it (emptying cc/bcc) and
     * prefixes the original recipient onto the subject. Surrounding whitespace is trimmed off the
     * address so an accidentally-padded SSM value still resolves to a clean recipient.
     */
    public function testHandleCommandSendAllMailToRedirectsAndTrims(): void
    {
        $data = [
            'to' => 'foo@bar.com',
            'cc' => ['bar@foo.com'],
            'bcc' => ['bcc@foobar.com'],
            'docs' => [],
            'subject' => 'Some subject',
            'plainBody' => 'This is the email',
            'htmlBody' => null,
            'highPriority' => false,
            'subjectVariables' => []
        ];

        $command = Cmd::create($data);

        $this->sut->setSendAllMailTo('  catch-all@dvsa.gov.uk  ');

        $this->repoMap['Document']
            ->shouldReceive('fetchByIds')
            ->once()
            ->with([])
            ->andReturn([]);

        $this->mockedSmServices['EmailService']->shouldReceive('send')
            ->once()
            ->with(
                'terry.valtech@gmail.com',
                'Terry',
                'catch-all@dvsa.gov.uk',
                'foo@bar.com : translated-Some subject',
                'This is the email',
                null,
                [],
                [],
                [],
                false,
                null
            )
            ->andReturnNull();

        $this->sut->handleCommand($command);
    }

    /**
     * The Notify markdown path must rewrite the `http://selfserve/` and `http://internal/` placeholder
     * hosts to the environment's real FQDNs, exactly as the legacy SMTP plain/html path does — both in
     * the Notify payload body and in the plain fallback derived from the markdown (VOL-7240).
     */
    public function testHandleCommandRewritesUrisInNotifyMarkdownBody(): void
    {
        $markdown = "It is an offence to operate without a licence.\n\n"
            . "http://selfserve/continuation/358801 and http://internal/admin";
        $expected = "It is an offence to operate without a licence.\n\n"
            . "http://olcs-selfserve/continuation/358801 and http://olcs-internal/admin";

        $data = [
            'to' => 'foo@bar.com',
            'cc' => [],
            'bcc' => [],
            'docs' => [],
            'subject' => 'Some subject',
            'plainBody' => null,
            'htmlBody' => null,
            'markdownBody' => $markdown,
            'templateKey' => 'notify-template-uuid',
            'locale' => 'en_GB',
            'personalisation' => [],
            'highPriority' => false,
            'subjectVariables' => []
        ];

        $command = Cmd::create($data);

        $this->sut->setSendAllMailTo(null);

        $this->repoMap['Document']
            ->shouldReceive('fetchByIds')
            ->once()
            ->with([])
            ->andReturn([]);

        $this->mockedSmServices['EmailService']->shouldReceive('send')
            ->once()
            ->with(
                'terry.valtech@gmail.com',
                'Terry',
                'foo@bar.com',
                'translated-Some subject',
                $expected,
                null,
                [],
                [],
                [],
                false,
                m::on(fn(array $payload): bool => is_array($payload) && $payload['markdownBody'] === $expected)
            )
            ->andReturnNull();

        $this->sut->handleCommand($command);
    }

    public function testContextFlowsIntoPayload(): void
    {
        $command = Cmd::create([
            'to' => ['foo@bar.com'],
            'cc' => [],
            'bcc' => [],
            'docs' => [],
            'subject' => 'Some subject',
            'plainBody' => null,
            'htmlBody' => null,
            'markdownBody' => 'Body',
            'templateKey' => 'notify-template-uuid',
            'locale' => 'en_GB',
            'personalisation' => [],
            'highPriority' => false,
            'subjectVariables' => [],
            'notifyContext' => ['licence' => 9, 'templateName' => 'my-template'],
        ]);

        $this->sut->setSendAllMailTo(null);
        $this->repoMap['Document']->expects('fetchByIds')->with([])->andReturn([]);

        $this->mockedSmServices['EmailService']->shouldReceive('send')
            ->once()
            ->with(
                'terry.valtech@gmail.com',
                'Terry',
                ['foo@bar.com'],
                'translated-Some subject',
                'Body',
                null,
                [],
                [],
                [],
                false,
                m::on(fn(array $payload): bool => $payload['context'] === [
                    'licence' => 9,
                    'templateName' => 'my-template',
                    'description' => 'translated-Some subject',
                ])
            )
            ->andReturnNull();

        $this->sut->handleCommand($command);
    }

    public function testContextHasNullTemplateNameWhenUnknown(): void
    {
        $command = Cmd::create([
            'to' => 'foo@bar.com',
            'cc' => [],
            'bcc' => [],
            'docs' => [],
            'subject' => 'Some subject',
            'plainBody' => null,
            'htmlBody' => null,
            'markdownBody' => 'Body',
            'templateKey' => 'notify-template-uuid',
            'locale' => 'en_GB',
            'personalisation' => [],
            'highPriority' => false,
            'subjectVariables' => [],
        ]);

        $this->sut->setSendAllMailTo(null);
        $this->repoMap['Document']->expects('fetchByIds')->with([])->andReturn([]);

        $this->mockedSmServices['EmailService']->shouldReceive('send')
            ->once()
            ->with(
                'terry.valtech@gmail.com',
                'Terry',
                'foo@bar.com',
                'translated-Some subject',
                'Body',
                null,
                [],
                [],
                [],
                false,
                m::on(fn(array $payload): bool => $payload['context']['templateName'] === null
                    && !isset($payload['context']['redirectTo']))
            )
            ->andReturnNull();

        $this->sut->handleCommand($command);
    }

    public function testRedirectIsStatedInContext(): void
    {
        $command = Cmd::create([
            'to' => ['foo@bar.com'],
            'cc' => ['cc@bar.com'],
            'bcc' => [],
            'docs' => [],
            'subject' => 'Some subject',
            'plainBody' => null,
            'htmlBody' => null,
            'markdownBody' => 'Body',
            'templateKey' => 'notify-template-uuid',
            'locale' => 'en_GB',
            'personalisation' => [],
            'highPriority' => false,
            'subjectVariables' => [],
        ]);

        $this->repoMap['Document']->expects('fetchByIds')->with([])->andReturn([]);

        $this->mockedSmServices['EmailService']->shouldReceive('send')
            ->once()
            ->with(
                'terry.valtech@gmail.com',
                'Terry',
                'terry.valtech@gmail.com',
                'foo@bar.com : translated-Some subject',
                'Body',
                null,
                [],
                [],
                [],
                false,
                m::on(fn(array $payload): bool => $payload['context']['redirectTo'] === 'terry.valtech@gmail.com'
                    && $payload['context']['originalTo'] === ['foo@bar.com', 'cc@bar.com'])
            )
            ->andReturnNull();

        $this->sut->handleCommand($command);
    }
}
