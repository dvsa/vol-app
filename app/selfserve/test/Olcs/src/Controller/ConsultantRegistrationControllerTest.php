<?php

declare(strict_types=1);

namespace OlcsTest;

use Common\Form\Form;
use Common\Service\Cqrs\Response as CqrsResponse;
use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\FormHelperService;
use Common\Service\Helper\TranslationHelperService;
use Common\Service\Helper\UrlHelperService;
use Common\Service\Script\ScriptFactory;
use Dvsa\Olcs\Transfer\Command\User\RegisterConsultantAndOperator;
use Dvsa\Olcs\Utils\Translation\NiTextTranslation;
use Laminas\Form\Element;
use Laminas\Form\Fieldset;
use Laminas\Http\Request;
use Laminas\Http\Response;
use Laminas\Mvc\Controller\Plugin\Params;
use Laminas\Mvc\Controller\Plugin\Redirect;
use Laminas\View\Model\ViewModel;
use LmcRbacMvc\Service\AuthorizationService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Controller\ConsultantRegistrationController;
use Olcs\Controller\Mapper\CreateAccountMapper;
use Olcs\Form\Model\Form\RegisterConsultantAccount;
use Olcs\Mvc\Controller\Plugin\Placeholder;
use Olcs\Session\ConsultantRegistration;

final class ConsultantRegistrationControllerTest extends MockeryTestCase
{
    private ConsultantRegistrationController&m\MockInterface $sut;

    private FormHelperService&m\MockInterface $formHelper;

    private TranslationHelperService&m\MockInterface $translationHelper;

    private UrlHelperService&m\MockInterface $urlHelper;

    private FlashMessengerHelperService&m\MockInterface $flashMessenger;

    private ConsultantRegistration&m\MockInterface $session;

    private CreateAccountMapper&m\MockInterface $mapper;

    private Form&m\MockInterface $form;

    #[\Override]
    public function setUp(): void
    {
        $this->formHelper = m::mock(FormHelperService::class);
        $this->translationHelper = m::mock(TranslationHelperService::class);
        $this->urlHelper = m::mock(UrlHelperService::class);
        $this->flashMessenger = m::mock(FlashMessengerHelperService::class);
        $this->session = m::mock(ConsultantRegistration::class);
        $this->mapper = m::mock(CreateAccountMapper::class);
        $this->form = m::mock(Form::class);

        $this->sut = m::mock(ConsultantRegistrationController::class, [
            m::mock(NiTextTranslation::class),
            m::mock(AuthorizationService::class),
            $this->formHelper,
            m::mock(ScriptFactory::class),
            $this->translationHelper,
            $this->urlHelper,
            $this->flashMessenger,
            $this->session,
            $this->mapper,
        ])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
    }

    public function testContactYourAdministratorAction(): void
    {
        $result = $this->sut->contactYourAdministratorAction();

        $this->assertInstanceOf(ViewModel::class, $result);
        $this->assertSame('olcs/user-registration/contact-your-administrator', $result->getTemplate());
        $this->assertNull($result->getVariable('pageTitle'));
    }

    public function testRegisterConsultantAccountActionStaysOnPageWhenUsernameTaken(): void
    {
        $this->expectRegistrationToFailWith(['loginId' => ['ERR_USERNAME_EXISTS']]);
        $this->expectFormPageToBeRendered();

        $this->form->expects('setMessages')
            ->with(['fields' => ['loginId' => ['ERR_USERNAME_EXISTS']]])
            ->andReturnSelf();
        $this->flashMessenger->shouldNotReceive('addErrorMessage');
        $this->sut->shouldAllowMockingMethod('redirect')->shouldNotReceive('redirect');

        $result = $this->sut->registerConsultantAccountAction();

        $this->assertInstanceOf(ViewModel::class, $result);
        $this->assertSame('olcs/user-registration/index', $result->getTemplate());
        $this->assertSame($this->form, $result->getVariable('form'));
    }

    public function testRegisterConsultantAccountActionRedirectsOnOtherError(): void
    {
        $this->expectRegistrationToFailWith(['operatorLoginId' => ['ERR_USERNAME_EXISTS']]);

        $this->form->shouldNotReceive('setMessages');
        $this->flashMessenger->expects('addErrorMessage')->with('unknown-error')->andReturnNull();

        $response = new Response();
        $redirect = m::mock(Redirect::class);
        $redirect->expects('toRoute')->with('user-registration')->andReturn($response);
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);

        $this->assertSame($response, $this->sut->registerConsultantAccountAction());
    }

    /**
     * Submits a valid consultant account form, for which the api answers with the given messages
     *
     * @param array<string, list<string>> $messages
     */
    private function expectRegistrationToFailWith(array $messages): void
    {
        $postData = ['fields' => ['loginId' => 'consultant']];
        $consultantData = ['fields' => ['loginId' => 'consultant', 'forename' => 'Connie']];
        $operatorData = ['fields' => ['loginId' => 'operator']];

        $request = m::mock(Request::class);
        $request->expects('isPost')->withNoArgs()->andReturn(true);
        $this->sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($request);
        $this->sut->expects('isButtonPressed')->with('cancel')->andReturn(false);

        $params = m::mock(Params::class);
        $params->expects('fromPost')->withNoArgs()->andReturn($postData);
        $this->sut->shouldAllowMockingMethod('params')->expects('params')->withNoArgs()->andReturn($params);

        $this->formHelper->expects('createFormWithRequest')
            ->with(RegisterConsultantAccount::class, $request)
            ->andReturn($this->form);
        $this->form->expects('setData')->with($postData)->andReturnSelf();
        $this->form->expects('isValid')->withNoArgs()->andReturn(true);
        $this->form->expects('getData')->withNoArgs()->andReturn($consultantData);

        $this->session->expects('getOperatorDetails')->withNoArgs()->andReturn($operatorData);
        $this->session->expects('getExistingLicence')->withNoArgs()->andReturnNull();

        $this->mapper->expects('formatPostData')->with($postData)->andReturn($postData);
        $this->mapper->expects('formatSaveData')->with($operatorData)->andReturn(['loginId' => 'operator']);
        $this->mapper->expects('formatSaveData')->with($consultantData)->andReturn(['loginId' => 'consultant']);

        $response = m::mock(CqrsResponse::class);
        $response->expects('isOk')->withNoArgs()->andReturn(false);
        $response->expects('getResult')->withNoArgs()->andReturn(['messages' => $messages]);
        $this->sut->shouldAllowMockingMethod('handleCommand')
            ->expects('handleCommand')
            ->with(m::on(static fn(RegisterConsultantAndOperator $command): bool => $command->getArrayCopy() === [
                'operatorDetails' => ['loginId' => 'operator'],
                'consultantDetails' => ['loginId' => 'consultant'],
            ]))
            ->andReturn($response);
    }

    private function expectFormPageToBeRendered(): void
    {
        $termsAgreed = new Element('termsAgreed');
        $termsAgreed->setLabel('label');

        $fields = m::mock(Fieldset::class);
        $fields->expects('get')->with('termsAgreed')->andReturn($termsAgreed);
        $this->form->expects('get')->with('fields')->andReturn($fields);

        $this->urlHelper->expects('fromRoute')->with('terms-and-conditions')->andReturn('URL');
        $this->translationHelper->expects('translateReplace')->with('label', ['URL'])->andReturn('translated label');

        $placeholder = m::mock(Placeholder::class);
        $placeholder->expects('setPlaceholder')
            ->with('pageTitle', 'register-consultant-account.form.label')
            ->andReturnNull();
        $this->sut->shouldAllowMockingMethod('placeholder')->expects('placeholder')->withNoArgs()->andReturn($placeholder);
    }
}
