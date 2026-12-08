<?php

/**
 * Created by PhpStorm.
 * User: parthvyas
 * Date: 05/11/2018
 * Time: 11:19
 */

declare(strict_types=1);

namespace CommonTest\Common\Controller\Traits;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use CommonTest\Common\Controller\Traits\Stubs\MethodToggleTraitStub;

final class MethodToggleTraitTest extends MockeryTestCase
{
    private MethodToggleTraitStub&m\MockInterface $sut;

    #[\Override]
    protected function setUp(): void
    {
        $this->sut = m::mock(MethodToggleTraitStub::class)
            ->makePartial();
    }

    public function testTogglableMethodWhenToggleOn(): void
    {
        $this->sut->shouldAllowMockingMethod('featuresEnabledForMethod')->expects('featuresEnabledForMethod')
            ->with(['default' => 'some-feature-toggle'], 'someMethod')->andReturn(true);
        $this->sut->togglableMethod($this->sut, 'someMethod');

        $this->assertSame('method was called', $this->sut->someMethodString);
    }

    public function testTogglableMethodWhenToggleOff(): void
    {
        $this->sut->shouldAllowMockingMethod('featuresEnabledForMethod')->expects('featuresEnabledForMethod')
            ->with(['default' => 'some-feature-toggle'], 'someMethod')->andReturn(false);
        $this->sut->togglableMethod($this->sut, 'someMethod');

        $this->assertSame('method was not called', $this->sut->someMethodString);
    }
}
