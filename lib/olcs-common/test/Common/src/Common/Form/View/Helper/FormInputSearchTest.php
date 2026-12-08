<?php

declare(strict_types=1);

namespace CommonTest\Form\View\Helper;

use Common\Form\View\Helper\FormInputSearch;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Laminas\Form\ElementInterface;
use Laminas\View\Renderer\RendererInterface;

final class FormInputSearchTest extends TestCase
{
    /**
     * @var FormInputSearch
     */
    protected $sut;

    #[\Override]
    protected function setUp(): void
    {
        $this->sut = new FormInputSearch();
    }

    public function testInvoke(): void
    {
        $returnedValue = 'string';

        $mockElement = m::mock(ElementInterface::class);
        $mockView = m::mock(RendererInterface::class);
        $vars = m::mock();
        $mockView->expects('vars')->withNoArgs()->andReturn($vars);
        $vars->expects('getArrayCopy')->withNoArgs()->andReturn(['VAR' => 'FOO']);
        $mockView->expects('render')
            ->with('partials/form/input-search', ['VAR' => 'FOO', 'fieldsetElement' => $mockElement])
            ->andReturn($returnedValue);

        $this->sut->setView($mockView);

        $this->assertEquals($returnedValue, $this->sut->__invoke($mockElement));
    }
}
