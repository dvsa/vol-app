<?php

declare(strict_types=1);

namespace OlcsTest\Data\Mapper;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Data\Mapper\Pi as Sut;
use Laminas\Form\FormInterface;
use Laminas\Form\ElementInterface;

/**
 * Pi Test
 */
final class PiTest extends MockeryTestCase
{
    public function testMapFromErrors(): void
    {
        $mockForm = m::mock(FormInterface::class);
        $errors = ['field' => 'data', 'messages' => []];

        $this->assertEquals($errors, Sut::mapFromErrors($mockForm, $errors));
    }

    public function testMapFromErrorsDecisionDateBeforeHearing(): void
    {
        $mockForm = m::mock(FormInterface::class);
        $get = m::mock(ElementInterface::class);
        $mockForm->expects('get')->with('fields')->andReturn($get);
        $getMock = m::mock();
        $get->shouldAllowMockingMethod('get')->expects('get')->with('decisionDate')->andReturn($getMock);
        $getMock->shouldReceive('setMessages')
            ->with(['Decision date must be after or the same as the PI hearing date 26/05/2017'])
            ->once()
            ->andReturnNull();

        $errors = ['messages' => ['DECISION_DATE_BEFORE_HEARING_DATE' => '2017-05-26']];
        $this->assertEquals(['messages' => []], Sut::mapFromErrors($mockForm, $errors));
    }
}
