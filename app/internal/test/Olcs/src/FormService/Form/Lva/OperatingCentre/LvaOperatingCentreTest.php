<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva\OperatingCentre;

use Common\Data\Mapper\Lva\OperatingCentre as OperatingCentreMapper;
use Common\RefData;
use Laminas\Form\ElementInterface;
use Laminas\Form\Form;
use Laminas\InputFilter\BaseInputFilter;
use Laminas\InputFilter\InputFilterInterface;
use Laminas\Validator\Identical as ValidatorIdentical;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\OperatingCentre\LvaOperatingCentre;
use Laminas\Form\FieldsetInterface;
use Laminas\Form\Element\MultiCheckbox;
use Common\Service\Helper\FormHelperService;

/**
 * Lva Operating Centre Test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
final class LvaOperatingCentreTest extends MockeryTestCase
{
    private LvaOperatingCentre $sut;

    private FormHelperService&m\MockInterface $formHelper;

    #[\Override]
    public function setUp(): void
    {
        $this->formHelper = m::mock(\Common\Service\Helper\FormHelperService::class);

        $this->sut = new LvaOperatingCentre($this->formHelper);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('alterFormProvider')]
    public function testAlterForm(mixed $appliedVia): void
    {
        $form = m::mock(Form::class)
            ->shouldReceive('get')
            ->with('address')
            ->andReturn(
                m::mock(FieldsetInterface::class)
                    ->shouldReceive('get')
                    ->with('postcode')
                    ->andReturn(
                        m::mock(ElementInterface::class)
                            ->shouldReceive('setOption')
                            ->with('shouldEscapeMessages', false)
                            ->once()
                            ->andReturnNull()
                            ->getMock()
                    )
                    ->once()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('get')
            ->with('advertisements')->once()
            ->andReturn(
                m::mock(FieldsetInterface::class)
                    ->shouldReceive('get')
                    ->with('radio')
                    ->andReturn(
                        m::mock(MultiCheckbox::class)
                        ->shouldReceive('getValueOptions')->withNoArgs()
                        ->andReturn(['foo' => 'bar', OperatingCentreMapper::VALUE_OPTION_AD_UPLOAD_LATER => 'cake'])
                        ->twice()
                        ->shouldReceive('setValueOptions')
                        ->with(['foo' => 'bar'])
                        ->once()
                        ->andReturnNull()
                        ->shouldReceive('setValueOptions')
                        ->with([
                            'foo' => 'bar',
                            'adPlacedLater' => 'cake',
                            'adSendByPost' => 'No (operator to post)'
                        ])
                        ->once()
                        ->andReturnNull()
                        ->getMock()
                    )
                    ->twice()
                    ->shouldReceive('setLabel')
                    ->with('application_operating-centres_authorisation-sub-action.advertisements.adPlaced')
                    ->once()
                    ->andReturnNull()
                ->getMock()
            )
            ->shouldReceive('get')
            ->with('advertDetails')->twice()
            ->andReturn(
                m::mock(FieldsetInterface::class)
                    ->shouldReceive('get')
                    ->with('guidance')
                    ->andReturn(
                        m::mock(ElementInterface::class)
                            ->shouldReceive('setValue')
                            ->with('lva-operating-centre-newspaper-advert')
                            ->once()
                            ->andReturnNull()
                            ->getMock()
                    )
                    ->once()
                    ->shouldReceive('get')
                    ->with('permission')
                    ->andReturn(
                        m::mock(ElementInterface::class)
                            ->shouldReceive('setLabel')
                            ->with('')
                            ->once()
                            ->andReturnNull()
                            ->getMock()
                    )
                    ->once()
                    ->getMock()
            )
            ->getMock();

        $this->formHelper
            ->shouldReceive('removeValidator')
            ->with($form, 'advertDetails->permission->permission', ValidatorIdentical::class)
            ->once()
            ->andReturnNull()
            ->shouldReceive('removeValidator')
            ->with($form, 'advertisements->uploadedFileCount', \Common\Validator\ValidateIf::class)
            ->once()
            ->andReturnNull()
            ->shouldReceive('remove')
            ->with($form, 'advertisements->adPlacedLaterContent')
            ->once()
            ->andReturnNull()
            ->getMock();

        $addressInputFilter = m::mock(InputFilterInterface::class);

        $addressInputFilter
                ->shouldReceive('get')
                ->with('postcode')
                ->andReturn(
                    m::mock(InputFilterInterface::class)
                        ->shouldAllowMockingMethod('setRequired')->shouldReceive('setRequired')
                        ->with(false)
                        ->once()
                        ->andReturnNull()
                        ->getMock()
                )
                ->once();

        $postcodeSearchInputFilter = $this->createMock(BaseInputFilter::class);
        $postcodeSearchInputFilter->method('getInputs')->willReturn([]);

        $form->expects('getInputFilter')->withNoArgs()
            ->andReturn(
                m::mock(InputFilterInterface::class)
                    ->expects('get')
                    ->with('address')
                    ->andReturn($addressInputFilter)
                    ->getMock()
            )
            ->getMock();

        $params = [
            'isPsv' => false,
            'canAddAnother' => true,
            'canUpdateAddress' => true,
            'wouldIncreaseRequireAdditionalAdvertisement' => false,
            'appliedVia' => $appliedVia,
        ];
        $this->sut->alterForm($form, $params);
    }

    public static function alterFormProvider(): \Iterator
    {
        yield [RefData::APPLIED_VIA_POST];
        yield [['id' => RefData::APPLIED_VIA_POST]];
    }
}
