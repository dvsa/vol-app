<?php

/**
 * Creates the Cognito user pool that local sign-in uses, in AWS Emulator. The cognito-setup service in
 * compose.yaml runs it. See docs/app/local-setup/aws-emulator.md.
 *
 * The emulator forgets everything when it stops, so this makes a new pool unless the last one is still
 * there. --reset replaces the pool even if it is.
 */

declare(strict_types=1);

use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Aws\CognitoIdentityProvider\Exception\CognitoIdentityProviderException;

const API_DIR = '/var/www/html';
const EMULATOR_DIR = '/emulator/9297';

// Read by app/api/config/autoload/cognito-emulator.global-development.php
const POOL_DIR = API_DIR . '/config/aws-emulator';
const POOL_FILE = POOL_DIR . '/cognito.json';
const CERTIFICATE_FILE = POOL_DIR . '/ca.pem';

const PASSWORD = 'Password1';

/**
 * The deployed pool's settings, from modules/motvol-cognito in vol-terraform.
 */
function poolSettings(int $minimumPasswordLength): array
{
    return [
        'AutoVerifiedAttributes' => ['email'],
        'Policies' => [
            'PasswordPolicy' => [
                'MinimumLength' => $minimumPasswordLength,
                'RequireLowercase' => true,
                'RequireNumbers' => true,
                'RequireSymbols' => false,
                'RequireUppercase' => true,
                'TemporaryPasswordValidityDays' => 7,
            ],
        ],
    ];
}

/**
 * Calls something in another container, which may still be starting.
 */
function whenReady(string $what, callable $call): mixed
{
    $deadline = time() + 60;

    while (true) {
        try {
            return $call();
        } catch (PDOException | RedisException $e) {
            if (time() >= $deadline) {
                throw new RuntimeException("Could not connect to $what: {$e->getMessage()}", 0, $e);
            }
            sleep(1);
        }
    }
}

/**
 * @return array<string, string|null> login ID => email address
 */
function databaseUsers(): array
{
    $database = whenReady('the database', fn() => new PDO('mysql:host=db;dbname=olcs_be', 'mysql', 'olcs'));

    try {
        return $database->query(
            'SELECT LOWER(u.login_id), cd.email_address FROM user u'
            . ' LEFT JOIN contact_details cd ON cd.id = u.contact_details_id WHERE u.login_id IS NOT NULL'
        )->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (PDOException $e) {
        if ($e->getCode() !== '42S02') {
            throw $e;
        }

        echo "The database has no tables yet. Run `npm run refresh`, which fills it and then adds its users.\n";

        return [];
    }
}

function lastPool(): ?array
{
    return is_file(POOL_FILE) ? json_decode(file_get_contents(POOL_FILE), true) : null;
}

function poolExists(CognitoIdentityProviderClient $cognito, array $pool): bool
{
    try {
        $cognito->describeUserPoolClient(['UserPoolId' => $pool['poolId'], 'ClientId' => $pool['clientId']]);

        return true;
    } catch (CognitoIdentityProviderException $e) {
        if ($e->getAwsErrorCode() !== 'ResourceNotFoundException') {
            throw $e;
        }

        return false;
    }
}

/**
 * @param array<string, string|null> $users
 *
 * @return array{poolId: string, clientId: string, clientSecret: string}
 */
function createPool(CognitoIdentityProviderClient $cognito, array $users): array
{
    // PASSWORD is shorter than the deployed pool allows, so the real minimum is set after the users exist
    $poolId = $cognito->createUserPool([
        'PoolName' => 'vol-local',
        'UsernameConfiguration' => ['CaseSensitive' => false],
        ...poolSettings(strlen(PASSWORD)),
    ])['UserPool']['Id'];

    $client = $cognito->createUserPoolClient([
        'UserPoolId' => $poolId,
        'ClientName' => 'vol-local',
        'GenerateSecret' => true,
        'ExplicitAuthFlows' => ['ALLOW_ADMIN_USER_PASSWORD_AUTH', 'ALLOW_REFRESH_TOKEN_AUTH'],
        'AccessTokenValidity' => 15,
        'IdTokenValidity' => 15,
        'RefreshTokenValidity' => 1,
        'TokenValidityUnits' => ['AccessToken' => 'minutes', 'IdToken' => 'minutes', 'RefreshToken' => 'days'],
    ])['UserPoolClient'];

    foreach ($users as $loginId => $email) {
        $user = ['UserPoolId' => $poolId, 'Username' => (string) $loginId];

        $cognito->adminCreateUser([
            ...$user,
            'MessageAction' => 'SUPPRESS',
            'UserAttributes' => [
                ['Name' => 'email', 'Value' => $email ?: "$loginId@example.com"],
                ['Name' => 'email_verified', 'Value' => 'true'],
            ],
        ]);
        $cognito->adminSetUserPassword([...$user, 'Password' => PASSWORD, 'Permanent' => true]);
    }

    $cognito->updateUserPool(['UserPoolId' => $poolId, ...poolSettings(12)]);

    return ['poolId' => $poolId, 'clientId' => $client['ClientId'], 'clientSecret' => $client['ClientSecret']];
}

/**
 * Signs everyone out. Their tokens came from the last pool, and the API fails a request that carries one.
 */
function clearSessions(): void
{
    $redis = whenReady('Redis', function (): Redis {
        $redis = new Redis();
        $redis->connect('redis', 6379, 2);

        return $redis;
    });
    $redis->setOption(Redis::OPT_SCAN, Redis::SCAN_RETRY);

    for ($cursor = null; $keys = $redis->scan($cursor, 'PHPREDIS_SESSION:*');) {
        $redis->del($keys);
    }
}

/**
 * Replaces the file in one step, so the API never reads half of one, and gives it the same owner as the
 * checkout, because this runs as root.
 */
function writeFile(string $path, string $contents): void
{
    $temporaryPath = dirname($path) . '/.' . basename($path);

    file_put_contents($temporaryPath, $contents);
    chmod($temporaryPath, 0644);
    chown($temporaryPath, fileowner(API_DIR));
    rename($temporaryPath, $path);
}

if (!is_file(API_DIR . '/vendor/autoload.php')) {
    fwrite(STDERR, "The API's Composer packages aren't installed. Run `npm run refresh`.\n");
    exit(1);
}

require API_DIR . '/vendor/autoload.php';

$keys = parse_ini_file(EMULATOR_DIR . '/emulator_credentials');
$credentials = ['key' => $keys['aws_access_key_id'], 'secret' => $keys['aws_secret_access_key']];
$cognito = new CognitoIdentityProviderClient([
    'version' => '2016-04-18',
    'region' => 'eu-west-1',
    'endpoint' => 'https://127.0.0.1:9297',
    'credentials' => $credentials,
    'http' => ['verify' => EMULATOR_DIR . '/ca.pem'],
]);

$lastPool = lastPool();
$lastPoolExists = $lastPool !== null && poolExists($cognito, $lastPool);

if ($lastPoolExists && !in_array('--reset', $argv, true)) {
    echo "The local Cognito user pool is already there.\n";
    exit(0);
}

$users = databaseUsers();
$pool = createPool($cognito, $users);

if (!is_dir(POOL_DIR)) {
    mkdir(POOL_DIR);
    chown(POOL_DIR, fileowner(API_DIR));
}

writeFile(CERTIFICATE_FILE, file_get_contents(EMULATOR_DIR . '/ca.pem'));
writeFile(POOL_FILE, json_encode([...$pool, 'credentials' => $credentials], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
clearSessions();

if ($lastPoolExists) {
    $cognito->deleteUserPool(['UserPoolId' => $lastPool['poolId']]);
}

printf("Created the local Cognito user pool with %d users. Their password is %s.\n", count($users), PASSWORD);
