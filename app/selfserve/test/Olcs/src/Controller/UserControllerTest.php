<?php

declare(strict_types=1);

namespace OlcsTest\Controller;

use Common\Form\Form;
use Common\Service\Cqrs\Response;
use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\FormHelperService;
use Common\Service\Helper\GuidanceHelperService;
use Common\Service\Helper\TranslationHelperService;
use Common\Service\Script\ScriptFactory;
use Dvsa\Olcs\Utils\Translation\NiTextTranslation;
use Laminas\Form\Element;
use Laminas\Http\Request;
use Laminas\Mvc\Controller\Plugin\Params;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Transfer\Query as TransferQry;
use Laminas\Mvc\Controller\Plugin\Redirect;
use Olcs\Controller\UserController;
use Olcs\View\Model\User;
use LmcRbacMvc\Service\AuthorizationService;
use Laminas\Form\FieldsetInterface;

/**
 * Class User Controller Test
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\Olcs\Controller\UserController::class)]
final class UserControllerTest extends MockeryTestCase
{
    public User&m\MockInterface $mockUser;
    public ScriptFactory&m\MockInterface $mockScriptFactory;
    public FlashMessengerHelperService&m\MockInterface $mockFlashMessengerHelper;
    private UserController&m\MockInterface $sut;

    private Params&m\MockInterface $mockParams;
    private Response&m\MockInterface $mockResponse;
    private Request&m\MockInterface $mockRequest;

    private Form&m\MockInterface $mockForm;

    private FormHelperService&m\MockInterface $mockFormHelper;

    #[\Override]
    public function setUp(): void
    {

        $mockNiTextTranslationUtil = m::mock(NiTextTranslation::class);
        $mockAuthService = m::mock(AuthorizationService::class);
        $this->mockUser = m::mock(User::class);
        $this->mockScriptFactory = m::mock(ScriptFactory::class);
        $this->mockFormHelper = m::mock(FormHelperService::class);
        $this->mockFlashMessengerHelper = m::mock(FlashMessengerHelperService::class);
        $mockTranslationHelper = m::mock(TranslationHelperService::class);
        $mockGuidanceHelper = m::mock(GuidanceHelperService::class);

        $this->sut = m::mock(UserController::class, [
            $mockNiTextTranslationUtil,
            $mockAuthService,
            $this->mockUser,
            $this->mockScriptFactory,
            $this->mockFormHelper,
            $this->mockFlashMessengerHelper,
            $mockTranslationHelper,
            $mockGuidanceHelper
        ])->shouldAllowMockingProtectedMethods()->makePartial();

        $this->mockRequest = m::mock(Request::class);
        $this->sut->shouldReceive('getRequest')->withNoArgs()->andReturn($this->mockRequest);

        $this->mockResponse = m::mock(Response::class);
        $this->sut->shouldAllowMockingMethod('handleCommand')->shouldReceive('handleCommand')->andReturn($this->mockResponse);

        $this->mockParams = m::mock(Params::class);
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->andReturn($this->mockParams);

        $this->mockForm = m::mock(Form::class);
        $this->mockForm->shouldReceive('get')->with('permission')->andReturnSelf();

        $mockTranslationHelper->shouldReceive('translate')->with('name-change.locked.guidance.message')->andReturnUsing(
            fn(string $arg) => $arg . "_translated"
        );

        $mockGuidanceHelper->shouldReceive('append')->with('name-change.locked.guidance.message_translated')
            ->andReturnNull();
    }

    #[\Override]
    public function tearDown(): void
    {
        m::close();
    }

    public function testIndexAction(): void
    {
        $page = '2';
        $sort = 'name';
        $order = 'ASC';
        $limit = 20;
        $query = [];

        $paramsArr = [
            'page' => $page,
            'sort' => $sort,
            'order' => $order,
            'limit' => $limit,
            'query' => $query,
        ];

        $data = ['data'];

        $this->mockResponse
            ->expects('isOk')->withNoArgs()->andReturn(true)
            ->shouldReceive('getResult')->withNoArgs()->once()->andReturn($data);

        $this->sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->andReturn($this->mockResponse);

        $this->mockParams
            ->expects('fromQuery')->with('page', 1)->andReturn($page)
            ->shouldReceive('fromQuery')->with('sort', 'id')->once()->andReturn($sort)
            ->shouldReceive('fromQuery')->with('order', 'DESC')->once()->andReturn($order)
            ->shouldReceive('fromQuery')->with('limit', 10)->once()->andReturn($limit)
            ->shouldReceive('fromQuery')->withNoArgs()->once()->andReturn($query);

        $this->mockRequest->expects('isPost')->withNoArgs()->andReturn(false);

        $this->mockUser->expects('setUsers')->with($data, $paramsArr)->andReturnNull();

        $this->mockScriptFactory->shouldReceive('loadFiles')->once()->with(['lva-crud'])->andReturnNull();

        $actual = $this->sut->indexAction();

        $this->assertInstanceOf(User::class, $actual);
    }

    public function testIndexActionNotOk(): void
    {
        $page = '2';
        $sort = 'name';
        $order = 'ASC';
        $limit = 20;
        $query = [];

        $paramsArr = [
            'page' => $page,
            'sort' => $sort,
            'order' => $order,
            'limit' => $limit,
            'query' => $query,
        ];

        $this->mockParams
            ->expects('fromQuery')->with('page', 1)->andReturn($page)
            ->shouldReceive('fromQuery')->with('sort', 'id')->once()->andReturn($sort)
            ->shouldReceive('fromQuery')->with('order', 'DESC')->once()->andReturn($order)
            ->shouldReceive('fromQuery')->with('limit', 10)->once()->andReturn($limit)
            ->shouldReceive('fromQuery')->withNoArgs()->once()->andReturn($query);

        $this->mockRequest->expects('isPost')->withNoArgs()->andReturn(false);

        $this->mockResponse->expects('isOk')->withNoArgs()->andReturn(false);
        $this->sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->andReturn($this->mockResponse);

        $this->mockFlashMessengerHelper->shouldReceive('addUnknownError')->withNoArgs()->once()->andReturnNull();

        $this->mockUser->expects('setUsers')->with([], $paramsArr)->andReturnNull();

        $this->mockScriptFactory->shouldReceive('loadFiles')->once()->with(['lva-crud'])->andReturnNull();

        $actual = $this->sut->indexAction();

        $this->assertInstanceOf(User::class, $actual);
    }

    public function testSaveExistingRecord(): void
    {
        $rawEditData = [
            'id' => 3,
            'version' => 1,
            'loginId' => 'stevefox',
            'contactDetails' => [
                'emailAddress' => 'steve@example.com',
                'id' => 106,
                'version' => 1,
                'person' => [
                    'familyName' => 'Fox',
                    'forename' => 'Steve',
                    'id' => 82,
                    'version' => 1,
                ],
            ],
            'permission' => 'user',
            'translateToWelsh' => 'Y',
        ];

        $id = 3;

        $this->mockResponse
            ->expects('isOk')->withNoArgs()->andReturn(true)
            ->shouldReceive('getResult')->withNoArgs()->once()->andReturn($rawEditData);

        $this->sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')
            ->with(m::type(TransferQry\User\UserSelfserve::class))
            ->andReturn($this->mockResponse);

        $this->sut->shouldReceive('lockNameFields')->once()->andReturnNull();

        $this->mockRequest->expects('isPost')->withNoArgs()->andReturn(false); // false NOT to simulate form submission

        $this->mockParams->expects('fromRoute')->with('id', null)->andReturn($id);

        $this->mockForm->expects('setData')->with($this->sut->formatLoadData($rawEditData))
            ->andReturnNull()// happy path.
            ->getMock()->shouldAllowMockingMethod('unsetValueOption')->shouldReceive('unsetValueOption')->with('tm')->once()->andReturnNull()
            ->shouldReceive('get')->with('main')->once()->andReturnSelf();

        $this->mockFormHelper
            ->expects('createFormWithRequest')->with('User', $this->mockRequest)->andReturn($this->mockForm);

        $mockIsEnabledResponse = m::mock(Response::class);
        $mockIsEnabledResponse->expects('getResult')->withNoArgs()->andReturn([
            'isEnabled' => true,
        ]);
        $this->sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->with(m::type(TransferQry\FeatureToggle\IsEnabled::class))->andReturn($mockIsEnabledResponse);

        $view = $this->sut->editAction();

        $this->assertInstanceOf(Form::class, $view->getVariable('form'));
    }

    public function testSaveWithPostData(): void
    {
        $rawEditData = [
            'main' => [
                'loginId' => 'stevefox',
                'forename' => 'Steve',
                'familyName' => 'Fox',
                'emailAddress' => 'steve@example.com',
                'emailConfirm' => 'steve@example.com',
                'permission' => 'admin',
                'id' => '3',
                'version' => '1',
                'translateToWelsh' => 'Y',
            ],
        ];

        $this->mockResponse->expects('isOk')->withNoArgs()->andReturn(true);

        $this->mockRequest->shouldReceive('isPost')
            ->withNoArgs()->twice()->andReturn(true); // true to simulate form submission
        $this->mockRequest->expects('getPost')->withNoArgs()->andReturn($rawEditData);

        $this->mockParams->expects('fromPost')->withNoArgs()->andReturn($rawEditData);
        $this->mockParams->expects('fromRoute')->with('id', null)->andReturnNull();

        $mockRedirect = m::mock(Redirect::class);
        $mockRedirect
            ->shouldAllowMockingMethod('toRouteAjax')->expects('toRouteAjax')
            ->with('manage-user', ['action' => 'index'], [], false)
            ->andReturn('EXPECT');
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($mockRedirect);

        $this->mockFlashMessengerHelper->expects('addSuccessMessage')
            ->with('manage-users.update.success')->andReturnNull();

        $this->mockForm->expects('isValid')->withNoArgs()->andReturn(true);
        $this->mockForm->expects('setData')->with($rawEditData)->andReturnNull();
        $this->mockForm->expects('getData')->withNoArgs()->andReturn($rawEditData);

        $this->mockFormHelper->expects('createFormWithRequest')->with('User', $this->mockRequest)->andReturn($this->mockForm);

        $this->assertSame('EXPECT', $this->sut->editAction());
    }

    public function testAddAction(): void
    {
        $rawEditData = [
            'main' => [
                'loginId' => 'stevefox',
                'forename' => 'Steve',
                'familyName' => 'Fox',
                'emailAddress' => 'steve@example.com',
                'emailConfirm' => 'steve@example.com',
                'permission' => 'admin',
                'version' => '1',
                'translateToWelsh' => 'Y',
            ],
        ];

        $this->mockResponse->expects('isOk')->withNoArgs()->andReturn(true);

        $this->mockRequest->shouldReceive('isPost')
            ->withNoArgs()->twice()->andReturn(true); // true to simulate form submission
        $this->mockRequest->expects('getPost')->withNoArgs()->andReturn($rawEditData);

        $this->mockParams->expects('fromPost')->withNoArgs()->andReturn($rawEditData);
        $this->mockParams->expects('fromRoute')->with('id', null)->andReturnNull();

        $mockRedirect = m::mock(Redirect::class);
        $mockRedirect
            ->shouldAllowMockingMethod('toRouteAjax')->expects('toRouteAjax')
            ->with('manage-user', ['action' => 'index'], [], false)
            ->andReturn('EXPECT');
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($mockRedirect);

        $this->mockFlashMessengerHelper->expects('addSuccessMessage')
            ->with('manage-users.create.success')->andReturnNull();

        $this->mockForm->expects('isValid')->withNoArgs()->andReturn(true);
        $this->mockForm->expects('setData')->with($rawEditData)->andReturnNull();
        $this->mockForm->expects('getData')->withNoArgs()->andReturn($rawEditData);

        $this->mockFormHelper->expects('createFormWithRequest')->with('User', $this->mockRequest)->andReturn($this->mockForm);

        $this->assertSame('EXPECT', $this->sut->addAction());
    }

    public function testDeleteActionCheckHimself(): void
    {
        $userId = 9999;

        $this->mockParams->expects('fromRoute')->with('id', null)->andReturn($userId);

        $mockRedirect = m::mock(Redirect::class);
        $mockRedirect
            ->shouldAllowMockingMethod('toRouteAjax')->expects('toRouteAjax')
            ->with('manage-user', ['action' => 'index'], [], false)
            ->andReturn('EXPECT');
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($mockRedirect);

        $this->sut->shouldReceive('getCurrentUser')->withNoArgs()->once()->andReturn(['id' => $userId]);

        $this->assertSame('EXPECT', $this->sut->deleteAction());
    }

    public function testSaveExistingRecordLocksNameFields(): void
    {
        $rawEditData = [
            'id' => 3,
            'version' => 1,
            'loginId' => 'stevefox',
            'contactDetails' => [
                'emailAddress' => 'steve@example.com',
                'id' => 106,
                'version' => 1,
                'person' => [
                    'familyName' => 'Fox',
                    'forename' => 'Steve',
                    'id' => 82,
                    'version' => 1,
                ],
            ],
            'permission' => 'user',
            'translateToWelsh' => 'Y',
        ];

        $id = 3;

        $this->mockResponse
            ->expects('isOk')->withNoArgs()->andReturn(true)
            ->shouldReceive('getResult')->withNoArgs()->once()->andReturn($rawEditData);

        $this->sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')
            ->with(m::type(TransferQry\User\UserSelfserve::class))
            ->andReturn($this->mockResponse);

        $this->mockRequest->expects('isPost')->withNoArgs()->andReturn(false); // false NOT to simulate form submission

        $this->mockParams->expects('fromRoute')->with('id', null)->andReturn($id);

        $mockFieldSet = m::mock(FieldsetInterface::class);
        $mockElementForename = m::mock(Element::class);
        $mockFieldSet->shouldReceive('get')->with('forename')->once()->andReturn($mockElementForename);
        $mockElementFamilyName = m::mock(Element::class);
        $mockFieldSet->shouldReceive('get')->with('familyName')->once()->andReturn($mockElementFamilyName);
        $mockPermissionElement = m::mock(Element::class);
        $mockPermissionElement->shouldAllowMockingMethod('unsetValueOption')->shouldReceive('unsetValueOption')->with('tm')->once()->andReturnNull();
        $mockFieldSet->shouldReceive('get')->with('permission')->once()->andReturn($mockPermissionElement);

        $this->mockForm
            ->expects('setData')->with($this->sut->formatLoadData($rawEditData))->andReturnNull()// happy path.
            ->shouldReceive('get')->with('main')->twice()->andReturn($mockFieldSet);

        $this->mockFormHelper
            ->expects('createFormWithRequest')
            ->with('User', $this->mockRequest)
            ->andReturn($this->mockForm);
        $this->mockFormHelper
            ->shouldReceive('lockElement')
            ->with($mockElementForename, 'name-change.locked.tooltip.message')
            ->once()
            ->andReturnNull();
        $this->mockFormHelper
            ->shouldReceive('lockElement')
            ->with($mockElementFamilyName, 'name-change.locked.tooltip.message')
            ->once()
            ->andReturnNull();
        $this->mockFormHelper
            ->shouldReceive('disableElement')
            ->with($this->mockForm, 'main->forename')
            ->once()
            ->andReturnNull();
        $this->mockFormHelper
            ->shouldReceive('disableElement')
            ->with($this->mockForm, 'main->familyName')
            ->once()
            ->andReturnNull();
        $this->mockFormHelper
            ->shouldReceive('disableElement')
            ->with($this->mockForm, 'main->loginId')
            ->once()
            ->andReturnNull();

        $mockIsEnabledResponse = m::mock(Response::class);
        $mockIsEnabledResponse->expects('getResult')->withNoArgs()->andReturn([
            'isEnabled' => true,
        ]);
        $this->sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->with(m::type(TransferQry\FeatureToggle\IsEnabled::class))->andReturn($mockIsEnabledResponse);

        $view = $this->sut->editAction();

        $this->assertInstanceOf(Form::class, $view->getVariable('form'));
    }

    public function testSaveGetsInvalidResponseAndRedirectsToIndex(): void
    {
        $id = 3;

        $this->mockResponse
            ->expects('isOk')->withNoArgs()->andReturn(false);

        $this->sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')
            ->with(m::type(TransferQry\User\UserSelfserve::class))
            ->andReturn($this->mockResponse);

        $this->mockFlashMessengerHelper->shouldReceive('addUnknownError')->withNoArgs()->once()->andReturnNull();

        $mockRedirect = m::mock(Redirect::class);
        $mockRedirect
            ->shouldAllowMockingMethod('toRouteAjax')->expects('toRouteAjax')
            ->with('manage-user', ['action' => 'index'], [], false)
            ->andReturn('EXPECT');
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($mockRedirect);

        $this->mockParams->expects('fromRoute')->with('id', null)->andReturn($id);

        $this->mockFormHelper
            ->expects('createFormWithRequest')
            ->with('User', $this->mockRequest)
            ->andReturn($this->mockForm);

        $this->assertSame('EXPECT', $this->sut->editAction());
    }
}
