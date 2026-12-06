<?php

declare(strict_types=1);

namespace OlcsTest\Data\Mapper;

use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Data\Mapper\PublicHoliday;
use Laminas\Form\FormInterface;

#[\PHPUnit\Framework\Attributes\CoversClass(\Olcs\Data\Mapper\PublicHoliday::class)]
final class PublicHolidayTest extends MockeryTestCase
{
    public const int ID = 9999;

    public function testMapFromResult(): void
    {
        $data = [
            'id' => self::ID,
            'unit_Fld' => 'unit_Val',
            'isEngland' => 'Y',
            'isWales' => 'N',
            'isScotland' => 'XXX',
            'publicHolidayDate' => 'unit_Date',
        ];

        $this->assertEquals([
            PublicHoliday::FIELDS => [
                'id' => self::ID,
                'areas' => ['isEngland'],
                'holidayDate' => 'unit_Date',
            ],
        ], PublicHoliday::mapFromResult($data));
    }

    public function testMapFromResultIsEmpty(): void
    {
        $this->assertEquals([
            PublicHoliday::FIELDS => [],
        ], PublicHoliday::mapFromResult([]));
    }

    public function testMapFromForm(): void
    {
        $data = [
            PublicHoliday::FIELDS => [
                'id' => self::ID,
                'unit_Fld' => 'unit_Val',
                'areas' => ['isEngland', 'isNi'],
                'holidayDate' => 'unit_Date',
            ],
        ];

        $this->assertEquals([
            'id' => self::ID,
            'unit_Fld' => 'unit_Val',
            'isEngland' => 'Y',
            'isNi' => 'Y',
            'holidayDate' => 'unit_Date',
        ], PublicHoliday::mapFromForm($data));
    }

    public function testMapFromError(): void
    {
        $errors = [
            'messages' => [
                'unit_Fld' => [
                    'unit_Err' => 'unit_ErrDesc',
                ],
            ],
        ];

        $messages = [
            PublicHoliday::FIELDS => $errors['messages'],
        ];

        /** @var  FormInterface $mockForm */
        $mockForm = \Mockery::mock(FormInterface::class)
            ->shouldReceive('setMessages')
            ->with($messages)
            ->once()
            ->andReturnNull()
            ->getMock();

        $this->assertEquals($errors, PublicHoliday::mapFromErrors($mockForm, $errors));
    }
}
