<?php

/**
 * Signs users in through the Cognito user pool in AWS Emulator. See
 * docs/app/local-setup/aws-emulator.md.
 *
 * The cognito-setup service in compose.yaml creates the pool and writes the files read here. This is
 * loaded after local.php, so it wins, and only in development.
 */

use Dvsa\Authentication\Cognito\Client;
use Dvsa\Contracts\Auth\OAuthClientInterface;
use Laminas\Stdlib\ArrayUtils\MergeRemoveKey;

$directory = dirname(__DIR__) . '/aws-emulator';
$region = 'eu-west-1';

// Without a pool nobody can sign in, but the rest of the API still works
$pool = is_file($directory . '/cognito.json')
    ? json_decode(file_get_contents($directory . '/cognito.json'), true, flags: JSON_THROW_ON_ERROR)
    : ['poolId' => '', 'clientId' => '', 'clientSecret' => '', 'credentials' => ['key' => '', 'secret' => '']];

return [
    'service_manager' => [
        'aliases' => [
            OAuthClientInterface::class => Client::class,
        ],
    ],
    'auth' => [
        'default_adapter' => 'cognito',
        'adapters' => [
            'cognito' => [
                ...$pool,
                'region' => $region,
                'endpoint' => 'https://127.0.0.1:9297',
                // The emulator issues tokens under Cognito's address, not its own
                'issuer' => sprintf('https://cognito-idp.%s.amazonaws.com/%s', $region, $pool['poolId']),
                'http' => [
                    'proxy' => new MergeRemoveKey(),
                    'verify' => $directory . '/ca.pem',
                    // The emulator's certificate is only valid for 127.0.0.1, so ask for that address and
                    // have curl connect to its container
                    'curl' => [CURLOPT_CONNECT_TO => ['127.0.0.1:9297:aws-emulator:9297']],
                ],
            ],
        ],
    ],
];
