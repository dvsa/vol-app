<?php

/**
 * Psv Vehicles Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

declare(strict_types=1);

namespace CommonTest\Data\Mapper\Lva;

use Common\Data\Mapper\Lva\PsvVehicles;
use Common\Service\Helper\FlashMessengerHelperService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\Form\Form;

/**
 * Psv Vehicles Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class PsvVehiclesTest extends MockeryTestCase
{
    public function testMapFromResult(): void
    {
        $data = [
            'version' => 1,
            'hasEnteredReg' => 'Y',
            'organisation' => [
                'confirmShareVehicleInfo' => 'Y'
            ]
        ];

        $expected = [
            'data' => [
                'version' => 1,
                'hasEnteredReg' => 'Y'
            ],
            'shareInfo' => [
                'shareInfo' => 'Y'
            ]
        ];

        $this->assertSame($expected, PsvVehicles::mapFromResult($data));
    }

    public function testMapFromResultPreservesUnansweredAndNoAnswers(): void
    {
        foreach ([null, 'N'] as $answer) {
            $result = PsvVehicles::mapFromResult([
                'version' => 1,
                'hasEnteredReg' => $answer,
            ]);

            $this->assertSame($answer, $result['data']['hasEnteredReg']);
        }
    }

    public function testMapFromResultDefaultsMissingLicenceAnswerToYes(): void
    {
        $result = PsvVehicles::mapFromResult(['version' => 1]);

        $this->assertSame('Y', $result['data']['hasEnteredReg']);
    }

    public function testMapFormErrors(): void
    {
        $form = m::mock(Form::class);
        $fm = m::mock(FlashMessengerHelperService::class);
        $messages = [
            'hasEnteredReg' => [
                'foo' => 'foo'
            ],
            'bar'
        ];

        $expectedFormMessages = [
            'data' => [
                'hasEnteredReg' => [
                    'foo'
                ]
            ]
        ];

        $form->shouldReceive('setMessages')
            ->once()
            ->with($expectedFormMessages)
            ->andReturnNull();

        $fm->shouldReceive('addCurrentErrorMessage')
            ->once()
            ->with('bar')
            ->andReturnNull();

        PsvVehicles::mapFormErrors($form, $messages, $fm);
    }
}
