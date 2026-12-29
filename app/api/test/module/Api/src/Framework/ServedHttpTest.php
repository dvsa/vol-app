<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Framework;

use Dvsa\Contracts\Auth\Exceptions\InvalidTokenException;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\Exception\ValidationException;
use Dvsa\Olcs\Transfer\Command\Cases\PresidingTc\Update as UpdatePresidingTc;
use Dvsa\Olcs\Transfer\Command\Scan\CreateDocument;
use Dvsa\Olcs\Transfer\Query\Licence\Licence;
use Dvsa\OlcsTest\Api\Framework\Support\JsonSnapshot;
use Dvsa\OlcsTest\Api\Framework\Support\ServedApi;
use Dvsa\OlcsTest\Api\Framework\Support\StandIns;
use GuzzleHttp\Psr7\MultipartStream;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Utils;
use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * What a client receives from the api over real HTTP, through public/index.php under PHP's built-in web
 * server (see ServedApi). Committed as JSON under snapshots/served/.
 *
 * HttpContractTest covers far more cases, in-process. These are the ones it cannot settle: headers that
 * PHP sends itself (stream downloads, the default Content-Type), bodies PHP parses (php://input, uploads
 * that is_uploaded_file() accepts), and what the client gets when an exception escapes the application.
 * Date, Connection and Host come from the built-in server, not the api, so they are left out.
 */
final class ServedHttpTest extends TestCase
{
    private const string SNAPSHOT_DIR = __DIR__ . '/snapshots/served';
    private const string UPDATE_COMMAND = 'UPDATE_SNAPSHOTS=1 vendor/bin/phpunit --filter ServedHttpTest';
    private const string SCAN_FIXTURE = __DIR__ . '/fixtures/scan.pdf';
    private const string BOUNDARY = 'framework-test-boundary';
    private const array SERVER_HEADERS = ['date', 'connection', 'host'];

    private const array FRONTEND_HEADERS = [
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
        'X-Correlation-Id' => 'framework-test-correlation-id',
    ];

    private static ?ServedApi $api = null;

    #[\Override]
    public static function setUpBeforeClass(): void
    {
        self::$api = ServedApi::start(self::class . '::standIns');
    }

    #[\Override]
    public static function tearDownAfterClass(): void
    {
        self::$api?->stop();
        self::$api = null;
    }

    #[DataProvider('cases')]
    public function testResponseMatchesSnapshot(string $case): void
    {
        $api = self::$api;
        assert($api !== null);

        $response = $api->send($case, self::scenarios()[$case][0]);

        self::assertSame(
            '',
            $api->unmetExpectations(),
            'The stand-ins for ' . $case . " were not used as expected\nServer log:\n" . $api->log()
        );
        JsonSnapshot::assertMatches(
            self::snapshotFile($case),
            // A fresh request: sending read the body
            self::describe(self::scenarios()[$case][0], $response),
            'The served response to ' . $case . "\nServer log:\n" . $api->log(),
            self::UPDATE_COMMAND
        );
    }

    public function testEverySnapshotHasACase(): void
    {
        JsonSnapshot::assertNoOrphans(
            self::SNAPSHOT_DIR,
            array_map(self::snapshotFile(...), array_keys(self::scenarios())),
            self::UPDATE_COMMAND
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function cases(): iterable
    {
        foreach (array_keys(self::scenarios()) as $case) {
            yield $case => [$case];
        }
    }

    /**
     * Called in the served process, for the case named in the request
     *
     * @return (\Closure(ServiceManager): void)|null
     */
    public static function standIns(string $case): ?\Closure
    {
        if (!array_key_exists($case, self::scenarios())) {
            throw new \LogicException('No served case named "' . $case . '"');
        }

        return self::scenarios()[$case][1];
    }

    /**
     * @return array<string, array{RequestInterface, (\Closure(ServiceManager): void)|null}>
     */
    private static function scenarios(): array
    {
        $licence = '/api/licence/101/?dto=' . urlencode(Licence::class);
        $update = new Request('PUT', '/api/presiding-tc/7/', self::FRONTEND_HEADERS, json_encode(
            ['id' => 7, 'version' => 2, 'name' => 'Framework Test', 'user' => 3],
            JSON_THROW_ON_ERROR
        ));
        $scanned = (new Result())->addMessage('Scan document created');

        return [
            'query single result' => [self::get($licence), StandIns::query(Licence::class, ['id' => 101, 'licNo' => 'OB1234567'])],
            // GenericController sends a download's headers with header(), which only a real server shows
            'query stream' => [self::get($licence), StandIns::query(Licence::class, StandIns::stream())],
            'query unexpected error' => [self::get($licence), StandIns::query(Licence::class, new \TypeError('Something broke harder'))],
            'no such route' => [self::get('/api/no-such-thing/'), null],

            // The body is read from php://input
            'command update' => [$update, StandIns::command(UpdatePresidingTc::class, (new Result())->addId('presidingTc', 7))],
            'form-encoded update' => [
                new Request('PUT', '/api/presiding-tc/7/', [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/x-www-form-urlencoded',
                ], 'id=7&version=2&name=Framework+Test&user=3'),
                null,
            ],

            // Exceptions that escape the application reach Monolog's ErrorHandler (registered by olcs-logging
            // at bootstrap), which logs them and ends the request: public/index.php's handler sees only fatals
            'command without a content type' => [$update->withoutHeader('Content-Type'), null],
            'invalid bearer token' => [
                self::get($licence, ['Authorization' => 'Bearer ' . StandIns::TOKEN]),
                StandIns::identity(new InvalidTokenException('Bad signature'), null, false),
            ],

            // The scanners' uploads: only a real upload gets past is_uploaded_file()
            'scanning document accepted' => [self::scan(), self::scanCommand($scanned)],
            'scanning document of an unsupported type' => [
                self::scan(),
                self::scanCommand(new ValidationException(['SCAN_INVALID_MIME' => 'text/plain'])),
            ],
            'scanning document for a scan that does not exist' => [
                self::scan(),
                self::scanCommand(new ValidationException(['SCAN_NOT_FOUND' => 'SCAN_NOT_FOUND'])),
            ],
            'scanning document command failed' => [self::scan(), self::scanCommand(new \RuntimeException('Store broke'))],
        ];
    }

    /**
     * @param array<string, string> $headers
     */
    private static function get(string $path, array $headers = []): RequestInterface
    {
        return new Request('GET', $path, array_merge(self::FRONTEND_HEADERS, $headers));
    }

    /**
     * As the scanning software posts a document: the scan's id as "description", the file as "image"
     */
    private static function scan(): RequestInterface
    {
        $body = new MultipartStream([
            ['name' => 'description', 'contents' => '5'],
            [
                'name' => 'image',
                'contents' => Utils::tryFopen(self::SCAN_FIXTURE, 'rb'),
                'filename' => 'scan.pdf',
                'headers' => ['Content-Type' => 'application/pdf'],
            ],
        ], self::BOUNDARY);

        return new Request('POST', '/scanning/document', ['Content-Type' => 'multipart/form-data; boundary=' . self::BOUNDARY], $body);
    }

    /**
     * The scan command, which must carry the uploaded file, answers with $outcome or throws it
     *
     * @return \Closure(ServiceManager): void
     */
    private static function scanCommand(Result|\Throwable $outcome): \Closure
    {
        $content = base64_encode((string) file_get_contents(self::SCAN_FIXTURE));

        return StandIns::command(
            CreateDocument::class,
            $outcome,
            static fn(mixed $command): bool => $command instanceof CreateDocument
                && $command->getContent() === $content
                && $command->getFilename() === 'scan.pdf'
                && (int) $command->getScanId() === 5
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function describe(RequestInterface $request, ResponseInterface $response): array
    {
        $body = (string) $response->getBody();
        $headers = array_filter(
            $response->getHeaders(),
            static fn(string $name): bool => !in_array(strtolower($name), self::SERVER_HEADERS, true),
            ARRAY_FILTER_USE_KEY
        );
        ksort($headers);

        $description = [
            'request' => [
                'method' => $request->getMethod(),
                'uri' => (string) $request->getUri(),
                'headers' => array_map(static fn(array $values): string => implode(', ', $values), $request->getHeaders()),
                'body' => (string) $request->getBody(),
            ],
            'response' => [
                'status' => $response->getStatusCode(),
                'reason' => $response->getReasonPhrase(),
                'headers' => $headers,
                'body' => $body,
            ],
        ];

        if (json_validate($body)) {
            $description['response']['json'] = json_decode($body, true);
        }

        return $description;
    }

    private static function snapshotFile(string $case): string
    {
        return self::SNAPSHOT_DIR . '/' . str_replace(' ', '-', $case) . '.json';
    }
}
