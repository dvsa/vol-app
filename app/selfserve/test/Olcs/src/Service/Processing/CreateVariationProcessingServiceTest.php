<?php

declare(strict_types=1);

namespace OlcsTest\Service\Processing;

use Common\Form\Form;
use Common\Service\Cqrs\Command\CommandService;
use Common\Service\Helper\FormHelperService;
use Dvsa\Olcs\Transfer\Util\Annotation\AnnotationBuilder;
use Dvsa\Olcs\Transfer\Command\CommandContainerInterface;
use Dvsa\Olcs\Transfer\Command\CommandInterface;
use Dvsa\Olcs\Transfer\Command\Licence\CreateVariation;
use Laminas\Form\Element;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Service\Processing\CreateVariationProcessingService;
use Common\Service\Cqrs\Response;

/**
 * Create Variation Processing Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class CreateVariationProcessingServiceTest extends MockeryTestCase
{
    private CreateVariationProcessingService $sut;

    private FormHelperService&m\MockInterface $formHelper;

    private AnnotationBuilder&m\MockInterface $annotationBuilder;

    private CommandService&m\MockInterface $commandService;

    #[\Override]
    public function setUp(): void
    {
        $this->formHelper = m::mock(FormHelperService::class);
        $this->annotationBuilder = m::mock(AnnotationBuilder::class);
        $this->commandService = m::mock(CommandService::class);

        $this->sut = new CreateVariationProcessingService(
            $this->formHelper,
            $this->annotationBuilder,
            $this->commandService
        );
    }

    public function testGetDataFromForm(): void
    {
        $form = m::mock(\Laminas\Form\Form::class);

        $this->assertSame([], $this->sut->getDataFromForm($form));
    }

    public function testCreateVariation(): void
    {
        $licenceId = 123;
        $data = ['licenceType' => 'bar'];

        $result = ['id' => ['application' => 111]];

        $response = m::mock(Response::class);
        $response->expects('isOk')->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('getResult')->withNoArgs()->once()
            ->andReturn($result);

        $commandContainer = m::mock(CommandContainerInterface::class);

        $this->annotationBuilder->shouldReceive('createCommand')
            ->with(m::type(CreateVariation::class))
            ->once()
            ->andReturnUsing(
                function (CommandInterface $command) use ($commandContainer) {
                    $data = $command->getArrayCopy();

                    $this->assertSame(123, $data['id']);
                    $this->assertSame('bar', $data['licenceType']);

                    return $commandContainer;
                }
            );

        $this->commandService->shouldReceive('send')
            ->with($commandContainer)
            ->once()
            ->andReturn($response);

        $this->assertSame(111, $this->sut->createVariation($licenceId, $data));
    }

    public function testGetForm(): void
    {
        // Params
        $mockRequest = m::mock(\Laminas\Http\Request::class);

        // Mocks
        $mockForm = m::mock(Form::class);

        // Expectations
        $this->formHelper->expects('createFormWithRequest')
            ->with('GenericConfirmation', $mockRequest)
            ->andReturn($mockForm);

        $mockRequest->expects('isPost')->withNoArgs()
            ->andReturn(false);

        $mockForm->expects('get')
            ->with('form-actions')
            ->andReturn(
                m::mock(Element::class)
                ->shouldAllowMockingMethod('get')->expects('get')
                ->with('submit')
                ->andReturn(
                    m::mock()
                    ->expects('setLabel')
                    ->with('save.continue.button')
                    ->andReturnNull()
                    ->getMock()
                )->getMock()
            );

        $this->assertSame($mockForm, $this->sut->getForm($mockRequest));
    }

    public function testGetFormWithPost(): void
    {
        // Params
        $mockRequest = m::mock(\Laminas\Http\Request::class);
        $postData = ['foo' => 'bar'];

        // Mocks
        $mockForm = m::mock(Form::class);

        // Expectations
        $this->formHelper->expects('createFormWithRequest')
            ->with('GenericConfirmation', $mockRequest)
            ->andReturn($mockForm);

        $mockRequest->expects('isPost')->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('getPost')->withNoArgs()->once()
            ->andReturn($postData);

        $mockForm->expects('setData')
            ->with($postData)
            ->andReturnNull()
            ->shouldReceive('get')
            ->with('form-actions')->once()
            ->andReturn(
                m::mock(Element::class)
                ->shouldAllowMockingMethod('get')->expects('get')
                ->with('submit')
                ->andReturn(
                    m::mock()
                    ->expects('setLabel')
                    ->with('save.continue.button')
                    ->andReturnNull()
                    ->getMock()
                )->getMock()
            );

        $this->assertSame($mockForm, $this->sut->getForm($mockRequest));
    }
}
