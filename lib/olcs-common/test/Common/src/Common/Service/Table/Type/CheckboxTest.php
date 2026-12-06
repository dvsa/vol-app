<?php

/**
 * Checkbox Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */

declare(strict_types=1);

namespace CommonTest\Service\Table\Type;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\Service\Table\Type\Checkbox;

/**
 * Checkbox Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class CheckboxTest extends MockeryTestCase
{
    protected $sut;

    protected $table;

    /**
     * Set up
     */
    #[\Override]
    protected function setUp(): void
    {
        $this->table = m::mock(\Common\Service\Table\TableBuilder::class);
        $this->sut = new Checkbox($this->table);
    }

    /**
     * Test render with disabled attribute
     */
    #[\PHPUnit\Framework\Attributes\Group('checkboxTest')]
    public function testRenderWithDisabledAttribute(): void
    {
        $fieldset = 'table';
        $data = [
            'id' => 7
        ];
        $column = [
            'disableIfRowIsDisabled' => true
        ];

        $this->table
            ->expects('getFieldset')->withNoArgs()
            ->andReturn($fieldset)
            ->shouldReceive('isRowDisabled')
            ->with($data)->once()
            ->andReturn(true);

        $response = $this->sut->render($data, $column);

        $this->assertEquals(
            '<input type="checkbox" name="table[id][]" value="7" disabled="disabled" id="table[id][7]" />',
            $response
        );
    }

    /**
     * Test render
     */
    #[\PHPUnit\Framework\Attributes\Group('checkboxTest')]
    public function testRender(): void
    {
        $fieldset = 'table';
        $data = [
            'id' => 7
        ];
        $column = [];

        $this->table->expects('getFieldset')->withNoArgs()
            ->andReturn($fieldset);

        $response = $this->sut->render($data, $column);

        $this->assertEquals(
            '<input type="checkbox" name="table[id][]" value="7" id="table[id][7]" />',
            $response
        );
    }

    /**
     * Test render
     */
    #[\PHPUnit\Framework\Attributes\Group('checkboxTest')]
    public function testRenderWithAttributes(): void
    {
        $fieldset = 'table';
        $data = [
            'id' => 7,
            'action' => 'foo'
        ];
        $column = [
            'data-attributes' => [
                'action'
            ]
        ];

        $this->table->expects('getFieldset')->withNoArgs()
            ->andReturn($fieldset);

        $response = $this->sut->render($data, $column);

        $this->assertEquals(
            '<input type="checkbox" name="table[id][]" value="7" data-action="foo" id="table[id][7]" />',
            $response
        );
    }
}
