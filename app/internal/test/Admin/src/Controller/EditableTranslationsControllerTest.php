<?php

declare(strict_types=1);

namespace AdminTest\Controller;

use Admin\Controller\EditableTranslationsController;
use Common\Service\Cqrs\Response as CqrsResponse;
use Common\Service\Helper\FlashMessengerHelperService;
use Dvsa\Olcs\Transfer\Query\TranslationKey\GetList;
use Laminas\Http\Request;
use Laminas\Mvc\Controller\Plugin\Params;
use Laminas\Mvc\Controller\Plugin\Url;
use Laminas\View\Model\JsonModel;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

final class EditableTranslationsControllerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function testSearchResultsCarryTheLinkToTheirDetailsPage(): void
    {
        $response = $this->createStub(CqrsResponse::class);
        $response->method('getResult')->willReturn([
            'count' => 1,
            'results' => [['id' => 40, 'translationKey' => 'markup-privacy-notice']],
        ]);

        $params = m::mock(Params::class);
        $params->expects('fromQuery')->with('translationSearch')->andReturn('privacy');
        $params->expects('fromQuery')->with('includeText')->andReturnNull();

        $url = m::mock(Url::class);
        $url->expects('fromRoute')
            ->with('admin-dashboard/admin-editable-translations', ['action' => 'details', 'id' => 40])
            ->andReturn('/admin/editable-translations/details/40');

        $controller = m::mock(EditableTranslationsController::class)->makePartial();
        $controller->shouldAllowMockingMethod('params')->shouldReceive('params')->twice()->withNoArgs()->andReturn($params);
        $controller->shouldAllowMockingMethod('url')->shouldReceive('url')->once()->withNoArgs()->andReturn($url);
        $controller->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')
            ->with(m::on(static fn(GetList $query): bool => $query->getTranslationSearch() === 'privacy' && $query->getFormat() === 'text'))
            ->once()
            ->andReturn($response);

        $view = $controller->xhrsearchAction();

        self::assertInstanceOf(JsonModel::class, $view);
        self::assertSame(
            [['id' => 40, 'translationKey' => 'markup-privacy-notice', 'detailsUrl' => '/admin/editable-translations/details/40']],
            $view->getVariable('results')
        );
    }

    public function testClientErrorShowsNestedMessagesFromTheApi(): void
    {
        $result = ['messages' => ['description' => ['stringLengthTooLong' => 'Description is too long']]];

        $flash = $this->createMock(FlashMessengerHelperService::class);
        $flash->expects(self::once())->method('addErrorMessages')->with($result)->willReturn(1);
        $flash->expects(self::never())->method('addErrorMessage');

        $this->saveWithApiError($result, 400, $flash);
    }

    public function testClientErrorWithNoMessagesShowsGenericSaveError(): void
    {
        $flash = $this->createMock(FlashMessengerHelperService::class);
        $flash->expects(self::once())->method('addErrorMessages')->with([])->willReturn(0);
        $flash->expects(self::once())->method('addErrorMessage')->with('Error saving translations');

        $this->saveWithApiError([], 400, $flash);
    }

    public function testServerErrorShowsUnknownErrorAndDoesNotFlattenTheBody(): void
    {
        $flash = $this->createMock(FlashMessengerHelperService::class);
        $flash->expects(self::never())->method('addErrorMessages');
        $flash->expects(self::once())->method('addErrorMessage')->with('unknown-error');

        $this->saveWithApiError(['trace' => 'SQLSTATE[HY000] something internal'], 500, $flash);
    }

    private function saveWithApiError(array $result, int $status, FlashMessengerHelperService $flash): void
    {
        $request = new Request();
        $request->setMethod('POST');

        $response = $this->createStub(CqrsResponse::class);
        $response->method('isOk')->willReturn(false);
        $response->method('isClientError')->willReturn($status < 500);
        $response->method('isServerError')->willReturn($status >= 500);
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
