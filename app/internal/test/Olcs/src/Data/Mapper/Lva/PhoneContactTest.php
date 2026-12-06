<?php

declare(strict_types=1);

namespace OlcsTest\Data\Mapper\Lva;

use Common\RefData;
use Laminas\Form\Fieldset;
use Laminas\Stdlib\PriorityList;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\Data\Mapper\Lva\PhoneContact;
use Laminas\Form\FormInterface;

#[\PHPUnit\Framework\Attributes\CoversClass(\Olcs\Data\Mapper\Lva\PhoneContact::class)]
final class PhoneContactTest extends MockeryTestCase
{
    /** @var  array */
    private $formData;

    #[\Override]
    public function setUp(): void
    {
        $this->formData = [
            PhoneContact::DETAILS => [
                'id' => 'unit_Id',
                'phoneNumber' => 'unit_PhoneNr',
                'version' => 'unit_Ver',
                'phoneContactType' => RefData::PHONE_TYPE_PRIMARY,
                'contactDetailsId' => 'unit_CdId',
            ],
        ];
    }

    public function testMapFromResult(): void
    {
        $apiData = [
            'id' => 'unit_Id',
            'phoneNumber' => 'unit_PhoneNr',
            'version' => 'unit_Ver',
            'phoneContactType' => RefData::PHONE_TYPE_PRIMARY,
            'contactDetails' => [
                'id' => 'unit_CdId',
            ],
        ];

        $this->assertEquals($this->formData, PhoneContact::mapFromResult($apiData));
    }

    public function testMapFromForm(): void
    {
        $this->assertEquals([
            'id' => 'unit_Id',
            'phoneNumber' => 'unit_PhoneNr',
            'version' => 'unit_Ver',
            'phoneContactType' => RefData::PHONE_TYPE_PRIMARY,
            'contactDetailsId' => 'unit_CdId',
        ], PhoneContact::mapFromForm($this->formData));
    }

    public function testMapFromErrorsNull(): void
    {
        /** @var \Laminas\Form\FormInterface $mockForm */
        $mockForm = m::mock(FormInterface::class);

        $this->assertEquals([], PhoneContact::mapFromErrors($mockForm, ['messages' => []]));
    }

    public function testMapFromErrors(): void
    {
        $errors = [
            'messages' => [
                [
                    'unit_CommonErr',
                ],
                'unit_Field' => [
                    'unit_Field_ErrMsg',
                ],
            ],
        ];

        $mockField = m::mock(\Laminas\Form\ElementInterface::class)
            ->shouldReceive('getName')->withNoArgs()->once()->andReturn('unit_Field')
            ->shouldReceive('setMessages')->once()->with(['unit_Field_ErrMsg'])->andReturnNull()
            ->getMock();

        $mockField2 = m::mock(\Laminas\Form\ElementInterface::class)
            ->shouldReceive('getName')->withNoArgs()->once()->andReturn('unit_Field2')
            ->getMock();

        $fieldset = m::mock(Fieldset::class);
        $elements = new PriorityList();
        $elements->insert(1, $mockField);
        $elements->insert(2, $mockField2);
        $fieldset->expects('getIterator')->withNoArgs()->andReturn($elements);

        /** @var \Laminas\Form\Form $mockForm */
        $mockForm = m::mock(FormInterface::class)
            ->shouldReceive('get')->once()->with(PhoneContact::DETAILS)->andReturn($fieldset)
            ->getMock();

        $actual = PhoneContact::mapFromErrors($mockForm, $errors);

        $this->assertEquals([
            ['unit_CommonErr'],
        ], $actual);
    }
}
