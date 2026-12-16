<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Framework\Support;

use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;
use Laminas\ServiceManager\ServiceManager;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * The api behind PHP's built-in web server, for what a test cannot see in-process: the headers PHP itself
 * sends, request bodies PHP parses (uploads, php://input), and what reaches the client when the application
 * throws past public/index.php.
 *
 * The server runs an exact copy of public/index.php from a temporary directory, beside two stand-in files
 * for the paths it includes: vendor/autoload.php loads the real autoloader, and config/container.php
 * builds the api as ApiApplication does, so no AWS, database or Redis is needed. Each request names its
 * case in a header; the container file asks $standIns, a static method of the test, for that case's
 * stand-ins. Their Mockery expectations are checked in the server, as the request ends, and send() waits
 * for the outcome: a controller that catches Mockery's exception can otherwise answer just as the case
 * expects.
 */
final class ServedApi
{
    public const string CASE_HEADER = 'X-Served-Case';

    private const string REQUEST_HEADER = 'X-Served-Request';

    private const float START_TIMEOUT_SECONDS = 15.0;

    private const float VERIFY_TIMEOUT_SECONDS = 10.0;

    /**
     * As the api's image runs PHP (php.ini-production, infra/docker/api/php.ini). display_errors matters
     * beyond the body: Monolog's ErrorHandler sets a 500 for an uncaught exception only when it is off.
     */
    private const array INI = ['display_errors=0', 'log_errors=1', 'expose_php=0', 'memory_limit=2G'];

    private string $unmetExpectations = '';

    /**
     * @param resource $process
     */
    private function __construct(
        private readonly string $directory,
        private $process,
        private readonly int $port,
        private readonly Client $client,
    ) {
    }

    /**
     * @param callable-string $standIns e.g. 'Some\Test::standIns', taking a case name and returning the
     *                                  stand-ins for ApiApplication::bootstrap()
     */
    public static function start(string $standIns): self
    {
        $directory = sys_get_temp_dir() . '/vol-api-served-' . bin2hex(random_bytes(6));
        $root = ApiApplication::root();

        foreach (['public', 'vendor', 'config', 'verified'] as $folder) {
            mkdir($directory . '/' . $folder, 0700, true);
        }

        copy($root . '/public/index.php', $directory . '/public/index.php');
        file_put_contents(
            $directory . '/vendor/autoload.php',
            '<?php return require ' . var_export($root . '/vendor/autoload.php', true) . ";\n"
        );
        // index.php has just changed into the temporary directory; the api's relative paths need its own root
        file_put_contents(
            $directory . '/config/container.php',
            '<?php chdir(' . var_export($root, true) . '); return \\' . self::class . '::container('
            . var_export($standIns, true) . ', ' . var_export($directory . '/verified', true) . ");\n"
        );

        $port = self::freePort();
        $command = [PHP_BINARY];

        foreach (self::INI as $setting) {
            array_push($command, '-d', $setting);
        }

        array_push($command, '-S', '127.0.0.1:' . $port, '-t', $directory . '/public', $directory . '/public/index.php');

        $log = $directory . '/server.log';
        $process = proc_open($command, [0 => ['file', '/dev/null', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], $pipes, $directory);

        if (!is_resource($process)) {
            throw new \RuntimeException('Could not start the PHP built-in web server');
        }

        $api = new self($directory, $process, $port, new Client());
        $api->waitUntilListening();

        return $api;
    }

    /**
     * Runs in the served process, from the stand-in config/container.php
     *
     * @param callable-string $standIns
     * @param string $verified where the outcome of checking the stand-ins' expectations is written
     */
    public static function container(string $standIns, string $verified): ServiceManager
    {
        $case = self::header(self::CASE_HEADER);
        $request = self::header(self::REQUEST_HEADER);

        // Shutdown functions run however the request ends, including when an exception escapes the application
        register_shutdown_function(static function () use ($verified, $request): void {
            try {
                \Mockery::close();
                $outcome = '';
            } catch (\Throwable $e) {
                $outcome = $e::class . ': ' . $e->getMessage();
            }

            if (preg_match('/^[0-9a-f]+$/', $request) === 1) {
                file_put_contents($verified . '/' . $request . '.tmp', $outcome);
                rename($verified . '/' . $request . '.tmp', $verified . '/' . $request);
            }
        });

        return ApiApplication::bootstrap(Entrypoint::Web, $standIns($case))->serviceManager;
    }

    /**
     * The request is sent as given, to this server, with its case named; redirects are not followed. Returns
     * once the server has checked the case's stand-ins.
     */
    public function send(string $case, RequestInterface $request): ResponseInterface
    {
        $uri = $request->getUri()->withScheme('http')->withHost('127.0.0.1')->withPort($this->port);
        $id = bin2hex(random_bytes(6));

        $response = $this->client->send(
            $request->withUri($uri)->withHeader(self::CASE_HEADER, $case)->withHeader(self::REQUEST_HEADER, $id),
            [
                RequestOptions::HTTP_ERRORS => false,
                RequestOptions::ALLOW_REDIRECTS => false,
                RequestOptions::TIMEOUT => 60,
            ]
        );
        $this->unmetExpectations = $this->verification($id);

        return $response;
    }

    /**
     * What Mockery reported when the server checked the stand-ins of the last request sent: '' if their
     * expectations were all met
     */
    public function unmetExpectations(): string
    {
        return $this->unmetExpectations;
    }

    /**
     * The server's own output: its access log, and anything PHP logged while serving
     */
    public function log(): string
    {
        return (string) file_get_contents($this->directory . '/server.log');
    }

    public function stop(): void
    {
        proc_terminate($this->process);
        proc_close($this->process);

        foreach (['public/index.php', 'vendor/autoload.php', 'config/container.php', 'server.log'] as $file) {
            @unlink($this->directory . '/' . $file);
        }

        foreach (glob($this->directory . '/verified/*') ?: [] as $file) {
            @unlink($file);
        }

        foreach (['public', 'vendor', 'config', 'verified', ''] as $folder) {
            @rmdir($this->directory . '/' . $folder);
        }
    }

    private function waitUntilListening(): void
    {
        $deadline = microtime(true) + self::START_TIMEOUT_SECONDS;

        while (microtime(true) < $deadline) {
            $connection = @fsockopen('127.0.0.1', $this->port, $errorCode, $errorMessage, 0.1);

            if ($connection !== false) {
                fclose($connection);

                return;
            }

            if (!proc_get_status($this->process)['running']) {
                break;
            }

            usleep(50_000);
        }

        $log = $this->log();
        $this->stop();

        throw new \RuntimeException("The PHP built-in web server did not start:\n" . $log);
    }

    /**
     * The server writes the outcome as the request shuts down, which can be after the client has the response
     */
    private function verification(string $id): string
    {
        $file = $this->directory . '/verified/' . $id;
        $deadline = microtime(true) + self::VERIFY_TIMEOUT_SECONDS;

        while (!is_file($file)) {
            if (microtime(true) >= $deadline) {
                return 'The server reported no outcome for its stand-ins\' expectations';
            }

            usleep(5_000);
        }

        $outcome = (string) file_get_contents($file);
        unlink($file);

        return $outcome;
    }

    private static function header(string $name): string
    {
        $value = $_SERVER['HTTP_' . strtoupper(str_replace('-', '_', $name))] ?? '';

        return is_string($value) ? $value : '';
    }

    /**
     * A port nothing is listening on now; another process could take it before the server does, but on a
     * test machine that is unlikely enough
     */
    private static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');

        if ($socket === false) {
            throw new \RuntimeException('Could not find a free port');
        }

        $name = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr($name, strrpos($name, ':') + 1);
    }
}
