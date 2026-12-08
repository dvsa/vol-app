<?php

declare(strict_types=1);

namespace OlcsTest\Controller\Traits;

use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery as m;
use OlcsTest\Controller\Traits\Stub\FeesActionTraitStub;

#[\PHPUnit\Framework\Attributes\CoversTrait(\Olcs\Controller\Traits\FeesActionTrait::class)]
final class FeesActionTraitTest extends MockeryTestCase
{
    /** @var FeesActionTraitStub | m\MockInterface */
    private $sut;

    /** @var \Laminas\Form\FormInterface | m\MockInterface  */
    private $mockForm;
    /** @var \Laminas\Http\Request | m\MockInterface  */
    private $mockReq;

    /** @var \Common\Service\Helper\FormHelperService | m\MockInterface  */
    private $mockFormHlpr;

    #[\Override]
    public function setUp(): void
    {
        $this->mockForm = m::mock(\Laminas\Form\FormInterface::class);
        $this->mockReq = m::mock(\Laminas\Http\Request::class);

        $this->mockFormHlpr = m::mock(\Common\Service\Helper\FormHelperService::class);

        $this->sut = m::mock(FeesActionTraitStub::class, [$this->mockFormHlpr])->makePartial();
        $this->sut
            ->shouldAllowMockingMethod('getRequest')->expects('getRequest')->withNoArgs()->andReturn($this->mockReq);
    }

    public function testGetFeeFilterForm(): void
    {
        $filters = ['unit_filters'];

        $this->mockForm->shouldReceive('setData')->with(['unit_filters'])->once($filters)->andReturnNull();

        /** @var \Common\Service\Helper\FormHelperService $mockFormHlpr */
        $this->mockFormHlpr
            ->shouldReceive('createForm')->once()->with('FeeFilter', false)->andReturn($this->mockForm)
            ->shouldReceive('setFormActionFromRequest')->once()->with($this->mockForm, $this->mockReq)->andReturnSelf();

        $this->assertSame($this->mockForm, $this->sut->getFeeFilterForm($filters));
    }
}
