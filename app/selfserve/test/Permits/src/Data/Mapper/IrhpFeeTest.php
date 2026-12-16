<?php

declare(strict_types=1);

namespace PermitsTest\Data\Mapper;

use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Mockery as m;
use Permits\Data\Mapper\IrhpFee;
use Laminas\Form\Element\Submit;
use Laminas\Form\Fieldset;
use Laminas\Form\Form;

/**
 * IrhpFeeTest
 */
final class IrhpFeeTest extends TestCase
{
    private IrhpFee $irhpFee;

    private Form&m\MockInterface $form;

    #[\Override]
    public function setUp(): void
    {
        $this->irhpFee = new IrhpFee();

        $this->form = m::mock(Form::class);
    }

    public function testMapForFormOptionsBilateralWithoutFees(): void
    {
        $data = [
            'application' => [
                'isBilateral' => true,
                'hasOutstandingFees' => false
            ]
        ];

        $submit = m::mock(Submit::class);
        $submit->shouldReceive('setValue')
            ->with(IrhpFee::SUBMIT_APPLICATION_CAPTION)
            ->once()
            ->andReturnNull();

        $fieldset = m::mock(Fieldset::class);
        $fieldset->expects('get')
            ->with('SubmitButton')
            ->andReturn($submit);

        $this->form->expects('get')
            ->with('Submit')
            ->andReturn($fieldset);

        $this->irhpFee->mapForFormOptions($data, $this->form);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpMapForFormOptionsOther')]
    public function testMapForFormOptionsOther(bool $isBilateral, bool $hasOutstandingFees): void
    {
        $data = [
            'application' => [
                'isBilateral' => $isBilateral,
                'hasOutstandingFees' => $hasOutstandingFees
            ]
        ];

        $this->form->shouldReceive('get')
            ->never();

        $this->irhpFee->mapForFormOptions($data, $this->form);
    }

    /**
     * @return \Iterator<(int | string), array<bool>>
     *
     * @psalm-return list{list{false, false}, list{false, true}, list{true, true}}
     */
    public static function dpMapForFormOptionsOther(): \Iterator
    {
        yield [false, false];
        yield [false, true];
        yield [true, true];
    }
}
