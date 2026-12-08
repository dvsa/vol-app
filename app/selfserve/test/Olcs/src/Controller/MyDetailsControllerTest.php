<?php

declare(strict_types=1);

namespace OlcsTest\Controller;

use Common\Form\Form;
use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\FormHelperService;
use Common\Service\Script\ScriptFactory;
use Dvsa\Olcs\Transfer\Query\MyAccount\MyAccount as ItemDto;
use Dvsa\Olcs\Transfer\Command\MyAccount\UpdateMyAccountSelfserve as UpdateDto;
use Dvsa\Olcs\Utils\Translation\NiTextTranslation;
use Laminas\Form\Element;
use Laminas\Http\Request;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Olcs\Controller\MyDetailsController as Sut;
use ReflectionClass;
use LmcRbacMvc\Service\AuthorizationService;
use Common\Service\Cqrs\Response;
use Laminas\Form\FieldsetInterface;
use Laminas\Mvc\Controller\Plugin\Params;

final class MyDetailsControllerTest extends TestCase
{
    public FlashMessengerHelperService&m\MockInterface $mockflashMessengerHelper;
    public ScriptFactory&m\MockInterface $mockscriptFactory;
    public FormHelperService&m\MockInterface $mockformHelper;
    private Sut&m\MockInterface $sut;

    #[\Override]
    public function setUp(): void
    {
        $this->sut = m::mock(Sut::class)
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();

        $mockniTextTranslationUtil = m::mock(NiTextTranslation::class)->makePartial();
        $mockauthService = m::mock(AuthorizationService::class)->makePartial();
        $this->mockflashMessengerHelper = m::mock(FlashMessengerHelperService::class)->makePartial();
        $this->mockscriptFactory = m::mock(ScriptFactory::class)->makePartial();
        $this->mockformHelper = m::mock(FormHelperService::class)->makePartial();

        $reflectionClass = new ReflectionClass(Sut::class);
        $this->setMockedProperties($reflectionClass, 'niTextTranslationUtil', $mockniTextTranslationUtil);
        $this->setMockedProperties($reflectionClass, 'authService', $mockauthService);
        $this->setMockedProperties($reflectionClass, 'flashMessengerHelper', $this->mockflashMessengerHelper);
        $this->setMockedProperties($reflectionClass, 'scriptFactory', $this->mockscriptFactory);
        $this->setMockedProperties($reflectionClass, 'formHelper', $this->mockformHelper);
    }

    /**
     * @psalm-param ReflectionClass<Sut> $reflectionClass
     */
    public function setMockedProperties(ReflectionClass $reflectionClass, string $property, m\LegacyMockInterface $value): void
    {
        $reflectionProperty = $reflectionClass->getProperty($property);
        $reflectionProperty->setValue($this->sut, $value);
    }

    public function testEditActionForGet(): void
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
            'translateToWelsh' => 'Y',
        ];
        $formattedData = [
            'main' => [
                'id' => 3,
                'version' => 1,
                'loginId' => 'stevefox',
                'emailAddress' => 'steve@example.com',
                'emailConfirm' => 'steve@example.com',
                'familyName' => 'Fox',
                'forename' => 'Steve',
                'translateToWelsh' => 'Y',
            ]
        ];

        $mockRequest = m::mock(Request::class);
        $mockRequest->expects('isPost')->withNoArgs()->andReturn(false);
        $this->sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($mockRequest);

        $response = m::mock(Response::class);
        $response->expects('isOk')->withNoArgs()->andReturn(true);
        $response->expects('getResult')->withNoArgs()->andReturn($rawEditData);
        $this->sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->with(m::type(ItemDto::class))->andReturn($response);

        $mockFieldSet = m::mock(FieldsetInterface::class);
        $mockElementForename = m::mock(Element::class);
        $mockFieldSet->shouldReceive('get')->with('forename')->once()->andReturn($mockElementForename);
        $mockElementFamilyName = m::mock(Element::class);
        $mockFieldSet->shouldReceive('get')->with('familyName')->once()->andReturn($mockElementFamilyName);

        $mockForm = m::mock(Form::class);
        $mockForm->shouldReceive('setData')->with($formattedData)->once()->andReturnNull();
        $mockForm->shouldReceive('get')->with('main')->andReturn($mockFieldSet)->once();

        $this->mockformHelper
            ->shouldReceive('createFormWithRequest')
            ->with('MyDetails', $mockRequest)
            ->once()
            ->andReturn($mockForm);
        $this->mockformHelper
            ->shouldReceive('lockElement')
            ->with($mockElementForename, 'name-change.locked.tooltip.message')
            ->once()
            ->andReturnNull();
        $this->mockformHelper
            ->shouldReceive('lockElement')
            ->with($mockElementFamilyName, 'name-change.locked.tooltip.message')
            ->once()
            ->andReturnNull();

        $this->mockscriptFactory
            ->shouldReceive('loadFile')
            ->with('my-details')
            ->once()
            ->andReturnNull();

        $view = $this->sut->editAction();

        $this->assertInstanceOf(Form::class, $view->getVariable('form'));
    }

    public function testEditActionForGetWithError(): void
    {
        $mockRequest = m::mock(Request::class);
        $mockRequest->expects('isPost')->withNoArgs()->andReturn(false);
        $this->sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($mockRequest);

        $response = m::mock(\stdClass::class);
        $response->shouldAllowMockingMethod('isOk')->expects('isOk')->withNoArgs()->andReturn(false);
        $this->sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->with(m::type(ItemDto::class))->andReturn($response);

        $mockFieldSet = m::mock(FieldsetInterface::class);
        $mockElementForename = m::mock(Element::class);
        $mockFieldSet->shouldReceive('get')->with('forename')->once()->andReturn($mockElementForename);
        $mockElementFamilyName = m::mock(Element::class);
        $mockFieldSet->shouldReceive('get')->with('familyName')->once()->andReturn($mockElementFamilyName);

        $mockForm = m::mock(Form::class);
        $mockForm->shouldReceive('setData')->never();
        $mockForm->shouldReceive('get')->with('main')->andReturn($mockFieldSet)->once();

        $this->mockformHelper
            ->shouldReceive('createFormWithRequest')
            ->with('MyDetails', $mockRequest)
            ->once()
            ->andReturn($mockForm);
        $this->mockformHelper
            ->shouldReceive('lockElement')
            ->with($mockElementForename, 'name-change.locked.tooltip.message')
            ->once()
            ->andReturnNull();
        $this->mockformHelper
            ->shouldReceive('lockElement')
            ->with($mockElementFamilyName, 'name-change.locked.tooltip.message')
            ->once()
            ->andReturnNull();

        $this->mockflashMessengerHelper
            ->shouldReceive('addErrorMessage')
            ->once()
            ->with('unknown-error')
            ->andReturnNull();

        $this->mockscriptFactory
            ->shouldReceive('loadFile')
            ->with('my-details')
            ->once()
            ->andReturnNull();

        $view = $this->sut->editAction();

        $this->assertInstanceOf(Form::class, $view->getVariable('form'));
    }

    public function testEditActionForPost(): void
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
            'translateToWelsh' => 'Y',
        ];

        $postData = [
            'main' => [
                'id' => 3,
                'version' => 1,
                'loginId' => 'stevefox',
                'emailAddress' => 'steve@example.com',
                'emailConfirm' => 'steve@example.com',
                'familyName' => 'Fox',
                'forename' => 'Steve',
                'translateToWelsh' => 'Y',
            ]
        ];

        $mockRequest = m::mock(Request::class);
        $mockRequest->expects('isPost')->withNoArgs()->andReturn(true);
        $this->sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($mockRequest);

        $response = m::mock(Response::class);
        $response->expects('isOk')->withNoArgs()->andReturn(true);
        $response->expects('getResult')->withNoArgs()->andReturn($rawEditData);
        $this->sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->with(m::type(ItemDto::class))->andReturn($response);

        $mockForm = m::mock(Form::class);
        $mockForm->shouldReceive('setData')->twice()->with($postData)->andReturnNull();
        $mockForm->shouldReceive('isValid')->withNoArgs()->once()->andReturn(true);
        $mockForm->shouldReceive('getData')->withNoArgs()->once()->andReturn($postData);

        $this->mockformHelper
            ->shouldReceive('createFormWithRequest')
            ->with('MyDetails', $mockRequest)
            ->once()
            ->andReturn($mockForm);

        $this->sut->shouldReceive('isButtonPressed')->with('cancel')->once()->andReturn(false);

        $mockParams = m::mock(Params::class);
        $mockParams->shouldReceive('fromPost')->withNoArgs()->once()->andReturn($postData);
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->once()->andReturn($mockParams);

        $response = m::mock(\stdClass::class);
        $response->shouldAllowMockingMethod('isOk')->expects('isOk')->withNoArgs()->andReturn(true);
        $this->sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')->with(m::type(UpdateDto::class))->andReturn($response);

        $this->mockflashMessengerHelper
            ->shouldReceive('addSuccessMessage')
            ->once()
            ->with('generic.updated.success')
            ->andReturnNull();

        $redirect = m::mock();
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->shouldReceive('toRoute')
            ->with('your-account', ['action' => 'edit'], [], false)
            ->once()
            ->andReturn('REDIRECT');

        $this->assertSame('REDIRECT', $this->sut->editAction());
    }

    public function testEditActionForPostWithError(): void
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
            'translateToWelsh' => 'Y',
        ];

        $postData = [
            'main' => [
                'id' => 3,
                'version' => 1,
                'loginId' => 'stevefox',
                'emailAddress' => 'steve@example.com',
                'emailConfirm' => 'steve@example.com',
                'familyName' => 'Fox',
                'forename' => 'Steve',
                'translateToWelsh' => 'Y',
            ]
        ];

        $mockRequest = m::mock(Request::class);
        $mockRequest->expects('isPost')->withNoArgs()->andReturn(true);
        $this->sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($mockRequest);

        $response = m::mock(Response::class);
        $response->expects('isOk')->withNoArgs()->andReturn(true);
        $response->expects('getResult')->withNoArgs()->andReturn($rawEditData);
        $this->sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->with(m::type(ItemDto::class))->andReturn($response);

        $mockFieldSet = m::mock(FieldsetInterface::class);
        $mockElementForename = m::mock(Element::class);
        $mockFieldSet->shouldReceive('get')->with('forename')->once()->andReturn($mockElementForename);
        $mockElementFamilyName = m::mock(Element::class);
        $mockFieldSet->shouldReceive('get')->with('familyName')->once()->andReturn($mockElementFamilyName);

        $mockForm = m::mock(\Common\Form\Form::class);
        $mockForm->shouldReceive('setData')->twice()->with($postData)->andReturnNull();
        $mockForm->shouldReceive('isValid')->withNoArgs()->once()->andReturn(true);
        $mockForm->shouldReceive('getData')->withNoArgs()->once()->andReturn($postData);
        $mockForm->shouldReceive('get')->with('main')->andReturn($mockFieldSet)->once();

        $this->mockformHelper
            ->shouldReceive('createFormWithRequest')
            ->with('MyDetails', $mockRequest)
            ->once()
            ->andReturn($mockForm);
        $this->mockformHelper
            ->shouldReceive('lockElement')
            ->with($mockElementForename, 'name-change.locked.tooltip.message')
            ->once()
            ->andReturnNull();
        $this->mockformHelper
            ->shouldReceive('lockElement')
            ->with($mockElementFamilyName, 'name-change.locked.tooltip.message')
            ->once()
            ->andReturnNull();

        $this->sut->shouldReceive('isButtonPressed')->with('cancel')->once()->andReturn(false);

        $this->mockflashMessengerHelper
            ->shouldReceive('addErrorMessage')
            ->once()
            ->with('unknown-error')
            ->andReturnNull();

        $mockParams = m::mock(Params::class);
        $mockParams->shouldReceive('fromPost')->withNoArgs()->once()->andReturn($postData);
        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()->once()->andReturn($mockParams);

        $response = m::mock(\stdClass::class);
        $response->shouldAllowMockingMethod('isOk')->expects('isOk')->withNoArgs()->andReturn(false);

        $this->sut->shouldAllowMockingMethod('handleCommand')->expects('handleCommand')->with(m::type(UpdateDto::class))->andReturn($response);

        $this->mockscriptFactory
            ->shouldReceive('loadFile')
            ->with('my-details')
            ->once()
            ->andReturnNull();

        $view = $this->sut->editAction();

        $this->assertInstanceOf(Form::class, $view->getVariable('form'));
    }

    public function testEditActionForPostWithCancel(): void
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
            'translateToWelsh' => 'Y',
        ];

        $responseData = [
            'main' => [
                'id' => 3,
                'version' => 1,
                'loginId' => 'stevefox',
                'emailAddress' => 'steve@example.com',
                'emailConfirm' => 'steve@example.com',
                'familyName' => 'Fox',
                'forename' => 'Steve',
                'translateToWelsh' => 'Y',
            ]
        ];

        $mockRequest = m::mock(Request::class);
        $mockRequest->expects('isPost')->withNoArgs()->andReturn(true);
        $this->sut->shouldReceive('getRequest')->withNoArgs()->twice()->andReturn($mockRequest);

        $response = m::mock(Response::class);
        $response->expects('isOk')->withNoArgs()->andReturn(true);
        $response->expects('getResult')->withNoArgs()->andReturn($rawEditData);
        $this->sut->shouldAllowMockingMethod('handleQuery')->expects('handleQuery')->with(m::type(ItemDto::class))->andReturn($response);

        $mockForm = m::mock(Form::class);
        $mockForm->shouldReceive('setData')->once()->with($responseData)->andReturnNull();

        $this->mockformHelper
            ->shouldReceive('createFormWithRequest')
            ->with('MyDetails', $mockRequest)
            ->once()
            ->andReturn($mockForm);

        $this->sut->shouldReceive('isButtonPressed')->with('cancel')->once()->andReturn(true);

        $redirect = m::mock();
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->shouldReceive('toRoute')
            ->with('your-account', ['action' => 'edit'], [], false)
            ->once()
            ->andReturn('REDIRECT');

        $this->assertSame('REDIRECT', $this->sut->editAction());
    }
}
