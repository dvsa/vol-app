<?php

declare(strict_types=1);

namespace OlcsTest\Controller\Lva;

use Common\Service\Cqrs\Response;
use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\FormHelperService;
use Common\Service\Helper\RestrictionHelperService;
use Common\Service\Helper\StringHelperService;
use Common\Service\Helper\TranslationHelperService;
use Common\Service\Table\TableFactory;
use Dvsa\Olcs\Application\Controller\PaymentSubmissionController;
use Dvsa\Olcs\Transfer\Command\Application\SubmitApplication;
use Dvsa\Olcs\Transfer\Command\Transaction\PayOutstandingFees;
use Dvsa\Olcs\Utils\Translation\NiTextTranslation;
use Laminas\Http\Request;
use Laminas\Stdlib\Parameters;
use LmcRbacMvc\Service\AuthorizationService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Mvc\Controller\Plugin\Url;
use Laminas\Mvc\Controller\Plugin\Redirect;

/**
 * When the API refuses for a missing SMS number, the user is told why and sent to the addresses page.
 */
final class PaymentSubmissionSmsNumberTest extends MockeryTestCase
{
    private const string KEY = 'application.submit.sms-number-required';

    private m\MockInterface $sut;

    private m\MockInterface $translationHelper;

    private m\MockInterface $flashMessengerHelper;

    #[\Override]
    protected function setUp(): void
    {
        $this->translationHelper = m::mock(TranslationHelperService::class);
        $this->translationHelper->shouldReceive('translate')->with(self::KEY)->andReturn('Give an SMS number');
        $this->flashMessengerHelper = m::mock(FlashMessengerHelperService::class);

        $this->sut = m::mock(
            PaymentSubmissionController::class,
            [
                m::mock(NiTextTranslation::class),
                m::mock(AuthorizationService::class),
                $this->translationHelper,
                $this->flashMessengerHelper,
                m::mock(TableFactory::class),
                m::mock(FormHelperService::class),
                m::mock(RestrictionHelperService::class),
                m::mock(StringHelperService::class),
            ]
        )->makePartial()->shouldAllowMockingProtectedMethods();

        $this->sut->shouldReceive('getApplicationId')->withNoArgs()->twice()->andReturn(7);
    }

    private function refusal(): Response
    {
        $response = m::mock(Response::class);
        $response->shouldReceive('isOk')->withNoArgs()->andReturn(false);
        $response->expects('getResult')->withNoArgs()->andReturn(['messages' => [self::KEY]]);

        return $response;
    }

    private function expectSentToAddresses(): void
    {
        $this->sut->shouldReceive('addErrorMessage')->once()->with('Give an SMS number')->andReturnNull();
        $this->flashMessengerHelper->shouldReceive('addUnknownError')->never();
        $redirect = m::mock(Redirect::class);
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->shouldReceive('toRoute')
            ->once()
            ->with('lva-application/addresses', ['application' => 7])
            ->andReturn('ADDRESSES');
    }

    public function testPayPathRefusalShowsSmsMessage(): void
    {
        $url = m::mock(Url::class);
        $this->sut->shouldAllowMockingMethod('url')->expects('url')->withNoArgs()->andReturn($url);
        $url->expects('fromRoute')
            ->with('lva-application/result', ['action' => 'payment-result'], ['force_canonical' => true], true)->andReturn('https://redirect');
        $this->sut->shouldAllowMockingMethod('handleCommand')->shouldReceive('handleCommand')
            ->once()
            ->with(m::type(PayOutstandingFees::class))
            ->andReturn($this->refusal());
        $this->sut->shouldReceive('addErrorMessage')->with('feeNotPaidError')->never();
        $this->expectSentToAddresses();

        $this->assertSame('ADDRESSES', $this->sut->indexAction());
    }

    public function testNoFeeSubmitRefusalShowsSmsMessage(): void
    {
        $request = new Request();
        $request->setMethod('POST');
        $request->setPost(new Parameters(['version' => 3]));
        $this->sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($request);
        $this->sut->expects('isButtonPressed')->with('customCancel')->andReturn(false);
        $this->sut->expects('getOutstandingFeeDataForApplication')->with(7)->andReturn([]);
        $this->sut->shouldAllowMockingMethod('handleCommand')->shouldReceive('handleCommand')
            ->once()
            ->with(m::type(SubmitApplication::class))
            ->andReturn($this->refusal());
        $this->expectSentToAddresses();

        $this->assertSame('ADDRESSES', $this->sut->payAndSubmitAction());
    }

    public function testOtherSubmitFailureStillShowsUnknownError(): void
    {
        $request = new Request();
        $request->setMethod('POST');
        $request->setPost(new Parameters(['version' => 3]));
        $this->sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($request);
        $this->sut->expects('isButtonPressed')->with('customCancel')->andReturn(false);
        $this->sut->expects('getOutstandingFeeDataForApplication')->with(7)->andReturn([]);

        $response = m::mock(Response::class);
        $response->expects('isOk')->withNoArgs()->andReturn(false);
        $response->expects('getResult')->withNoArgs()->andReturn(['messages' => ['something else']]);
        $this->sut->shouldAllowMockingMethod('handleCommand')->shouldReceive('handleCommand')->once()->andReturn($response);

        $this->flashMessengerHelper->shouldReceive('addUnknownError')->withNoArgs()->once()->andReturnNull();
        $redirect = m::mock(Redirect::class);
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->shouldReceive('toRoute')
            ->once()
            ->with('lva-application', ['application' => 7])
            ->andReturn('OVERVIEW');

        $this->assertSame('OVERVIEW', $this->sut->payAndSubmitAction());
    }
}
