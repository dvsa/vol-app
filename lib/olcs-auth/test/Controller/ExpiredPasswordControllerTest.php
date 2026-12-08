<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Auth\Controller;

use Common\Service\Cqrs\Command\CommandSender;
use Common\Service\Cqrs\Response;
use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\FormHelperService;
use Dvsa\Olcs\Auth\Container\AuthChallengeContainer;
use Dvsa\Olcs\Auth\Controller\ExpiredPasswordController;
use Dvsa\Olcs\Auth\Form\ChangePasswordForm;
use Dvsa\Olcs\Transfer\Result\Auth\ChangeExpiredPasswordResult;
use Laminas\Authentication\Storage\Session;
use Laminas\Form\ElementInterface;
use Laminas\Form\Form;
use Laminas\Http\Request;
use Laminas\InputFilter\InputFilterInterface;
use Laminas\Mvc\Controller\Plugin\Layout;
use Laminas\Mvc\Controller\Plugin\Redirect;
use Laminas\Mvc\Controller\PluginManager;
use Laminas\Stdlib\Parameters;
use Laminas\View\Model\ViewModel;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use RuntimeException;

/**
 * @see ExpiredPasswordController
 */
final class ExpiredPasswordControllerTest extends MockeryTestCase
{
    private ExpiredPasswordController $sut;

    private m\MockInterface|m\ExpectationInterface $formHelper;

    private m\MockInterface|m\ExpectationInterface $commandSender;

    private m\MockInterface|m\ExpectationInterface $flashMessenger;

    private m\MockInterface|m\ExpectationInterface $redirect;

    private m\MockInterface|m\ExpectationInterface $authChallengeContainer;

    private m\MockInterface|m\ExpectationInterface $sessionContainer;

    private Layout&m\MockInterface $layout;

    private PluginManager&m\MockInterface $pm;

    protected function setUp(): void
    {
        $this->formHelper = m::mock(FormHelperService::class);
        $this->commandSender = m::mock(CommandSender::class)->makePartial();
        $this->flashMessenger = m::mock(FlashMessengerHelperService::class);
        $this->redirect = m::mock(Redirect::class)->makePartial();
        $this->layout = m::mock(Layout::class)->makePartial();
        $this->authChallengeContainer = m::mock(AuthChallengeContainer::class);
        $this->sessionContainer = m::mock(Session::class);

        $this->pm = m::mock(PluginManager::class);
        $this->pm->shouldReceive('setController')->with(m::type(ExpiredPasswordController::class))->andReturnNull();

        $this->sut = new ExpiredPasswordController(
            $this->authChallengeContainer,
            $this->commandSender,
            $this->flashMessenger,
            $this->formHelper,
            $this->sessionContainer
        );
        $this->sut->setPluginManager($this->pm);

        parent::setUp();
    }

    public function testIndexActionForGet(): void
    {
        $this->pm->expects('get')->with('layout', null)->andReturn($this->layout);
        $this->layout->expects('__invoke')->with('auth/layout')->andReturnNull();

        $form = m::mock(Form::class);
        $form->expects('remove')
            ->with('oldPassword')
            ->andReturnNull();

        $inputFilter = m::mock(InputFilterInterface::class);
        $inputFilter->expects('remove')
            ->with('oldPassword')
            ->andReturnNull();

        $form->expects('getInputFilter')->withNoArgs()
            ->andReturn($inputFilter);

        $this->formHelper->expects('createForm')
            ->with(ChangePasswordForm::class)
            ->andReturn($form);

        /** @var Request $request */
        $request = $this->sut->getRequest();
        $request->setMethod('GET');

        $result = $this->sut->indexAction();

        $this->assertInstanceOf(ViewModel::class, $result);
        $this->assertSame('auth/expired-password', $result->getTemplate());
    }

    public function testIndexActionForInvalidPostRequest(): void
    {
        $this->pm->expects('get')->with('layout', null)->andReturn($this->layout);
        $this->layout->expects('__invoke')->with('auth/layout')->andReturnNull();

        $form = m::mock(Form::class);

        $form->expects('remove')->with('oldPassword')->andReturnNull();

        $inputFilter = m::mock(InputFilterInterface::class);
        $inputFilter->expects('remove')->with('oldPassword')->andReturnNull();

        $form->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);

        $this->formHelper->expects('createForm')
            ->with(ChangePasswordForm::class)
            ->andReturn($form);

        /** @var Request $request */
        $request = $this->sut->getRequest();
        $request->setMethod('GET');

        $result = $this->sut->indexAction();

        $this->assertInstanceOf(ViewModel::class, $result);
        $this->assertSame('auth/expired-password', $result->getTemplate());
    }

    public function testIndexActionForPostWithInvalidDataOnForm(): void
    {
        $post = [];

        $this->pm->expects('get')->with('layout', null)->andReturn($this->layout);
        $this->layout->expects('__invoke')->with('auth/layout')->andReturnNull();

        $form = m::mock(Form::class);
        $form->expects('setData')->andReturnNull();
        $form->expects('isValid')->withNoArgs()->andReturn(false);

        $form->expects('remove')->with('oldPassword')->andReturnNull();

        $inputFilter = m::mock(InputFilterInterface::class);
        $inputFilter->expects('remove')->with('oldPassword')->andReturnNull();

        $form->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);

        $this->formHelper->expects('createForm')
            ->with(ChangePasswordForm::class)
            ->andReturn($form);

        /** @var Request $request */
        $request = $this->sut->getRequest();
        $request->setMethod('POST');
        $request->setPost(new Parameters($post));

        $result = $this->sut->indexAction();

        $this->assertInstanceOf(ViewModel::class, $result);
        $this->assertSame('auth/expired-password', $result->getTemplate());
    }

    public function testIndexActionForPostWithValidDataSuccess(): void
    {
        $post = [
            'newPassword' => 'new-password',
            'confirmPassword' => 'new-password'
        ];

        $this->pm->expects('get')->with('redirect', null)->andReturn($this->redirect);

        $form = m::mock(Form::class);
        $form->expects('setData')->andReturnNull();
        $form->expects('isValid')->withNoArgs()->andReturn(true);
        $form->expects('getData')->withNoArgs()->andReturn($post);
        $form->expects('remove')->with('oldPassword')->andReturnNull();

        $inputFilter = m::mock(InputFilterInterface::class);
        $inputFilter->expects('remove')->with('oldPassword')->andReturnNull();
        $form->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);

        $this->formHelper->expects('createForm')
            ->with(ChangePasswordForm::class)
            ->andReturn($form);

        $this->authChallengeContainer
            ->expects('getChallengeName')->withNoArgs()
            ->andReturn(AuthChallengeContainer::CHALLENEGE_NEW_PASWORD_REQUIRED);
        $this->authChallengeContainer
            ->expects('getChallengeSession')->withNoArgs()
            ->andReturn('challenge-session');
        $this->authChallengeContainer
            ->expects('getChallengedIdentity')->withNoArgs()
            ->andReturn('identity');
        $this->authChallengeContainer
            ->expects('clear')->withNoArgs()->andReturnNull();

        $mockResponse = m::mock(Response::class);
        $mockResponse->expects('isOk')->withNoArgs()
            ->andReturnTrue();
        $mockResponse->expects('getResult')->withNoArgs()
            ->andReturn(['flags' =>
                ['code' => 1,
                    'identity' =>
                        ['username' => 'example']]]);

        $this->commandSender->expects('send')
            ->andReturn($mockResponse);

        $this->sessionContainer
            ->expects('write')
            ->with(['username' => 'example'])
            ->andReturnNull();

        $this->redirect
            ->expects('toRoute')
            ->with(ExpiredPasswordController::ROUTE_INDEX)
            ->andReturn('REDIRECT');

        /** @var Request $request */
        $request = $this->sut->getRequest();
        $request->setMethod('POST');
        $request->setPost(new Parameters($post));

        $this->assertSame('REDIRECT', $this->sut->indexAction());
    }

    public function testIndexActionForPostWithValidDataWrongChallenge(): void
    {
        $post = [
            'newPassword' => 'new-password',
            'confirmPassword' => 'confirm-password'
        ];

        $form = m::mock(Form::class);
        $form->expects('setData')->andReturnNull();
        $form->expects('isValid')->withNoArgs()->andReturn(true);
        $form->expects('getData')->withNoArgs()->andReturn($post);
        $form->expects('remove')->with('oldPassword')->andReturnNull();

        $inputFilter = m::mock(InputFilterInterface::class);
        $inputFilter->expects('remove')->with('oldPassword')->andReturnNull();
        $form->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);

        $this->formHelper->expects('createForm')
            ->with(ChangePasswordForm::class)
            ->andReturn($form);

        $this->authChallengeContainer
            ->expects('getChallengeName')->withNoArgs()
            ->andReturn('challenge-name');

        /** @var Request $request */
        $request = $this->sut->getRequest();
        $request->setMethod('POST');
        $request->setPost(new Parameters($post));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(ExpiredPasswordController::MESSAGE_CHALLENGE_NOT_NEW_PASSWORD_REQUIRED);

        $this->sut->indexAction();
    }

    public function testIndexActionForPostWithValidDataResultNotOk(): void
    {
        $post = [
            'newPassword' => 'new-password',
            'confirmPassword' => 'confirm-password'
        ];

        $form = m::mock(Form::class);
        $form->expects('setData')->andReturnNull();
        $form->expects('isValid')->withNoArgs()->andReturn(true);
        $form->expects('getData')->withNoArgs()->andReturn($post);
        $form->expects('remove')->with('oldPassword')->andReturnNull();

        $inputFilter = m::mock(InputFilterInterface::class);
        $inputFilter->expects('remove')->with('oldPassword')->andReturnNull();
        $form->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);

        $this->formHelper->expects('createForm')
            ->with(ChangePasswordForm::class)
            ->andReturn($form);

        $this->authChallengeContainer
            ->expects('getChallengeName')->withNoArgs()
            ->andReturn(AuthChallengeContainer::CHALLENEGE_NEW_PASWORD_REQUIRED);
        $this->authChallengeContainer
            ->expects('getChallengeSession')->withNoArgs()
            ->andReturn('challenge-session');
        $this->authChallengeContainer
            ->expects('getChallengedIdentity')->withNoArgs()
            ->andReturn('identity');

        $mockResponse = m::mock(Response::class);
        $mockResponse->expects('isOk')->withNoArgs()
            ->andReturnFalse();

        $this->commandSender->expects('send')
            ->andReturn($mockResponse);

        /** @var Request $request */
        $request = $this->sut->getRequest();
        $request->setMethod('POST');
        $request->setPost(new Parameters($post));
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(ExpiredPasswordController::MESSAGE_RESULT_NOT_OK);

        $this->sut->indexAction();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('errorMessagesDataProvider')]
    public function testIndexActionForPostWithValidDataNewPasswordInvalid($errorMessage): void
    {
        $post = [
            'newPassword' => 'new-password',
            'confirmPassword' => 'confirm-password'
        ];

        $this->pm->expects('get')->with('layout', null)->andReturn($this->layout);
        $this->layout->expects('__invoke')->with('auth/layout')->andReturnNull();

        $form = m::mock(Form::class);
        $form->expects('setData')->andReturnNull();
        $form->expects('isValid')->withNoArgs()->andReturn(true);
        $form->expects('getData')->withNoArgs()->andReturn($post);
        $form->expects('remove')->with('oldPassword')->andReturnNull();

        $inputFilter = m::mock(InputFilterInterface::class);
        $inputFilter->expects('remove')
            ->with('oldPassword')
            ->andReturnNull();
        $form->expects('getInputFilter')->withNoArgs()
            ->andReturn($inputFilter);

        $element = m::mock(ElementInterface::class);

        $element->expects('setMessages')->andReturnNull();
        $form->expects('get')
            ->with('newPassword')
            ->andReturn($element);

        $this->formHelper->expects('createForm')
            ->with(ChangePasswordForm::class)
            ->andReturn($form);

        $this->authChallengeContainer
            ->expects('getChallengeName')->withNoArgs()
            ->andReturn(AuthChallengeContainer::CHALLENEGE_NEW_PASWORD_REQUIRED);
        $this->authChallengeContainer
            ->expects('getChallengeSession')->withNoArgs()
            ->andReturn('challenge-session');
        $this->authChallengeContainer
            ->expects('getChallengedIdentity')->withNoArgs()
            ->andReturn('identity');

        $mockResponse = m::mock(Response::class);
        $mockResponse->expects('isOk')->withNoArgs()
            ->andReturnTrue();
        $mockResponse->expects('getResult')->withNoArgs()
            ->andReturn([
                'flags' => [
                    'code' =>  $errorMessage
                ]
            ]);
        $this->commandSender->expects('send')
            ->andReturn($mockResponse);

        /** @var Request $request */
        $request = $this->sut->getRequest();
        $request->setMethod('POST');
        $request->setPost(new Parameters($post));

        $result = $this->sut->indexAction();

        $this->assertInstanceOf(ViewModel::class, $result);
        $this->assertSame('auth/expired-password', $result->getTemplate());
    }


    /**
     * dataProvider for testIndexActionForPostWithValidDataNewPasswordInvalid
     */
    public static function errorMessagesDataProvider(): \Iterator
    {
        yield 'FAILURE_NEW_PASSWORD_INVALID' => [ChangeExpiredPasswordResult::FAILURE_NEW_PASSWORD_INVALID];
        yield 'FAILURE_NEW_PASSWORD_MATCHES_OLD' => [ChangeExpiredPasswordResult::FAILURE_NEW_PASSWORD_MATCHES_OLD];
    }

    public function testIndexActionForPostWithValidDataNotAuthorizedFailure(): void
    {
        $post = [
            'newPassword' => 'new-password',
            'confirmPassword' => 'confirm-password'
        ];

        $this->pm->expects('get')->with('redirect', null)->andReturn($this->redirect);

        $form = m::mock(Form::class);
        $form->expects('setData')->andReturnNull();
        $form->expects('isValid')->withNoArgs()->andReturn(true);
        $form->expects('getData')->withNoArgs()->andReturn($post);
        $form->expects('remove')->with('oldPassword')->andReturnNull();

        $inputFilter = m::mock(InputFilterInterface::class);
        $inputFilter->expects('remove')->with('oldPassword')->andReturnNull();
        $form->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);

        $this->formHelper->expects('createForm')
            ->with(ChangePasswordForm::class)
            ->andReturn($form);

        $this->authChallengeContainer
            ->expects('getChallengeName')->withNoArgs()
            ->andReturn(AuthChallengeContainer::CHALLENEGE_NEW_PASWORD_REQUIRED);
        $this->authChallengeContainer
            ->expects('getChallengeSession')->withNoArgs()
            ->andReturn('challenge-session');
        $this->authChallengeContainer
            ->expects('getChallengedIdentity')->withNoArgs()
            ->andReturn('identity');

        $this->flashMessenger
            ->expects('addErrorMessage')
            ->with('message1')
            ->andReturnNull();
        $this->flashMessenger
            ->expects('addErrorMessage')
            ->with('message2')
            ->andReturnNull();

        $mockResponse = m::mock(Response::class);
        $mockResponse->expects('isOk')->withNoArgs()
            ->andReturnTrue();
        $mockResponse->expects('getResult')->withNoArgs()
            ->andReturn([
                'flags' => [
                    'code' => ChangeExpiredPasswordResult::FAILURE_NOT_AUTHORIZED,
                    'messages' => [
                        'message1',
                        'message2'
                    ]
                ]
            ]);

        $this->commandSender->expects('send')
            ->andReturn($mockResponse);

        $this->redirect
            ->expects('toRoute')
            ->with(ExpiredPasswordController::ROUTE_LOGIN)
            ->andReturn('REDIRECT');

        /** @var Request $request */
        $request = $this->sut->getRequest();
        $request->setMethod('POST');
        $request->setPost(new Parameters($post));

        $this->assertSame('REDIRECT', $this->sut->indexAction());
    }

    public function testIndexActionForPostWithValidDataInvalidResponse(): void
    {
        $post = [
            'newPassword' => 'new-password',
            'confirmPassword' => 'confirm-password'
        ];

        $form = m::mock(Form::class);
        $form->shouldReceive('setData')->once()->andReturnNull();
        $form->shouldReceive('isValid')->withNoArgs()->once()->andReturn(true);
        $form->shouldReceive('getData')->withNoArgs()->once()->andReturn($post);
        $form->shouldReceive('remove')->once()->with('oldPassword')->andReturnNull();

        $inputFilter = m::mock(InputFilterInterface::class);
        $inputFilter->shouldReceive('remove')->once()->with('oldPassword')->andReturnNull();
        $form->shouldReceive('getInputFilter')->withNoArgs()->once()->andReturn($inputFilter);

        $this->formHelper->expects('createForm')
            ->with(ChangePasswordForm::class)
            ->andReturn($form);

        $this->authChallengeContainer
            ->shouldReceive('getChallengeName')->withNoArgs()
            ->once()
            ->andReturn(AuthChallengeContainer::CHALLENEGE_NEW_PASWORD_REQUIRED);
        $this->authChallengeContainer
            ->shouldReceive('getChallengeSession')->withNoArgs()
            ->once()
            ->andReturn('challenge-session');
        $this->authChallengeContainer
            ->shouldReceive('getChallengedIdentity')->withNoArgs()
            ->once()
            ->andReturn('identity');

        $mockResponse = m::mock(Response::class);
        $mockResponse->shouldReceive('isOk')->withNoArgs()
            ->once()
            ->andReturnTrue();
        $mockResponse->shouldReceive('getResult')->withNoArgs()
            ->once()
            ->andReturn([
                'flags' => [
                    'code' => ChangeExpiredPasswordResult::FAILURE_CLIENT_ERROR,
                    'messages' => [
                        'message1',
                        'message2'
                    ]
                ]
            ]);

        $this->commandSender->expects('send')
            ->andReturn($mockResponse);

        /** @var Request $request */
        $request = $this->sut->getRequest();
        $request->setMethod('POST');
        $request->setPost(new Parameters($post));

        $this->expectException(RuntimeException::class);

        $this->sut->indexAction();
    }
}
