<?php

declare(strict_types=1);

/**
 * External Controller Trait Test
 *
 * @author Nick Payne <nick.payne@valtech.co.uk>
 */

namespace OlcsTest\Controller\Lva\Traits;

use OlcsTest\Bootstrap;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\Service\Cqrs\Response;
use OlcsTest\Controller\Lva\Traits\Stubs\ExternalControllerTraitStub;

/**
 * External Controller Trait Test
 *
 * @author Nick Payne <nick.payne@valtech.co.uk>
 */
final class ExternalControllerTraitTest extends MockeryTestCase
{
    private ExternalControllerTraitStub&m\MockInterface $sut;

    #[\Override]
    protected function setUp(): void
    {
        $this->sut = m::mock(\OlcsTest\Controller\Lva\Traits\Stubs\ExternalControllerTraitStub::class)
            ->makePartial();
    }

    public function testRenderWithViewModelReturnsViewModel(): void
    {
        $this->sut->shouldAllowMockingMethod('attachCurrentMessages')->expects('attachCurrentMessages')->withNoArgs()->andReturnNull();

        $view = new \Laminas\View\Model\ViewModel();

        $this->assertSame(
            $view,
            $this->sut->callRender($view)
        );
    }

    public function testRenderWithNormalRequest(): void
    {
        $this->sut->shouldAllowMockingMethod('attachCurrentMessages')->expects('attachCurrentMessages')->withNoArgs()->andReturnNull()
            ->shouldReceive('getRequest')->withNoArgs()->once()
            ->andReturn(
                m::mock()
                ->expects('isXmlHttpRequest')->withNoArgs()
                ->andReturn(false)
                ->getMock()
            )
            ->getMock()->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')
            ->andReturn(
                m::mock(Response::class)
                ->shouldReceive('getResult')->withNoArgs()
                ->andReturn(
                    [
                        'inForceDate' => '01/01/2015',
                        'expiryDate' => '01/01/2016',
                        'status' => ['id' => 'lsts_valid'],
                        'licNo' => 'OB1'
                    ]
                )
                ->once()
                ->getMock()
            )
            ->once()
            ->getMock()->shouldAllowMockingMethod('getLicenceId')->shouldReceive('getLicenceId')->withNoArgs()
            ->andReturn(1)
            ->once()
            ->getMock();

        $view = $this->sut->callRender('my-page');

        $this->assertSame('layout/layout', $view->getTemplate());
        $this->assertTrue($view->terminate());

        $this->assertSame(1, $view->count());

        $children = $view->getChildren();

        $this->assertSame(
            [
                'title' => 'lva.section.title.my-page',
                'form' => null,
                'startDate' => '01/01/2015',
                'renewalDate' => '01/01/2016',
                'status' => 'lsts_valid',
                'licNo' => 'OB1',
                'lva' => 'licence'
            ],
            (array)$children[0]->getVariables()
        );
    }

    public function testRenderWithXmlHttpRequest(): void
    {
        $this->sut->shouldAllowMockingMethod('attachCurrentMessages')->expects('attachCurrentMessages')->withNoArgs()->andReturnNull()
            ->shouldReceive('getRequest')->withNoArgs()->once()
            ->andReturn(
                m::mock()
                ->expects('isXmlHttpRequest')->withNoArgs()
                ->andReturn(true)
                ->getMock()
            )
            ->getMock()->shouldAllowMockingMethod('handleQuery')->shouldReceive('handleQuery')
            ->andReturn(
                m::mock(Response::class)
                    ->shouldReceive('getResult')->withNoArgs()
                    ->andReturn(
                        [
                            'inForceDate' => '01/01/2015',
                            'expiryDate' => '01/01/2016',
                            'status' => ['id' => 'lsts_valid'],
                            'licNo' => 'OB1'
                        ]
                    )
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock()->shouldAllowMockingMethod('getLicenceId')->shouldReceive('getLicenceId')->withNoArgs()
            ->andReturn(1)
            ->once()
            ->getMock();

        $view = $this->sut->callRender('my-page');

        $this->assertSame('layout/ajax', $view->getTemplate());
        $this->assertTrue($view->terminate());
    }
}
