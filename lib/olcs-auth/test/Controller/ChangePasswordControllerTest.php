<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Auth\Controller;

use Common\Controller\Plugin\Redirect;
use Common\Rbac\JWTIdentityProvider;
use Common\Service\Cqrs\Command\CommandSender;
use Common\Service\Cqrs\Response;
use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\FormHelperService;
use Dvsa\Olcs\Auth\Controller\ChangePasswordController;
use Dvsa\Olcs\Auth\Form\ChangePasswordForm;
use Dvsa\Olcs\Transfer\Result\Auth\ChangePasswordResult;
use Laminas\Form\Form;
use Laminas\Http\Request as HttpRequest;
use Laminas\Http\Response as HttpResponse;
use Laminas\Mvc\Controller\PluginManager;
use Laminas\ServiceManager\ServiceManager;
use Laminas\View\Model\ViewModel;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use RuntimeException;

/**
 * Change Password Controller Test
 */
final class ChangePasswordControllerTest extends MockeryTestCase
{
    private ChangePasswordController $sut;

    private FormHelperService&m\MockInterface $formHelper;

    private FlashMessengerHelperService&m\MockInterface $flashMessenger;

    private Redirect&m\MockInterface $redirect;

    private CommandSender&m\MockInterface $commandSender;

    protected function setUp(): void
    {
        $this->formHelper = m::mock(FormHelperService::class);
        $this->flashMessenger = m::mock(FlashMessengerHelperService::class);
        $this->redirect = m::mock(Redirect::class)->makePartial();
        $this->commandSender = m::mock(CommandSender::class);

        $sm = m::mock(ServiceManager::class)->makePartial();
        $sm->setService('Helper\Form', $this->formHelper);
        $sm->setService('Helper\FlashMessenger', $this->flashMessenger);
        $sm->setService('CommandSender', $this->commandSender);

        $config = [
            'my_account_route' => 'my-account',
            'auth' => [
                'identity_provider' => JWTIdentityProvider::class
            ]
        ];
        $sm->setService('Config', $config);

        $pm = m::mock(PluginManager::class)->makePartial();
        $pm->setService('redirect', $this->redirect);

        $this->sut = new ChangePasswordController($this->formHelper, $this->flashMessenger, $config, $this->commandSender, $this->redirect);
        $this->sut->setPluginManager($pm);

        parent::setUp();
    }

    public function testIndexActionForGet(): void
    {
        $form = m::mock(Form::class);

        $this->formHelper->expects('createFormWithRequest')
            ->with(ChangePasswordForm::class, m::type(HttpRequest::class))
            ->andReturn($form);

        /** @var HttpRequest $request */
        $request = $this->sut->getRequest();
        $request->setMethod('GET');

        $result = $this->sut->indexAction();

        $this->assertInstanceOf(ViewModel::class, $result);
        $this->assertSame('auth/change-password', $result->getTemplate());
    }

    public function testIndexActionForPostWithInvalidData(): void
    {
        $post = [];

        $form = m::mock(Form::class);
        $form->shouldReceive('setData')->once()->andReturnNull();
        $form->shouldReceive('isValid')->withNoArgs()->once()->andReturn(false);

        $this->formHelper->expects('createFormWithRequest')
            ->with(ChangePasswordForm::class, m::type(HttpRequest::class))
            ->andReturn($form);

        /** @var HttpRequest $request */
        $request = $this->sut->getRequest();
        $request->setMethod('POST');
        $request->setPost(new \Laminas\Stdlib\Parameters($post));

        $result = $this->sut->indexAction();

        $this->assertInstanceOf(ViewModel::class, $result);
        $this->assertSame('auth/change-password', $result->getTemplate());
    }

    public function testIndexActionForPostWithCancel(): void
    {
        $post = [
            'cancel' => '',
        ];

        $form = m::mock(Form::class);

        $this->formHelper->expects('createFormWithRequest')
            ->with(ChangePasswordForm::class, m::type(HttpRequest::class))
            ->andReturn($form);

        /** @var HttpRequest $request */
        $request = $this->sut->getRequest();
        $request->setMethod('POST');
        $request->setPost(new \Laminas\Stdlib\Parameters($post));

        $this->redirect->expects('toRouteAjax')->with('my-account')->andReturn('REDIRECT');

        $this->assertSame('REDIRECT', $this->sut->indexAction());
    }

    public function testIndexActionForPostWithValidDataSuccess(): void
    {
        $post = [
            'oldPassword' => 'old-password',
            'newPassword' => 'new-password',
        ];

        $form = m::mock(Form::class);
        $form->shouldReceive('setData')->once()->andReturnNull();
        $form->shouldReceive('isValid')->withNoArgs()->once()->andReturn(true);
        $form->shouldReceive('getData')->withNoArgs()->once()->andReturn($post);

        $this->formHelper->expects('createFormWithRequest')
            ->with(ChangePasswordForm::class, m::type(HttpRequest::class))
            ->andReturn($form);

        /** @var HttpRequest $request */
        $request = $this->sut->getRequest();
        $request->setMethod('POST');
        $request->setPost(new \Laminas\Stdlib\Parameters($post));

        $response = new HttpResponse();
        $response->setStatusCode(HttpResponse::STATUS_CODE_200);

        $result = new Response($response);
        $result->setResult([
            'flags' => [
                'code' => ChangePasswordResult::SUCCESS
            ]
        ]);

        $this->commandSender->expects('send')->andReturn($result);

        $this->flashMessenger->shouldReceive('addSuccessMessage')
            ->with('auth.change-password.success')
            ->once()
            ->andReturnNull();

        $this->redirect->expects('toRouteAjax')->with('my-account')->andReturn('REDIRECT');

        $this->assertSame('REDIRECT', $this->sut->indexAction());
    }

    public function testIndexActionForPostWithValidDataFailure(): void
    {
        $post = [
            'oldPassword' => 'old-password',
            'newPassword' => 'new-password',
        ];

        $form = m::mock(Form::class);
        $form->shouldReceive('setData')->once()->andReturnNull();
        $form->shouldReceive('isValid')->withNoArgs()->once()->andReturn(true);
        $form->shouldReceive('getData')->withNoArgs()->once()->andReturn($post);

        $this->formHelper->expects('createFormWithRequest')
            ->with(ChangePasswordForm::class, m::type(HttpRequest::class))
            ->andReturn($form);

        /** @var HttpRequest $request */
        $request = $this->sut->getRequest();
        $request->setMethod('POST');
        $request->setPost(new \Laminas\Stdlib\Parameters($post));

        $response = new HttpResponse();
        $response->setStatusCode(HttpResponse::STATUS_CODE_200);

        $result = new Response($response);
        $result->setResult([
            'flags' => [
                'code' => ChangePasswordResult::FAILURE_OLD_PASSWORD_INVALID,
                'message' => 'error message'
            ]
        ]);

        $this->commandSender->expects('send')->andReturn($result);

        $result = $this->sut->indexAction();

        $this->assertInstanceOf(ViewModel::class, $result);
        $this->assertSame('auth/change-password', $result->getTemplate());
        $this->assertSame(true, $result->getVariable('failed'));
        $this->assertSame('error message', $result->getVariable('failureReason'));
    }

    public function testIndexActionForPostWithValidDataBadResult(): void
    {
        $post = [
            'oldPassword' => 'old-password',
            'newPassword' => 'new-password',
        ];

        $form = m::mock(Form::class);
        $form->shouldReceive('setData')->once()->andReturnNull();
        $form->shouldReceive('isValid')->withNoArgs()->once()->andReturn(true);
        $form->shouldReceive('getData')->withNoArgs()->once()->andReturn($post);

        $this->formHelper->expects('createFormWithRequest')
            ->with(ChangePasswordForm::class, m::type(HttpRequest::class))
            ->andReturn($form);

        /** @var HttpRequest $request */
        $request = $this->sut->getRequest();
        $request->setMethod('POST');
        $request->setPost(new \Laminas\Stdlib\Parameters($post));

        $response = new HttpResponse();
        $response->setStatusCode(HttpResponse::STATUS_CODE_500);

        $result = new Response($response);

        $this->commandSender->expects('send')->andReturn($result);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(sprintf(ChangePasswordController::MESSAGE_BASE, ChangePasswordController::MESSAGE_RESULT_NOT_OK));

        $this->sut->indexAction();
    }
}
