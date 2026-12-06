<?php

declare(strict_types=1);

namespace CommonTest\Service\Table\Type;

use Common\Service\Table\TableBuilder;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\Service\Table\Type\OperatingCentreAction;

/**
 * OperatingCentreActionTest Test
 *
 * @author Mat Evans <mat.evans@valtech.co.uk>
 */
final class OperatingCentreActionTest extends MockeryTestCase
{
    protected $sut;

    protected $table;

    #[\Override]
    protected function setUp(): void
    {
        $this->table = m::mock(TableBuilder::class);
        $this->table->expects('isInternalReadOnly')->withNoArgs()->andReturnFalse();

        $this->sut = new OperatingCentreAction($this->table);
    }

    public function testRenderNoS4(): void
    {
        $this->table->shouldReceive('getFieldset')->with()->once()->andReturn(null);

        $data = ['id' => 1];
        $column = ['action' => 'FOO'];

        $this->assertStringNotContainsString('(Schedule 4/1)', (string) $this->sut->render($data, $column));
    }

    public function testRenderWithS4(): void
    {
        $this->table->shouldReceive('getFieldset')->with()->once()->andReturn(null);

        $data = ['id' => 1, 's4' => 'FOO'];
        $column = ['action' => 'FOO'];

        $this->assertStringContainsString('(Schedule 4/1)', (string) $this->sut->render($data, $column));
    }
}
