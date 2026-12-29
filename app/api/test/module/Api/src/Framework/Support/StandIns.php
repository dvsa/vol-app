<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Framework\Support;

use Dvsa\Contracts\Auth\OAuthClientInterface;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\CommandHandlerManager;
use Dvsa\Olcs\Api\Domain\QueryHandlerManager;
use Dvsa\Olcs\Api\Domain\Repository\User as UserRepository;
use Dvsa\Olcs\Api\Domain\RepositoryServiceManager;
use Dvsa\Olcs\Api\Entity\User\User;
use Dvsa\Olcs\Transfer\Query\Licence\Licence;
use Laminas\Http\Response\Stream;
use Laminas\ServiceManager\ServiceManager;
use LmcRbacMvc\Service\AuthorizationService;
use Mockery as m;

/**
 * Stand-ins for what sits behind the api's front door, for ApiApplication::bootstrap()'s $configure: the
 * query and command handlers answer or throw what a case needs, and a bearer token decodes to given claims.
 */
final class StandIns
{
    /**
     * Shaped only as the api checks before decoding (`Bearer x.y.z`); the decoding itself is mocked. Not
     * base64 JSON, so it reads as a placeholder to people and to secret scanning: this repository is
     * public, and a JWT-shaped test value raises a GitHub secret scanning alert.
     */
    public const string TOKEN = 'framework-test.not-a-real.token';

    /**
     * The query handler answers with $outcome, or throws it
     *
     * @return \Closure(ServiceManager): void
     */
    public static function query(string $dto, mixed $outcome): \Closure
    {
        return static function (ServiceManager $serviceManager) use ($dto, $outcome): void {
            $manager = m::mock(QueryHandlerManager::class);
            $expectation = $manager->expects('handleQuery')->with(m::type($dto));
            $outcome instanceof \Throwable ? $expectation->andThrow($outcome) : $expectation->andReturn($outcome);

            $serviceManager->setService('QueryHandlerManager', $manager);
        };
    }

    /**
     * The command handler answers with $outcome, or throws it, for a command of class $dto, or for one that
     * $matches accepts
     *
     * @param (\Closure(mixed): bool)|null $matches
     *
     * @return \Closure(ServiceManager): void
     */
    public static function command(string $dto, Result|\Throwable $outcome, ?\Closure $matches = null): \Closure
    {
        return static function (ServiceManager $serviceManager) use ($dto, $outcome, $matches): void {
            $manager = m::mock(CommandHandlerManager::class);
            $expectation = $manager->expects('handleCommand')->with($matches === null ? m::type($dto) : m::on($matches));
            $outcome instanceof \Throwable ? $expectation->andThrow($outcome) : $expectation->andReturn($outcome);

            $serviceManager->setService('CommandHandlerManager', $manager);
        };
    }

    /**
     * The token decodes to $claims (or throws them); the query then reports who it ran as
     *
     * @param array<string, string>|\Throwable $claims
     *
     * @return \Closure(ServiceManager): void
     */
    public static function identity(array|\Throwable $claims, ?string $loginId, bool $reachesHandler = true): \Closure
    {
        return static function (ServiceManager $serviceManager) use ($claims, $loginId, $reachesHandler): void {
            $client = m::mock(OAuthClientInterface::class);
            $decode = $client->expects('decodeToken')->with(self::TOKEN);
            $claims instanceof \Throwable ? $decode->andThrow($claims) : $decode->andReturn($claims);
            $serviceManager->setService(OAuthClientInterface::class, $client);

            if ($loginId !== null) {
                $user = new User('pid', User::USER_TYPE_OPERATOR);
                $user->setLoginId($loginId);

                $users = m::mock(UserRepository::class);
                $users->expects('fetchEnabledIdentityByLoginId')->with($loginId)->andReturn($user);

                $repositories = $serviceManager->get('RepositoryServiceManager');
                assert($repositories instanceof RepositoryServiceManager);
                $repositories->setAllowOverride(true);
                $repositories->setService('User', $users);
            }

            if (!$reachesHandler) {
                return;
            }

            $manager = m::mock(QueryHandlerManager::class);
            $manager->expects('handleQuery')->with(m::type(Licence::class))->andReturnUsing(
                static fn(): array => [
                    'ranAs' => $serviceManager->get(AuthorizationService::class)->getIdentity()->getUser()->getLoginId(),
                ]
            );
            $serviceManager->setService('QueryHandlerManager', $manager);
        };
    }

    /**
     * A document download, as a query handler returns one
     */
    public static function stream(): Stream
    {
        $body = fopen('php://memory', 'w+b');
        assert($body !== false);
        fwrite($body, '%PDF-framework-test');
        rewind($body);

        $stream = new Stream();
        $stream->setStream($body);
        $stream->setStatusCode(200);
        $stream->getHeaders()->addHeaders([
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="framework-test.pdf"',
        ]);

        return $stream;
    }
}
