<?php

declare(strict_types=1);

namespace AdminTest\Controller;

use Admin\Controller\EditableTranslationsController;
use Common\Service\Cqrs\Response as CqrsResponse;
use Common\Service\Helper\FlashMessengerHelperService;
use Laminas\Http\Request;
use PHPUnit\Framework\TestCase;

final class EditableTranslationsControllerTest extends TestCase
{
    public function testNestedSaveErrorsAreShown(): void
    {
        $messages = ['messages' => ['description' => ['stringLengthTooLong' => 'Description is too long']]];

        $flash = $this->createMock(FlashMessengerHelperService::class);
        $flash->expects(self::once())->method('addErrorMessages')->with($messages)->willReturn(1);
        $flash->expects(self::never())->method('addErrorMessage');

        $this->saveWithApiError($messages, $flash);
    }

    public function testSaveErrorFallsBackToGenericMessage(): void
    {
        $flash = $this->createMock(FlashMessengerHelperService::class);
        $flash->method('addErrorMessages')->willReturn(0);
        $flash->expects(self::once())->method('addErrorMessage')->with('Error saving translations');

        $this->saveWithApiError([], $flash);
    }

    private function saveWithApiError(array $result, FlashMessengerHelperService $flash): void
    {
        $request = new Request();
        $request->setMethod('POST');

        $response = $this->createStub(CqrsResponse::class);
        $response->method('isOk')->willReturn(false);
        $response->method('getResult')->willReturn($result);

        // handleCommand is a controller plugin reached through __call, so a subclass stands in for it
        $controller = new class ($request, $response, $flash) extends EditableTranslationsController {
            public function __construct(Request $request, private CqrsResponse $apiResponse, FlashMessengerHelperService $flash)
            {
                $this->request = $request;
                $this->flashMessengerHelperService = $flash;
            }

            public function handleCommand($command)
            {
                return $this->apiResponse;
            }

            protected function setupAddEditForm($addEdit)
            {
                // stop once the error has been flashed, the form isn't what's under test
                throw new \RuntimeException('form reached');
            }
        };

        $this->expectExceptionMessage('form reached');
        $controller->editkeyAction();
    }
}
