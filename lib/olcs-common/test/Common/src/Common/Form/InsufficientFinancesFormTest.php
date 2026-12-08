<?php

declare(strict_types=1);

namespace CommonTest\Form;

use Laminas\Form\ElementInterface;
use Laminas\Form\Fieldset;
use Laminas\InputFilter\InputFilter;
use Common\Form\InsufficientFinancesForm;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Laminas\Form\FieldsetInterface;

final class InsufficientFinancesFormTest extends TestCase
{
    /**
     * @var InsufficientFinancesForm
     */
    private $sut;

    #[\Override]
    protected function setUp(): void
    {
        $this->sut = new InsufficientFinancesForm();
        parent::setUp();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dataProviderTestIsValid')]
    public function testIsValid(
        $yesNoValue,
        $radioValue,
        $expectRadioRequired,
        $expectFileCountRequired,
        $expectYesNoSetMessage
    ): void {
        $yesNoInput = m::mock(ElementInterface::class);
        if ($expectYesNoSetMessage) {
            $yesNoInput->shouldAllowMockingMethod('setErrorMessage')->shouldReceive('setErrorMessage')->with('continuations.insufficient-finances.no')->once()
                ->andReturnNull();
        }

        $fileCountInput = m::mock(ElementInterface::class);
        $fileCountInput->shouldAllowMockingMethod('setRequired')->shouldReceive('setRequired')->with($expectFileCountRequired)->once()->andReturnNull();
        $fileCountInput->shouldAllowMockingMethod('setErrorMessage')->shouldReceive('setErrorMessage')->with('continuations.insufficient-finances.upload-files')
            ->once()
            ->andReturnNull();

        $radioInput = m::mock(ElementInterface::class);
        $radioInput->shouldAllowMockingMethod('setRequired')->shouldReceive('setRequired')->with($expectRadioRequired)->once()->andReturnNull();

        $this->initForm($radioValue, $yesNoValue, $yesNoInput, $fileCountInput, $radioInput);
        $this->sut->isValid();
    }

    /**
     * @return \Iterator<(int | string), array<(bool | string)>>
     *
     * @psalm-return list{list{'X', '', false, false, false}, list{'N', '', false, false, true}, list{'Y', '', true, false, false}, list{'Y', 'X', true, false, false}, list{'Y', 'upload', true, true, false}, list{'Y', 'send', true, false, false}}
     */
    public static function dataProviderTestIsValid(): \Iterator
    {
        yield ['X', '', false, false, false];
        yield ['N', '', false, false, true];
        yield ['Y', '', true, false, false];
        yield ['Y', 'X', true, false, false];
        yield ['Y', 'upload', true, true, false];
        yield ['Y', 'send', true, false, false];
    }

    /**
     * @param m\LegacyMockInterface&m\MockInterface&ElementInterface $yesNoInput
     * @param m\LegacyMockInterface&m\MockInterface&ElementInterface $fileCountInput
     * @param m\LegacyMockInterface&m\MockInterface&ElementInterface $radioInput
     */
    private function initForm($radioValue, $yesNoValue, ElementInterface $yesNoInput, ElementInterface $fileCountInput, ElementInterface $radioInput): void
    {
        $insufficientFinancesFieldset = m::mock(Fieldset::class)->makePartial();
        $insufficientFinancesFieldset->setName('insufficientFinances');
        $insufficientFinancesFieldset->shouldReceive('get')->with('yesContent')->once()->andReturn(
            m::mock(FieldsetInterface::class)->shouldReceive('get')->with('radio')->once()->andReturn(
                m::mock(ElementInterface::class)->shouldReceive('getValue')->with()->once()->andReturn($radioValue)->getMock()
            )->getMock()
        );
        $insufficientFinancesFieldset->shouldReceive('get')->with('yesNo')->twice()->andReturn(
            m::mock(ElementInterface::class)->shouldReceive('getValue')->with()->twice()->andReturn($yesNoValue)->getMock()
        );

        $this->sut->setData(['x' => 1]);
        $this->sut->setUseInputFilterDefaults(false);
        $this->sut->add($insufficientFinancesFieldset);

        $uploadContentInput = m::mock(FieldsetInterface::class);
        $uploadContentInput->shouldReceive('get')->with('fileCount')->twice()->andReturn($fileCountInput);

        $yesContentInput = m::mock(FieldsetInterface::class);
        $yesContentInput->expects('get')->with('radio')->andReturn($radioInput);
        $yesContentInput->shouldReceive('get')->with('uploadContent')->twice()->andReturn($uploadContentInput);

        $insufficientFinancesInput = m::mock(FieldsetInterface::class);
        $insufficientFinancesInput->expects('get')->with('yesContent')->andReturn($yesContentInput);
        $insufficientFinancesInput->shouldReceive('get')->with('yesNo')->andReturn($yesNoInput);

        $inputFilter = m::mock(InputFilter::class)->makePartial();
        $inputFilter->shouldReceive('get')->with('insufficientFinances')->andReturn($insufficientFinancesInput);

        $this->sut->setInputFilter($inputFilter);
    }
}
