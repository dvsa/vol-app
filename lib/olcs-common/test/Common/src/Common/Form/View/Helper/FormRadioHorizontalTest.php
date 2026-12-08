<?php

declare(strict_types=1);

namespace CommonTest\Form\View\Helper;

use Common\Form\View\Helper\FormRadioHorizontal;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Laminas\Form\ElementInterface;
use Laminas\View\Renderer\RendererInterface;

final class FormRadioHorizontalTest extends TestCase
{
    /**
     * @var FormRadioHorizontal
     */
    protected $sut;

    #[\Override]
    protected function setUp(): void
    {
        $this->sut = new FormRadioHorizontal();
    }

    public function testInvoke(): void
    {
        $returnValue = 'string';
        $mockElement = m::mock(ElementInterface::class);
        $mockView = m::mock(RendererInterface::class);
        $vars = m::mock();
        $mockView->expects('vars')->withNoArgs()->andReturn($vars);
        $vars->expects('getArrayCopy')->with()->andReturn(['VAR' => 'FOO']);
        $mockView->expects('render')
            ->with('partials/form/radio-horizontal', ['VAR' => 'FOO', 'element' => $mockElement])
            ->andReturn($returnValue);

        $this->sut->setView($mockView);

        $this->assertEquals($returnValue, $this->sut->__invoke($mockElement));
    }
}
