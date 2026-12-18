<?php

declare(strict_types=1);

namespace OlcsTest;

use Common\Form\Form;
use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\FormHelperService;
use Common\Service\Helper\TranslationHelperService;
use Common\Service\Helper\UrlHelperService;
use Laminas\Http\Response;
use Laminas\View\Model\ViewModel;
use Dvsa\Olcs\Transfer\Command\User\RegisterConsultantAndOperator;
use Olcs\Form\Model\Form\RegisterConsultantAccount;
use Olcs\Controller\Mapper\CreateAccountMapper;
use Olcs\Session\ConsultantRegistration;
use Olcs\Controller\ConsultantRegistrationController;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;

final class ConsultantRegistrationControllerTest extends MockeryTestCase
{
    protected $sut;

    private $flashMessenger;

    private $form;

    public function setUp(): void
    {
        $this->sut = m::mock(ConsultantRegistrationController::class)
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
    }


    public function testContactYourAdministratorAction(): void
    {
        // Arrange
        $expectedViewName = 'olcs/user-registration/contact-your-administrato';
        $viewModel = new ViewModel();
        $viewModel->setTemplate($expectedViewName);

        $this->sut->expects('contactYourAdministratorAction')->withNoArgs()
            ->andReturn($viewModel);
        $result = $this->sut->contactYourAdministratorAction();
        $this->assertInstanceOf(ViewModel::class, $result);
        $this->assertSame($expectedViewName, $result->getTemplate());
        $this->assertEmpty($result->getVariable('pageTitle'));
    }

    public function testRegisterConsultantAccountActionStaysOnPageWhenUsernameTaken(): void
    {
        $this->setUpRegisterConsultantAccount(['messages' => ['loginId' => ['ERR_USERNAME_EXISTS']]], true);

        $this->form->expects('setMessages')
            ->with(['fields' => ['loginId' => ['ERR_USERNAME_EXISTS']]]);
        $this->flashMessenger->shouldNotReceive('addErrorMessage');
        $this->sut->shouldNotReceive('redirect');

        $result = $this->sut->registerConsultantAccountAction();

        $this->assertInstanceOf(ViewModel::class, $result);
        $this->assertSame($this->form, $result->getVariable('form'));
    }

    public function testRegisterConsultantAccountActionRedirectsOnOtherError(): void
    {
        $this->setUpRegisterConsultantAccount(['messages' => ['operatorLoginId' => ['ERR_USERNAME_EXISTS']]], false);

        $this->form->shouldNotReceive('setMessages');
        $this->flashMessenger->expects('addErrorMessage')->with('unknown-error');

        $redirect = new Response();
        $this->sut->expects('redirect->toRoute')->with('user-registration')->andReturn($redirect);

        $this->assertSame($redirect, $this->sut->registerConsultantAccountAction());
    }

    private function setUpRegisterConsultantAccount(array $errorResult, bool $rendersForm): void
    {
        $request = m::mock();
        $request->expects('isPost')->andReturn(true);
        $this->sut->expects('getRequest')->withNoArgs()->twice()->andReturn($request);
        $this->sut->expects('isButtonPressed')->with('cancel')->andReturn(false);
        $this->sut->expects('params->fromPost')->withNoArgs()->andReturn([]);

        $this->form = m::mock(Form::class);
        $this->form->expects('setData')->with([]);
        $this->form->expects('isValid')->withNoArgs()->andReturn(true);
        $this->form->expects('getData')->withNoArgs()->andReturn(['fields' => []]);

        $translationHelper = m::mock(TranslationHelperService::class);
        $urlHelper = m::mock(UrlHelperService::class);

        if ($rendersForm) {
            $placeholder = m::mock();
            $placeholder->expects('setPlaceholder')->with('pageTitle', 'register-consultant-account.form.label');
            $this->sut->expects('placeholder')->withNoArgs()->andReturn($placeholder);

            $termsAgreed = new \Laminas\Form\Element();
            $termsAgreed->setLabel('label');
            $this->form->expects('get->get')->with('termsAgreed')->andReturn($termsAgreed);

            $translationHelper->expects('translateReplace')->with('label', ['URL'])->andReturn('label');
            $urlHelper->expects('fromRoute')->with('terms-and-conditions')->andReturn('URL');
        }

        $formHelper = m::mock(FormHelperService::class);
        $formHelper->expects('createFormWithRequest')
            ->with(RegisterConsultantAccount::class, $request)
            ->andReturn($this->form);

        $mapper = m::mock(CreateAccountMapper::class);
        $mapper->expects('formatPostData')->with([])->andReturn([]);
        $mapper->expects('formatSaveData')->with(['fields' => []])->twice()->andReturn([]);

        $session = m::mock(ConsultantRegistration::class);
        $session->expects('getOperatorDetails')->withNoArgs()->andReturn(['fields' => []]);
        $session->expects('getExistingLicence')->withNoArgs()->andReturn(null);

        $this->flashMessenger = m::mock(FlashMessengerHelperService::class);

        $response = m::mock();
        $response->expects('isOk')->withNoArgs()->andReturn(false);
        $response->expects('getResult')->withNoArgs()->andReturn($errorResult);
        $this->sut->expects('handleCommand')->with(m::type(RegisterConsultantAndOperator::class))->andReturn($response);

        $properties = [
            'formHelper' => $formHelper,
            'formatDataMapper' => $mapper,
            'consultantRegistrationSession' => $session,
            'translationHelper' => $translationHelper,
            'urlHelper' => $urlHelper,
            'flashMessengerHelper' => $this->flashMessenger,
        ];
        foreach ($properties as $name => $value) {
            (new \ReflectionProperty(ConsultantRegistrationController::class, $name))->setValue($this->sut, $value);
        }
    }
}
