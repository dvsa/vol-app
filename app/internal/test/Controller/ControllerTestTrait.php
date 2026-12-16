<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Controller;

use Mockery as m;
use Common\Service\Cqrs\Response;

/**
 * Helper functions for testing controllers
 *
 * @author Nick Payne <nick.payne@valtech.co.uk>
 */
trait ControllerTestTrait
{
    protected $sut;
    protected $request;
    protected $form;
    protected $view;
    protected $formHelper;
    protected $services = [];

    protected function mockController(mixed $className, array $constructorParams = []): void
    {
        $this->request = m::mock(\Laminas\Http\Request::class)->makePartial();

        // If constructor params are provided, pass them to the mock, otherwise mock without them
        if (!empty($constructorParams)) {
            $this->sut = m::mock($className, $constructorParams)
                ->makePartial()
                ->shouldAllowMockingProtectedMethods();
        } else {
            $this->sut = m::mock($className)
                ->makePartial()
                ->shouldAllowMockingProtectedMethods();
        }

        $this->sut
            ->shouldReceive('getRequest')->withNoArgs()
            ->andReturn($this->request);
    }

    protected function mockRender(): m\MockInterface
    {
        $this->sut->shouldReceive('render')
            ->once()
            ->andReturnUsing(
                function ($view, $form = null) {

                    /**
                     * assign the view variable so we can interrogate it later
                     */
                    $this->view = $view;

                    /*
                     * but also return it, since that's a closer simulation
                     * of what 'render' would normally do
                     */

                    return $this->view;
                }
            );

        return $this->sut;
    }

    protected function setPost(array $data = []): void
    {
        $this->request
            ->expects('isPost')->withNoArgs()
            ->andReturn(true)
            ->shouldReceive('getPost')->withNoArgs()->once()
            ->andReturn($data);
    }

    protected function shouldRemoveElements(mixed $form, mixed $elements): void
    {
        $helper = $this->mockFormHelper;
        foreach ($elements as $e) {
            $helper->shouldReceive('remove')
                ->with($form, $e)
                ->andReturn($helper);
        }
    }

    protected function createMockForm(mixed $formName): \Mockery\LegacyMockInterface
    {
        $mockForm = m::mock(\Common\Form\Form::class);

        $formHelper = $this->getMockFormHelper();

        $formHelper
            ->shouldReceive('createForm')
            ->with($formName)
            ->andReturn($mockForm)
            ->shouldReceive('createFormWithRequest')
            ->with($formName, $this->request)
            ->andReturn($mockForm);

        return $mockForm;
    }

    protected function getMockFormHelper(): m\MockInterface
    {
        if ($this->formHelper === null) {
            $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);
            $this->setService('Helper\Form', $this->formHelper);
        }
        return $this->formHelper;
    }

    /**
     * @param string $class expected Command class name
     * @param array $result to be returned by $response->getResult()
     * @param boolean $ok to be returned by $response->isOk()
     * @param int $times call count
     */
    protected function expectCommand(mixed $class, array $expectedDtoData, array $result, bool $ok = true, int $times = 1): void
    {
        $this->mockCommandOrQueryCall('handleCommand', $class, $expectedDtoData, $result, $ok, $times);
    }

    /**
     * @param string $class expected Query class name
     * @param array $result to be returned by $response->getResult()
     * @param boolean $ok to be returned by $response->isOk()
     * @param int $times call count
     */
    protected function expectQuery(mixed $class, array $expectedDtoData, array $result, bool $ok = true, int $times = 1): void
    {
        $this->mockCommandOrQueryCall('handleQuery', $class, $expectedDtoData, $result, $ok, $times);
    }

    /**
     * @param string $method controller/plugin method to mock 'handleQuery'|'handleCommand'
     * @param string $class expected Query/Command class name
     * @param array $result to be returned by $response->getResult()
     * @param boolean $ok to be returned by $response->isOk()
     * @param int $times call count
     */
    private function mockCommandOrQueryCall(
        mixed $method,
        mixed $class,
        array $expectedDtoData,
        array $result,
        bool $ok = true,
        int $times = 1
    ): void {
        $response = m::mock(Response::class)
            ->shouldReceive('isOk')->withNoArgs()
            ->andReturn($ok)
            ->shouldReceive('getResult')->withNoArgs()
            ->andReturn($result)
            ->getMock();

        $this->sut
            ->shouldAllowMockingMethod($method)->shouldReceive($method)
            ->with(
                m::on(
                    function ($cmd) use ($expectedDtoData, $class) {
                        $matched = (
                            is_a($cmd, $class)
                            &&
                            $cmd->getArrayCopy() == $expectedDtoData
                        );
                        return $matched;
                    }
                )
            )
            ->times($times)
            ->andReturn($response);
    }
}
