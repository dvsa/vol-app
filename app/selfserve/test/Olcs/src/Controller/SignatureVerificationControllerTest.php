<?php

declare(strict_types=1);

namespace OlcsTest\Controller;

use Common\Service\Helper\FlashMessengerHelperService;
use Dvsa\Olcs\Transfer\Command\GovUkAccount\ProcessAuthResponse;
use Laminas\Http\Response;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Controller\SignatureVerificationController as Sut;
use Olcs\Logging\Log\Logger;
use Olcs\Service\GovUkAccount\CallbackClaim;
use Olcs\Service\GovUkAccount\CallbackReplayStore;
use PHPUnit\Framework\Attributes\Test;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use ReflectionClass;
use Laminas\Mvc\Controller\Plugin\Redirect;

final class SignatureVerificationControllerTest extends MockeryTestCase
{
    private const string CODE = 'UmT5isA_NDSuUBWd_GSZ';
    private const string USER = '1234';
    private const string SUCCESS = '/licence/672250/surrender/confirmation/';
    private const string FAILURE = '/licence/672250/surrender/declaration/sign-with-external/';

    private Sut&m\MockInterface $sut;

    private CallbackReplayStore&m\MockInterface $store;

    private FlashMessengerHelperService&m\MockInterface $flashMessengerHelper;

    private LoggerInterface&m\MockInterface $logger;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = m::mock(Sut::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $this->store = m::mock(CallbackReplayStore::class);
        $this->flashMessengerHelper = m::mock(FlashMessengerHelperService::class);

        (new ReflectionClass(Sut::class))->getProperty('replayStore')->setValue($this->sut, $this->store);
        (new ReflectionClass(Sut::class))->getProperty('flashMessengerHelper')->setValue($this->sut, $this->flashMessengerHelper);

        $this->logger = m::mock(LoggerInterface::class);
        $this->logger->shouldReceive('warning')->zeroOrMoreTimes()->andReturnNull()->byDefault();
        Logger::setLogger($this->logger);

        $this->setUpRequest(self::CODE);
    }

    #[\Override]
    public function tearDown(): void
    {
        Logger::setLogger(new NullLogger());
        parent::tearDown();
    }

    private function setUpRequest(mixed $code): void
    {
        $request = m::mock();
        $request->shouldReceive('getQuery')->with('code')->andReturn($code);
        $request->shouldReceive('getQuery')->with('state')->andReturn('a.b.c');
        $request->shouldReceive('getQuery')->with('error')->andReturnNull();
        $request->shouldReceive('getQuery')->with('errorDescription')->andReturnNull();
        $this->sut->shouldReceive('getRequest')->withNoArgs()->andReturn($request);

        $currentUser = m::mock();
        $currentUser->shouldReceive('getUserData')->withNoArgs()->andReturn(['id' => self::USER]);
        $this->sut->shouldAllowMockingMethod('currentUser')->shouldReceive('currentUser')->withNoArgs()->andReturn($currentUser);
    }

    private function apiReturns(array $flags): void
    {
        $response = m::mock(\stdClass::class);
        $response->shouldAllowMockingMethod('getResult')->shouldReceive('getResult')->withNoArgs()->andReturn(['flags' => $flags]);
        $response->shouldAllowMockingMethod('getStatusCode')->shouldReceive('getStatusCode')->withNoArgs()->andReturn(201);
        $this->sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')
            ->with(m::type(ProcessAuthResponse::class))
            ->andReturn($response);
    }

    private function expectRedirectTo(string $url): void
    {
        $redirect = m::mock(Redirect::class);
        $redirect->shouldReceive('toUrl')->once()->with($url)->andReturn(new Response());
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
    }

    #[Test]
    public function anOwnReplayRedirectsWithoutCallingTheApiAndIsLoggedAtWarning(): void
    {
        $this->store->shouldReceive('claim')->once()->with(self::CODE, self::USER)
            ->andReturn(CallbackClaim::replayComplete(self::SUCCESS));
        $this->sut->shouldAllowMockingMethod('handleCommand')->shouldNotReceive('handleCommand');
        $this->logger->shouldReceive('warning')->once()
            ->with('GOV.UK One Login callback replayed; reusing the first outcome', ['userId' => '1234', 'status' => 'ReplayComplete'])
            ->andReturnNull();
        $this->logger->shouldNotReceive('error');
        $this->expectRedirectTo(self::SUCCESS);

        $this->sut->indexAction();
    }

    #[Test]
    public function aForeignReplayIsLoggedAtErrorAndProcessedAsNormal(): void
    {
        $this->store->shouldReceive('claim')
            ->with(self::CODE, '1234')->once()->andReturn(CallbackClaim::foreignReplay());
        $this->logger->shouldReceive('error')->once()
            ->with('GOV.UK One Login authorisation code replayed by a different user', ['userId' => '1234'])
            ->andReturnNull();

        $this->apiReturns([
            'redirect_url' => self::SUCCESS,
            'redirect_url_on_error' => self::FAILURE,
            'error' => 'Code 400 : Request returned non-200 status code',
        ]);

        $this->flashMessengerHelper->shouldReceive('offsetSet')->once()->with('govUkAccountError', true)
            ->andReturnNull();

        // Must never overwrite the real owner's stored destination.
        $this->store->shouldNotReceive('recordOutcome');
        $this->expectRedirectTo(self::FAILURE);

        $this->sut->indexAction();
    }

    #[Test]
    public function aFirstCallbackProcessesNormallyAndRecordsAgainstTheUser(): void
    {
        $this->store->shouldReceive('claim')
            ->with(self::CODE, '1234')->once()->andReturn(CallbackClaim::claimed());
        $this->apiReturns([
            'redirect_url' => self::SUCCESS,
            'redirect_url_on_error' => self::FAILURE,
        ]);
        $this->store->shouldReceive('recordOutcome')->once()->with(self::CODE, self::USER, self::SUCCESS)
            ->andReturnNull();
        $this->logger->shouldNotReceive('warning');
        $this->logger->shouldNotReceive('error');
        $this->expectRedirectTo(self::SUCCESS);

        $this->sut->indexAction();
    }

    #[Test]
    public function aGenuineFailureOnAFirstCallbackStillGoesToTheErrorPage(): void
    {
        $this->store->shouldReceive('claim')
            ->with(self::CODE, '1234')->once()->andReturn(CallbackClaim::claimed());
        $this->apiReturns([
            'redirect_url' => self::SUCCESS,
            'redirect_url_on_error' => self::FAILURE,
            'error' => 'Code 400 : Request returned non-200 status code',
        ]);

        $this->flashMessengerHelper->shouldReceive('offsetSet')->once()->with('govUkAccountError', true)
            ->andReturnNull();

        $this->store->shouldReceive('recordOutcome')->once()->with(self::CODE, self::USER, self::FAILURE)
            ->andReturnNull();
        $this->expectRedirectTo(self::FAILURE);

        $this->sut->indexAction();
    }

    #[Test]
    public function anOwnReplayWhoseExchangeFailsGoesToTheSuccessUrlAndRecordsNothing(): void
    {
        $this->store->shouldReceive('claim')
            ->with(self::CODE, '1234')->once()->andReturn(CallbackClaim::replayInFlight());
        $this->apiReturns([
            'redirect_url' => self::SUCCESS,
            'redirect_url_on_error' => self::FAILURE,
            'error' => 'Code 400 : Request returned non-200 status code',
        ]);
        $this->flashMessengerHelper->shouldNotReceive('offsetSet');
        $this->store->shouldNotReceive('recordOutcome');
        $this->expectRedirectTo(self::SUCCESS);

        $this->sut->indexAction();
    }

    #[Test]
    public function anArrayCodeParameterIsNotUsedAsACacheKey(): void
    {
        $sut = m::mock(Sut::class)->makePartial()->shouldAllowMockingProtectedMethods();
        (new ReflectionClass(Sut::class))->getProperty('replayStore')->setValue($sut, $this->store);

        $request = m::mock();
        $request->shouldReceive('getQuery')->with('code')->twice()->andReturn(['injected']);
        $request->expects('getQuery')->with('state')->andReturn('a.b.c');
        $request->expects('getQuery')->with('error')->andReturnNull();
        $request->expects('getQuery')->with('errorDescription')->andReturnNull();
        $sut->shouldReceive('getRequest')->withNoArgs()->times(5)->andReturn($request);

        $currentUser = m::mock();
        $currentUser->expects('getUserData')->withNoArgs()->andReturn(['id' => self::USER]);
        $sut->shouldAllowMockingMethod('currentUser')->expects('currentUser')->withNoArgs()->andReturn($currentUser);

        // '' rather than the string 'Array', which would collide across requests.
        $this->store->shouldReceive('claim')->once()->with('', self::USER)
            ->andReturn(CallbackClaim::claimed());

        $response = m::mock(\stdClass::class);
        $response->shouldAllowMockingMethod('getResult')->expects('getResult')->withNoArgs()->andReturn(['flags' => ['redirect_url' => self::SUCCESS]]);
        $sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')->andReturn($response);

        $this->store->shouldReceive('recordOutcome')->once()->with('', self::USER, self::SUCCESS)->andReturnNull();

        $redirect = m::mock(Redirect::class);
        $redirect->shouldReceive('toUrl')->once()->with(self::SUCCESS)->andReturn(new Response());
        $sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);

        $sut->indexAction();
    }

    #[Test]
    public function aResponseWithNoRedirectUrlStillThrows(): void
    {
        $this->store->shouldReceive('claim')
            ->with(self::CODE, '1234')->once()->andReturn(CallbackClaim::claimed());
        $this->apiReturns(['redirect_url' => null]);

        $this->expectException(\Exception::class);

        $this->sut->indexAction();
    }
}
