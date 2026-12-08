<?php

declare(strict_types=1);

namespace CommonTest\Controller\Lva;

use Common\Controller\Lva\AbstractVariationController;
use Common\FormService\FormServiceManager;
use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\TranslationHelperService;
use CommonTest\Bootstrap;
use Dvsa\Olcs\Utils\Translation\NiTextTranslation;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Service\Processing\CreateVariationProcessingService;
use LmcRbacMvc\Service\AuthorizationService;
use Laminas\Http\Request;

/**
 * Abstract Variation Controller Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class AbstractVariationControllerTest extends MockeryTestCase
{
    public $mockTranslationHelper;
    public $mockProcessingCreateVariation;
    protected $sut;

    #[\Override]
    protected function setUp(): void
    {
        $mockNiTextTranslationUtil = m::mock(NiTextTranslation::class);
        $mockAuthService = m::mock(AuthorizationService::class);
        $this->mockTranslationHelper = m::mock(TranslationHelperService::class);
        $this->mockProcessingCreateVariation = m::mock();
        $mockFlashMessengerHelper = m::mock(FlashMessengerHelperService::class);
        $this->sut = m::mock(AbstractVariationController::class, [
            $mockNiTextTranslationUtil,
            $mockAuthService,
            $this->mockTranslationHelper,
            $this->mockProcessingCreateVariation,
            $mockFlashMessengerHelper
            ])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('indexActionConditionalProvider')]
    public function testIndexAction($conditional): void
    {
        // Mocks
        $this->mockTranslationHelper->expects('translate')->with('markup-licence-changes-confirmation-text')
            ->andReturn('sometext');

        $mockRequest = m::mock(Request::class);
        $mockForm = m::mock(\Laminas\Form\Form::class);

        // Expectations
        $this->sut->expects('getRequest')->withNoArgs()
            ->andReturn($mockRequest)
            ->getMock()->shouldAllowMockingMethod('render')->shouldReceive('render')
            ->with(
                'create-variation-confirmation',
                $mockForm,
                ['sectionText' => 'sometext']
            )->once()
            ->andReturn('RENDER');

        $this->mockProcessingCreateVariation->expects('getForm')
            ->with($mockRequest)
            ->andReturn($mockForm);

        // @NOTE The data provider, provides multiple routes into the same if statement
        // I think this solution is quite elegant, rather than duplicating the test with all of the same expectations
        // I don't think this solution should be used on complicated units of code with multiple nested conditionals etc
        // but for units of code where there is just a single conditional with multiple routes in, I think this fits the
        // bill nicely
        $conditional($mockRequest, $mockForm);

        $this->assertSame('RENDER', $this->sut->indexAction());
    }

    public function testIndexActionWithPost(): void
    {
        $formData = [
            'foo' => 'bar'
        ];

        $mockRequest = m::mock(Request::class);
        $mockForm = m::mock(\Laminas\Form\Form::class);

        // Expectations
        $this->sut->expects('getRequest')->withNoArgs()
            ->andReturn($mockRequest)
            ->getMock()->shouldAllowMockingMethod('params')->shouldReceive('params')
            ->with('licence')->once()
            ->andReturn(123)
            ->getMock()->shouldAllowMockingMethod('params')->shouldReceive('params')
            ->with('redirectRoute')->once()
            ->andReturnNull();

        $mockForm->expects('isValid')->withNoArgs()
            ->andReturn(true);

        $this->mockProcessingCreateVariation->expects('getForm')
            ->with($mockRequest)
            ->andReturn($mockForm)
            ->shouldReceive('getDataFromForm')
            ->with($mockForm)->once()
            ->andReturn($formData)
            ->shouldReceive('createVariation')
            ->with(123, $formData)->once()
            ->andReturn(321);

        $mockRequest->expects('isPost')->withNoArgs()
            ->andReturn(true);

        $redirect = m::mock();
        $this->sut->shouldAllowMockingMethod('redirect')->expects('redirect')->withNoArgs()->andReturn($redirect);
        $redirect->expects('toRouteAjax')
            ->with('lva-variation', ['application' => 321])
            ->andReturn('REDIRECT');

        $this->assertSame('REDIRECT', $this->sut->indexAction());
    }

    /**
     * @return \Iterator<(int | string), array<\Closure>>
     *
     * @psalm-return list{list{\Closure(mixed):void}, list{\Closure(mixed, mixed):void}}
     */
    public static function indexActionConditionalProvider(): \Iterator
    {
        yield [
            static function ($mockRequest) {
                $mockRequest->expects('isPost')->withNoArgs()
                    ->andReturn(false);
            }
        ];
        yield [
            static function ($mockRequest, $mockForm) {
                $mockRequest->expects('isPost')->withNoArgs()
                    ->andReturn(true);
                $mockForm->expects('isValid')->withNoArgs()
                    ->andReturn(false);
            }
        ];
    }
}
