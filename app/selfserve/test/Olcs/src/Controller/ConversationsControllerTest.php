<?php

declare(strict_types=1);

namespace OlcsTest\Controller;

use Common\Controller\Plugin\HandleCommand;
use Common\Controller\Plugin\HandleQuery;
use Common\Controller\Plugin\Redirect;
use Common\Form\Form;
use Common\Rbac\User;
use Common\Service\Cqrs\Response;
use Common\Service\Helper\FileUploadHelperService;
use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\FormHelperService;
use Common\Service\Table\TableFactory;
use Dvsa\Olcs\Transfer\Command\Messaging\Conversation\Create as CreateConversationCommand;
use Dvsa\Olcs\Transfer\Command\Messaging\Message\Create as CreateMessageCommand;
use Dvsa\Olcs\Utils\Translation\NiTextTranslation;
use Laminas\Form\Element\Hidden;
use Laminas\Form\Element\Text;
use Laminas\Form\Fieldset;
use Laminas\Http\Request;
use Laminas\Mvc\Controller\Plugin\Params;
use Laminas\Mvc\Controller\Plugin\Url;
use Laminas\Navigation\Navigation;
use Laminas\View\Model\ViewModel;
use LmcRbacMvc\Service\AuthorizationService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Olcs\Controller\ConversationsController as Sut;
use Olcs\Form\Model\Form\Message\Create;
use Olcs\Form\Model\Form\Message\Reply;
use ReflectionClass;

final class ConversationsControllerTest extends TestCase
{
    public FlashMessengerHelperService&m\MockInterface $mockFlashMessengerHelper;
    public TableFactory&m\MockInterface $mockTableFactory;
    public FormHelperService&m\MockInterface $mockFormHelperService;
    public Navigation&m\MockInterface $mockNavigation;
    public Form&m\MockInterface $mockForm;
    public Params&m\MockInterface $mockParams;
    public FileUploadHelperService&m\MockInterface $mockUploadHelper;
    public User&m\MockInterface $mockUser;
    public Fieldset&m\MockInterface $mockFormActions;
    private Sut&m\MockInterface $sut;

    #[\Override]
    public function setUp(): void
    {
        $mockNiTextTranslationUtil = m::mock(NiTextTranslation::class)->makePartial();
        $mockAuthService = m::mock(AuthorizationService::class)->makePartial();
        $this->mockFlashMessengerHelper = m::mock(FlashMessengerHelperService::class)->makePartial();
        $this->mockTableFactory = m::mock(TableFactory::class)->makePartial();
        $this->mockFormHelperService = m::mock(FormHelperService::class)->makePartial();
        $this->mockNavigation = m::mock(Navigation::class);
        $this->mockForm = m::mock(Form::class);
        $this->mockParams = m::mock(Params::class);
        $this->mockUploadHelper = m::mock(FileUploadHelperService::class);
        $this->mockUser = m::mock(User::class);
        $this->mockFormActions = m::mock(Fieldset::class);

        $this->sut = m::mock(Sut::class)
                      ->makePartial()
                      ->shouldAllowMockingProtectedMethods();

        $reflectionClass = new ReflectionClass(Sut::class);
        $this->setMockedProperties($reflectionClass, 'niTextTranslationUtil', $mockNiTextTranslationUtil);
        $this->setMockedProperties($reflectionClass, 'authService', $mockAuthService);
        $this->setMockedProperties($reflectionClass, 'flashMessengerHelper', $this->mockFlashMessengerHelper);
        $this->setMockedProperties($reflectionClass, 'tableFactory', $this->mockTableFactory);
        $this->setMockedProperties($reflectionClass, 'formHelperService', $this->mockFormHelperService);
        $this->setMockedProperties($reflectionClass, 'navigationService', $this->mockNavigation);
        $this->setMockedProperties($reflectionClass, 'uploadHelper', $this->mockUploadHelper);
    }

    public function setMockedProperties(ReflectionClass $reflectionClass, string $property, m\LegacyMockInterface $value): void
    {
        $reflectionProperty = $reflectionClass->getProperty($property);
        $reflectionProperty->setValue($this->sut, $value);
    }

    public function testViewAction(): void
    {
        $this->mockFormHelperService->shouldReceive('createForm')
                                    ->once()
                                    ->with(Reply::class, true, false)
                                    ->andReturn($this->mockForm);

        $this->mockFormHelperService->shouldReceive('setFormActionFromRequest')
                                    ->once()
                                    ->withArgs(
                                        function (Form $form, Request $request) {
                                            $this->assertInstanceOf(Form::class, $form);
                                            return true;
                                        },
                                    )
                                    ->andReturnNull();

        $mockResponse = m::mock(Response::class);
        $mockResponse->expects('isOk')->withNoArgs()
                     ->andReturn(true);
        $mockResponse->expects('getResult')->withNoArgs()
                     ->andReturn(
                         [
                             'extra' => [
                                 'conversation' => [
                                     'subject'  => 'Banana',
                                     'isClosed' => true,
                                 ],
                                 'application'  => [
                                     'id' => 100000,
                                 ],
                                 'licence'      => [
                                     'licNo' => 'OK1234',
                                 ],
                             ],
                         ],
                     );

        $mockHandleQuery = m::mock(HandleQuery::class)
                            ->makePartial();
        $mockHandleQuery->expects('__invoke')
                        ->andReturn($mockResponse);

        $this->mockParams->expects('fromQuery')
                         ->with('page', 1)
                         ->andReturn(1);
        $this->mockParams->expects('fromQuery')
                         ->with('limit', 10)
                         ->andReturn(10);
        $this->mockParams->expects('fromQuery')
                         ->withNoArgs()
                         ->andReturn([]);
        $this->mockParams->shouldReceive('fromRoute')
                         ->with('conversationId')
                         ->andReturn(1);

        $this->mockUser->shouldReceive('getUserData')
                       ->once()
                       ->withNoArgs()
                       ->andReturn(
                           [
                               'organisationUsers' => [
                                   [
                                       'organisation' => [
                                           'isMessagingFileUploadEnabled' => true,
                                       ],
                                   ],
                               ],
                           ],
                       );

        $mockUrl = m::mock(Url::class);
        $mockUrl->shouldReceive('fromRoute')
                ->once()
                ->with('conversations')
                ->andReturnNull();

        $this->sut->shouldAllowMockingMethod('params')->shouldReceive('params')->withNoArgs()
                  ->andReturn($this->mockParams);
        $this->sut->shouldReceive('plugin')
                  ->with('handleQuery')
                  ->once()
                  ->andReturn($mockHandleQuery);
        $this->sut->shouldReceive('plugin')
                  ->with('currentUser')
                  ->andReturn($this->mockUser);
        $this->sut->shouldReceive('plugin')
                  ->with('url')
                  ->once()
                  ->andReturn($mockUrl);

        $table = '<table/>';

        $this->mockTableFactory->expects('buildTable')
                               ->with(
                                   'messages-view',
                                   [],
                                   ['page' => 1, 'limit' => 10, 'conversation' => 1, 'query' => []],
                               )
                               ->andReturn($table);

        $by = m::mock();
        $this->mockNavigation->expects('findBy')->with('id', 'dashboard-messaging')->andReturn($by);
        $by->shouldReceive('setActive')->withNoArgs()
            ->once()
            ->andReturnNull();

        $mockFormElement = m::mock(Hidden::class);
        $mockFormElement->shouldReceive('setValue')
                        ->once()
                        ->andReturnNull();

        $this->mockForm->shouldReceive('get')
                       ->once()
                       ->with('correlationId')
                       ->andReturn($mockFormElement);

        $this->mockFormActions->shouldReceive('get')
                              ->once()
                              ->with('actions')
                              ->andReturn($this->mockFormActions);

        $this->mockFormActions->shouldReceive('remove')
                              ->zeroOrMoreTimes()
                              ->with('guidance')
                              ->andReturnNull();

        $this->mockForm->shouldReceive('get')
                       ->once()
                       ->with('form-actions')
                       ->andReturn($this->mockFormActions);

        $view = $this->sut->viewAction();
        $this->assertInstanceOf(ViewModel::class, $view);
        $this->assertSame($table, $view->getVariable('table'));
    }

    public function testAdd(): void
    {
        $mockUrl = m::mock(Url::class);
        $mockUrl->shouldReceive('fromRoute')
                ->once()
                ->with('conversations')
                ->andReturn('/back/route');

        $this->mockUser->shouldReceive('getUserData')->withNoArgs()
                       ->once()
                       ->andReturn(
                           [
                               'organisationUsers' => [
                                   [
                                       'organisation' => [
                                           'isMessagingFileUploadEnabled' => true,
                                       ],
                                   ],
                               ],
                           ],
                       );
        $this->sut->expects('plugin')
                  ->with('currentUser')
                  ->andReturn($this->mockUser);
        $this->sut->shouldReceive('plugin')
                  ->with('url')
                  ->once()
                  ->andReturn($mockUrl);

        $this->mockFormHelperService->shouldReceive('createForm')
                                    ->once()
                                    ->with(Create::class, true, false)
                                    ->andReturn($this->mockForm);

        $mockFormElement = m::mock(Hidden::class);
        $mockFormElement->shouldReceive('setValue')
                        ->once()
                        ->andReturnNull();
        $mockFormElement->shouldReceive('getAttribute')
                        ->once()
                        ->with('class')
                        ->andReturn('file-upload');
        $mockFormElement->shouldReceive('setAttribute')
                        ->once()
                        ->with('class', 'file-upload last')
                        ->andReturnNull();

        $this->mockForm->shouldReceive('get')
                       ->once()
                       ->with('correlationId')
                       ->andReturn($mockFormElement);

        $this->mockFormActions->shouldReceive('get')
                              ->once()
                              ->with('file')
                              ->andReturn($mockFormElement);

        $this->mockForm->shouldReceive('get')
                       ->once()
                       ->with('form-actions')
                       ->andReturn($this->mockFormActions);

        $this->mockForm->shouldReceive('setData')
                       ->once()
                       ->with([])
                       ->andReturnNull();

        $mockRequest = m::mock(Request::class);
        $mockRequest->shouldReceive('isPost')->withNoArgs()
                    ->once()
                    ->andReturn(true);
        $mockRequest->shouldReceive('getPost')->withNoArgs()
                    ->once()
                    ->andReturn([]);

        $this->sut->shouldReceive('getRequest')->withNoArgs()
                  ->twice()
                  ->andReturn($mockRequest);

        $this->mockForm->shouldReceive('isValid')->withNoArgs()
                       ->once()
                       ->andReturn(false);

        // No count selector is passed: attaching a file is optional, so the min-1 file-count
        // validator must never be engaged (a baked fileCount="0" would otherwise block sending).
        $this->sut->shouldReceive('processFiles')
                  ->once()
                  ->with(
                      $this->mockForm,
                      'form-actions->file',
                      m::on(function (\Closure $listener) {
                          $rf = new \ReflectionFunction($listener);
                          return $rf->getClosureThis() === $this->sut && $rf->getName() === 'processFileUpload';
                      }),
                      m::on(function (\Closure $listener) {
                          $rf = new \ReflectionFunction($listener);
                          return $rf->getClosureThis() === $this->sut && $rf->getName() === 'deleteFile';
                      }),
                      m::on(function (\Closure $listener) {
                          $rf = new \ReflectionFunction($listener);
                          return $rf->getClosureThis() === $this->sut && $rf->getName() === 'getUploadedFiles';
                      }),
                  )
                  ->andReturnNull();

        $view = $this->sut->addAction();
        $this->assertInstanceOf(ViewModel::class, $view);
    }

    /**
     * A failed create must redisplay the form, not re-enter addAction().
     *
     * submitConversation() used to return $this->addAction() on failure. The request is still a
     * POST carrying the same still-valid data, so addAction() went straight back into
     * submitConversation(): mutual recursion with no terminating condition. Every cycle re-ran the
     * uploaded-files query and re-sent the create command, so a single failed submit became an
     * open-ended flood of API calls that kept running after the gateway had already timed out —
     * one request able to saturate a worker and hammer the API indefinitely.
     *
     * The ->once() expectations are the regression assertion. Under the old code handleCommand and
     * processFiles are reached again on the second pass and Mockery fails the test.
     */
    public function testFailedSubmitRedisplaysTheFormWithoutRecursing(): void
    {
        $mockUrl = m::mock(Url::class);
        $mockUrl->shouldReceive('fromRoute')->once()->with('conversations')->andReturn('/back/route');

        $this->mockUser->shouldReceive('getUserData')->withNoArgs()
                       ->once()
                       ->andReturn([
                           'organisationUsers' => [
                               ['organisation' => ['isMessagingFileUploadEnabled' => true]],
                           ],
                       ]);
        $this->sut->expects('plugin')->with('currentUser')->andReturn($this->mockUser);
        $this->sut->shouldReceive('plugin')->with('url')->once()->andReturn($mockUrl);

        $this->mockFormHelperService->shouldReceive('createForm')
                                    ->once()
                                    ->with(Create::class, true, false)
                                    ->andReturn($this->mockForm);

        $mockFormElement = m::mock(Hidden::class);
        $mockFormElement->shouldReceive('setValue')
                        ->once()
                        ->with(m::on(static fn($v): bool => is_string($v) && preg_match('/^[0-9a-f]{40}$/', $v) === 1))
                        ->andReturnNull();
        $mockFormElement->shouldReceive('getAttribute')->once()->with('class')->andReturn('file-upload');
        $mockFormElement->shouldReceive('setAttribute')->once()->with('class', 'file-upload last')->andReturnNull();

        $this->mockForm->shouldReceive('get')->once()->with('correlationId')->andReturn($mockFormElement);
        $this->mockFormActions->shouldReceive('get')->once()->with('file')->andReturn($mockFormElement);
        $this->mockForm->shouldReceive('get')->once()->with('form-actions')->andReturn($this->mockFormActions);
        $this->mockForm->shouldReceive('setData')->once()->with([])->andReturnNull();

        $mockRequest = m::mock(Request::class);
        $mockRequest->shouldReceive('isPost')->once()->withNoArgs()->andReturn(true);
        $mockRequest->shouldReceive('getPost')->once()->withNoArgs()->andReturn([]);
        $this->sut->shouldReceive('getRequest')->twice()->withNoArgs()->andReturn($mockRequest);

        // Valid, so the controller proceeds to submitConversation() rather than falling through.
        $this->mockForm->shouldReceive('isValid')->once()->withNoArgs()->andReturn(true);

        $this->sut->shouldReceive('processFiles')
                  ->once()
                  ->with(
                      $this->mockForm,
                      'form-actions->file',
                      m::on(function (\Closure $listener) {
                          $rf = new \ReflectionFunction($listener);
                          return $rf->getClosureThis() === $this->sut && $rf->getName() === 'processFileUpload';
                      }),
                      m::on(function (\Closure $listener) {
                          $rf = new \ReflectionFunction($listener);
                          return $rf->getClosureThis() === $this->sut && $rf->getName() === 'deleteFile';
                      }),
                      m::on(function (\Closure $listener) {
                          $rf = new \ReflectionFunction($listener);
                          return $rf->getClosureThis() === $this->sut && $rf->getName() === 'getUploadedFiles';
                      }),
                  )
                  ->andReturn(false);

        // mapFormDataToCommand() is private, so it runs for real; give it a form payload it can map.
        $this->mockForm->shouldReceive('getData')
                       ->once()
                       ->withNoArgs()
                       ->andReturn([
                           'correlationId' => 'abc123',
                           'form-actions'  => [
                               'inputs' => [
                                   'messageSubject' => 'Application query',
                                   'messageContent' => 'hello',
                                   'appOrLicNo'     => 'L710',
                               ],
                           ],
                       ]);

        $mockResponse = m::mock(Response::class);
        $mockResponse->shouldReceive('isOk')->once()->withNoArgs()->andReturn(false);
        // Asserts the mapped command, not merely that something was dispatched — which
        // incidentally covers the private mapFormDataToCommand(). 'L710' is a licence
        // prefix, so it must map to licence 710 and leave application unset.
        $this->sut->shouldAllowMockingMethod('handleCommand')->shouldReceive('handleCommand')
                  ->once()
                  ->with(m::on(static function (CreateConversationCommand $command): bool {
                      return $command instanceof CreateConversationCommand
                          && $command->getMessageSubject() === 'Application query'
                          && $command->getMessageContent() === 'hello'
                          && $command->getCorrelationId() === 'abc123'
                          && $command->getLicence() === '710'
                          && $command->getApplication() === null;
                  }))
                  ->andReturn($mockResponse);

        $this->mockFlashMessengerHelper->shouldReceive('addErrorMessage')
                                       ->once()
                                       ->with('There was an server error when submitting your conversation; please try later')
                                       ->andReturnNull();

        $view = $this->sut->addAction();

        $this->assertInstanceOf(ViewModel::class, $view);
        $this->assertSame('messages-new', $view->getTemplate());
    }

    public function testReply(): void
    {
        $mockRequest = m::mock(Request::class);
        $mockRequest->shouldReceive('isPost')->withNoArgs()
                    ->once()
                    ->andReturn(true);
        $mockRequest->shouldReceive('getPost')
                    ->once()
                    ->withNoArgs()
                    ->andReturn([]);
        $mockRequest->shouldReceive('getPost')
                    ->with('correlationId')
                    ->once()
                    ->andReturn('123');

        $this->mockForm->shouldReceive('setData')
                       ->once()
                       ->with([])
                       ->andReturnNull();

        $this->mockParams->shouldReceive('fromPost')
                         ->once()
                         ->with('action')
                         ->andReturn('reply');
        $this->mockParams->shouldReceive('fromRoute')
                         ->once()
                         ->with('conversation')
                         ->andReturn('1');
        $this->mockParams->shouldReceive('fromRoute')
                         ->once()
                         ->withNoArgs()
                         ->andReturn(['a' => 'b']);

        $this->sut->shouldReceive('getRequest')->withNoArgs()
                  ->times(5)
                  ->andReturn($mockRequest);

        $mockCommandReturn = m::mock(Response::class);
        $mockCommandReturn->shouldReceive('isOk')->withNoArgs()
                          ->once()
                          ->andReturn(true);

        $mockCommandHandler = m::mock(HandleCommand::class);
        $mockCommandHandler->shouldReceive('__invoke')
                           ->once()
                           ->withArgs(function (CreateMessageCommand $command) {
                               $this->assertInstanceOf(CreateMessageCommand::class, $command);

                               return true;
                           })
                           ->andReturn($mockCommandReturn);

        $this->sut->expects('plugin')
                  ->with('handleCommand')
                  ->andReturn($mockCommandHandler);

        $mockFormElement = m::mock(Text::class);
        $mockFormElement->shouldReceive('setValue')
                        ->once()
                        ->with('1')
                        ->andReturnNull();
        $mockFormElement->shouldReceive('getValue')->withNoArgs()
                        ->once()
                        ->andReturn('abc');

        $this->mockForm->shouldReceive('get')
                       ->once()
                       ->with('id')
                       ->andReturn($mockFormElement);

        $this->mockFormActions->shouldReceive('get')
                              ->once()
                              ->with('reply')
                              ->andReturn($mockFormElement);
        $this->mockFormActions->shouldReceive('remove')
                              ->once()
                              ->with('guidance')
                              ->andReturnNull();
        $this->mockForm->shouldReceive('get')
                       ->once()
                       ->with('form-actions')
                       ->andReturn($this->mockFormActions);

        $this->mockFormActions->expects('get')
                              ->with('inputs')
                              ->andReturn($this->mockFormActions);

        $this->mockForm->shouldReceive('isValid')
                       ->once()
                       ->with()
                       ->andReturn(true);

        $this->mockFlashMessengerHelper->shouldReceive('addSuccessMessage')
                                       ->once()
                                       ->with('Reply submitted successfully')
                                       ->andReturnNull();

        $mockViewModel = m::mock(ViewModel::class);
        $mockViewModel->shouldReceive('getVariable')
                      ->once()
                      ->with('table')
                      ->andReturn('<table/>');

        $mockRedirect = m::mock(Redirect::class);
        $mockRedirect->shouldReceive('toRoute')
                     ->once()
                     ->with('conversations/view', ['a' => 'b'])
                     ->andReturn($mockViewModel);

        $this->mockUploadHelper
            ->shouldReceive('setForm')
            ->once()
            ->andReturn($this->mockUploadHelper);

        $this->mockUploadHelper
            ->shouldReceive('setSelector')->with('form-actions->file')
            ->once()
            ->andReturn($this->mockUploadHelper);

        $this->mockUploadHelper
            ->shouldReceive('setUploadCallback')
            ->once()
            ->andReturn($this->mockUploadHelper);

        $this->mockUploadHelper
            ->shouldReceive('setDeleteCallback')
            ->once()
            ->andReturn($this->mockUploadHelper);

        $this->mockUploadHelper
            ->shouldReceive('setLoadCallback')
            ->once()
            ->andReturn($this->mockUploadHelper);

        $this->mockUploadHelper
            ->shouldReceive('setRequest')
            ->once()
            ->andReturn($this->mockUploadHelper);

        // No count selector is passed (file attachment is optional), so setCountSelector is never called.
        $this->mockUploadHelper
            ->shouldReceive('setCountSelector')
            ->never();

        $this->mockUploadHelper
            ->shouldReceive('process')->withNoArgs()
            ->once()
            ->andReturn(false);

        $this->sut->shouldReceive('plugin')
                  ->once()
                  ->with('redirect')
                  ->andReturn($mockRedirect);

        $this->mockUser->shouldReceive('getUserData')->withNoArgs()
                       ->once()
                       ->andReturn(
                           [
                               'organisationUsers' => [
                                   [
                                       'organisation' => [
                                           'isMessagingFileUploadEnabled' => true,
                                       ],
                                   ],
                               ],
                           ],
                       );

        $this->testViewAction();
    }
}
