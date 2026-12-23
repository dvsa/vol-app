<?php

declare(strict_types=1);

namespace OlcsTest\FormService\Form\Lva\OperatingCentre;

use Common\Service\Helper\FormHelperService;
use Common\Service\Helper\TranslationHelperService;
use Common\Service\Helper\UrlHelperService;
use Laminas\Form\ElementInterface;
use Laminas\Form\Form;
use Laminas\InputFilter\CollectionInputFilter;
use Laminas\InputFilter\InputFilterInterface;
use Laminas\InputFilter\InputInterface;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Olcs\FormService\Form\Lva\OperatingCentre\LvaOperatingCentre;
use Laminas\Form\FieldsetInterface;

final class LvaOperatingCentreTest extends MockeryTestCase
{
    protected const string TEMPLATE_FILE_NI_VAR = 'advertising-your-operating-centre-ni-var';
    protected const string TEMPLATE_FILE_NI_NEW = 'advertising-your-operating-centre-ni-new';
    protected const string TEMPLATE_FILE_GB_NEW = 'default-guide-oc-advert-gb-new';
    protected const string TEMPLATE_FILE_GB_VAR = 'advertising-your-operating-centre-gb-var';

    protected const string GUIDE_NI_VAR = 'advertising-your-operating-centre-ni-var';
    protected const string GUIDE_NI_NEW = 'advertising-your-operating-centre-ni-new';
    protected const string GUIDE_GB_NEW = 'advertising-your-operating-centre-gb-new';
    protected const string GUIDE_GB_VAR = 'advertising-your-operating-centre-gb-var';
    private LvaOperatingCentre $sut;

    private array $valueOptions = [
        'adPlaced' => 'lva-oc-adplaced-y-selfserve',
        'adPlacedLater' => 'lva-oc-adplaced-l-selfserve',
    ];

    #[\Override]
    public function setUp(): void
    {
        $formHelper = m::mock(FormHelperService::class);

        $mockTranslator = m::mock(TranslationHelperService::class);
        $mockTranslator->shouldReceive('translateReplace')->once()
            ->andReturnUsing(
                fn(string $string, array $vars) => 'translated-' . $string . '-' . implode('-', $vars)
            );

        $mockUrl = m::mock(UrlHelperService::class);
        $mockUrl->shouldReceive('fromRoute')->twice()
            ->andReturnUsing(
                fn(string $route, array $params) => $route . '-' . implode('-', $params)
            );

        $this->sut = new LvaOperatingCentre($formHelper, $mockTranslator, $mockUrl);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('paramsProvider')]
    public function testAlterFormNi(array $params): void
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
            ->getMock();

        $form->shouldReceive('get')
            ->with('advertDetails')
            ->andReturn(
                m::mock(FieldsetInterface::class)
                    ->shouldReceive('get')
                    ->with('guidance')
                    ->andReturn(
                        m::mock(ElementInterface::class)
                            ->shouldReceive('setValue')
                            ->with(
                                'translated-markup-lva-oc-ad-placed-label-selfserve'
                                . '-getfile-'
                                . $params['templateFile']
                                . '-guides/guide-'
                                . $params['guide']
                            )
                            ->once()
                            ->andReturnNull()
                            ->getMock()
                    )
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $postcodeInput = m::mock(InputInterface::class);
        $postcodeInput->shouldReceive('setRequired')->with(false)->once()->andReturnNull();

        // Mock the collection of inputs for searchPostcode
        $inputsCollection = m::mock(CollectionInputFilter::class);

        // Mock the InputFilter for address
        $addressInputFilter = m::mock(InputFilterInterface::class);
        $addressInputFilter->expects('get')->with('postcode')->andReturn($postcodeInput);

        // Mock the main InputFilter
        $inputFilter = m::mock(InputFilterInterface::class);
        $inputFilter->expects('get')->with('address')->andReturn($addressInputFilter);

        $form->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);

        $radio = m::mock(ElementInterface::class)
            ->shouldAllowMockingMethod('getValueOptions')->shouldReceive('getValueOptions')->withNoArgs()
            ->andReturn([])
            ->once()
            ->getMock()->shouldAllowMockingMethod('setValueOptions')->shouldReceive('setValueOptions')
            ->with($this->valueOptions)
            ->once()
            ->andReturnNull()
            ->getMock();

        $advertisements = m::mock(FieldsetInterface::class)
            ->shouldReceive('get')
            ->with('radio')
            ->andReturn($radio)
            ->once()
            ->shouldReceive('get')
            ->with('adPlacedLaterContent')
            ->andReturn(
                m::mock(ElementInterface::class)
                    ->shouldReceive('setValue')
                    ->with('markup-lva-oc-ad-upload-later-text')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('setLabel')
            ->with('lva-operating-centre-radio-label')
            ->once()
            ->andReturnNull()
            ->shouldReceive('setOption')
            ->with('hint', 'lva-operating-centre-radio-hint')
            ->once()
            ->andReturnNull()
            ->getMock();

        $form->shouldReceive('get')
            ->with('advertisements')->twice()
            ->andReturn($advertisements);

        $this->sut->alterForm($form, $params);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('gbParamsProvider')]
    public function testAlterFormGb(array $params): void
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
            ->getMock();

        $form->shouldReceive('get')
            ->with('advertDetails')
            ->andReturn(
                m::mock(FieldsetInterface::class)
                    ->shouldReceive('get')
                    ->with('guidance')
                    ->andReturn(
                        m::mock(ElementInterface::class)
                            ->shouldReceive('setValue')
                            ->with(
                                'translated-markup-lva-oc-ad-placed-label-selfserve'
                                . '-getfile-'
                                . $params['templateFile']
                                . '-guides/guide-'
                                . $params['guide']
                            )
                            ->once()
                            ->andReturnNull()
                            ->getMock()
                    )
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $postcodeInput = m::mock(InputInterface::class);
        $postcodeInput->shouldReceive('setRequired')->with(false)->once()->andReturnNull();

        // Mock the collection of inputs for searchPostcode
        $inputsCollection = m::mock(CollectionInputFilter::class);

        // Mock the InputFilter for address
        $addressInputFilter = m::mock(InputFilterInterface::class);
        $addressInputFilter->expects('get')->with('postcode')->andReturn($postcodeInput);

        // Mock the main InputFilter
        $inputFilter = m::mock(InputFilterInterface::class);
        $inputFilter->expects('get')->with('address')->andReturn($addressInputFilter);

        $form->expects('getInputFilter')->withNoArgs()->andReturn($inputFilter);

        // ... existing mocks ...

        $radio = m::mock(ElementInterface::class)
            ->shouldAllowMockingMethod('getValueOptions')->shouldReceive('getValueOptions')->withNoArgs()
            ->andReturn([])
            ->once()
            ->getMock()->shouldAllowMockingMethod('setValueOptions')->shouldReceive('setValueOptions')
            ->with($this->valueOptions)
            ->once()
            ->andReturnNull()
            ->getMock();

        $advertisements = m::mock(FieldsetInterface::class)
            ->shouldReceive('get')
            ->with('radio')
            ->andReturn($radio)
            ->once()
            ->shouldReceive('get')
            ->with('adPlacedLaterContent')
            ->andReturn(
                m::mock(ElementInterface::class)
                    ->shouldReceive('setValue')
                    ->with('markup-lva-oc-ad-upload-later-text')
                    ->once()
                    ->andReturnNull()
                    ->getMock()
            )
            ->once()
            ->shouldReceive('setLabel')
            ->with('lva-operating-centre-radio-label')
            ->once()
            ->andReturnNull()
            ->shouldReceive('setOption')
            ->with('hint', 'lva-operating-centre-radio-hint')
            ->once()
            ->andReturnNull()
            ->getMock();

        $form->shouldReceive('get')
            ->with('advertisements')->twice()
            ->andReturn($advertisements);

        $this->sut->alterForm($form, $params);
    }

    /**
     * @return \Iterator<(int | string), array<array<mixed>>>
     *
     * @psalm-return list{list{array{id: 124, isPsv: false, canAddAnother: true, canUpdateAddress: true, wouldIncreaseRequireAdditionalAdvertisement: false, niFlag: 'Y', licNo: 'AB12345', applicationId: 111, isVariation: false, templateFile: string, guide: mixed}}, list{array{id: 124, isPsv: false, canAddAnother: true, canUpdateAddress: true, wouldIncreaseRequireAdditionalAdvertisement: false, trafficArea: array{isNi: 1}, licNo: 'AB12345', applicationId: 111, isVariation: false, templateFile: string, guide: mixed}}, list{array{id: 124, isPsv: false, canAddAnother: true, canUpdateAddress: true, wouldIncreaseRequireAdditionalAdvertisement: false, licence: array{trafficArea: array{isNi: 1}}, licNo: 'AB12345', applicationId: 111, isVariation: false, templateFile: string, guide: mixed}}, list{array{id: 124, isPsv: false, canAddAnother: true, canUpdateAddress: true, wouldIncreaseRequireAdditionalAdvertisement: false, licence: array{trafficArea: array{isNi: 1}}, licNo: 'AB12345', applicationId: 111, isVariation: true, templateFile: string, guide: mixed}}}
     */
    public static function paramsProvider(): \Iterator
    {
        yield [
            [
                'id' => 124,
                'isPsv' => false,
                'canAddAnother' => true,
                'canUpdateAddress' => true,
                'wouldIncreaseRequireAdditionalAdvertisement' => false,
                'niFlag' => 'Y',
                'licNo' => 'AB12345',
                'applicationId' => 111,
                'isVariation' => false,
                'templateFile' => base64_encode((string) static::TEMPLATE_FILE_NI_NEW),
                'guide' => static::GUIDE_NI_NEW
            ]
        ];
        yield [
            [
                'id' => 124,
                'isPsv' => false,
                'canAddAnother' => true,
                'canUpdateAddress' => true,
                'wouldIncreaseRequireAdditionalAdvertisement' => false,
                'trafficArea' => [
                    'isNi' => 1
                ],
                'licNo' => 'AB12345',
                'applicationId' => 111,
                'isVariation' => false,
                'templateFile' => base64_encode((string) static::TEMPLATE_FILE_NI_NEW),
                'guide' => static::GUIDE_NI_NEW
            ]
        ];
        yield [
            [
                'id' => 124,
                'isPsv' => false,
                'canAddAnother' => true,
                'canUpdateAddress' => true,
                'wouldIncreaseRequireAdditionalAdvertisement' => false,
                'licence' => [
                    'trafficArea' => [
                        'isNi' => 1
                    ],
                ],
                'licNo' => 'AB12345',
                'applicationId' => 111,
                'isVariation' => false,
                'templateFile' => base64_encode((string) static::TEMPLATE_FILE_NI_NEW),
                'guide' => static::GUIDE_NI_NEW
            ]
        ];
        yield [
            [
                'id' => 124,
                'isPsv' => false,
                'canAddAnother' => true,
                'canUpdateAddress' => true,
                'wouldIncreaseRequireAdditionalAdvertisement' => false,
                'licence' => [
                    'trafficArea' => [
                        'isNi' => 1
                    ],
                ],
                'licNo' => 'AB12345',
                'applicationId' => 111,
                'isVariation' => true,
                'templateFile' => base64_encode((string) static::TEMPLATE_FILE_NI_VAR),
                'guide' => static::GUIDE_NI_VAR
            ]
        ];
    }

    /**
     * @return \Iterator<(int | string), array<array<mixed>>>
     *
     * @psalm-return list{list{array{id: 124, isPsv: false, canAddAnother: true, canUpdateAddress: true, wouldIncreaseRequireAdditionalAdvertisement: false, niFlag: 'N', licNo: 'AB12345', applicationId: 111, isVariation: false, templateFile: string, guide: mixed}}, list{array{id: 124, isPsv: false, canAddAnother: true, canUpdateAddress: true, wouldIncreaseRequireAdditionalAdvertisement: false, trafficArea: array{isNi: 0}, licNo: 'AB12345', applicationId: 111, isVariation: false, templateFile: string, guide: mixed}}, list{array{id: 124, isPsv: false, canAddAnother: true, canUpdateAddress: true, wouldIncreaseRequireAdditionalAdvertisement: false, licence: array{trafficArea: array{isNi: 0}}, licNo: 'AB12345', applicationId: 111, isVariation: false, templateFile: string, guide: mixed}}, list{array{id: 124, isPsv: false, canAddAnother: true, canUpdateAddress: true, wouldIncreaseRequireAdditionalAdvertisement: false, licNo: 'AB12345', applicationId: 111, isVariation: false, templateFile: string, guide: mixed}}, list{array{id: 124, isPsv: false, canAddAnother: true, canUpdateAddress: true, wouldIncreaseRequireAdditionalAdvertisement: false, licNo: 'AB12345', applicationId: 111, isVariation: true, templateFile: string, guide: mixed}}}
     */
    public static function gbParamsProvider(): \Iterator
    {
        yield [
            [
                'id' => 124,
                'isPsv' => false,
                'canAddAnother' => true,
                'canUpdateAddress' => true,
                'wouldIncreaseRequireAdditionalAdvertisement' => false,
                'niFlag' => 'N',
                'licNo' => 'AB12345',
                'applicationId' => 111,
                'isVariation' => false,
                'templateFile' => base64_encode((string) static::TEMPLATE_FILE_GB_NEW),
                'guide' => static::GUIDE_GB_NEW
            ]
        ];
        yield [
            [
                'id' => 124,
                'isPsv' => false,
                'canAddAnother' => true,
                'canUpdateAddress' => true,
                'wouldIncreaseRequireAdditionalAdvertisement' => false,
                'trafficArea' => [
                    'isNi' => 0
                ],
                'licNo' => 'AB12345',
                'applicationId' => 111,
                'isVariation' => false,
                'templateFile' => base64_encode((string) static::TEMPLATE_FILE_GB_NEW),
                'guide' => static::GUIDE_GB_NEW
            ]
        ];
        yield [
            [
                'id' => 124,
                'isPsv' => false,
                'canAddAnother' => true,
                'canUpdateAddress' => true,
                'wouldIncreaseRequireAdditionalAdvertisement' => false,
                'licence' => [
                    'trafficArea' => [
                        'isNi' => 0
                    ]
                ],
                'licNo' => 'AB12345',
                'applicationId' => 111,
                'isVariation' => false,
                'templateFile' => base64_encode((string) static::TEMPLATE_FILE_GB_NEW),
                'guide' => static::GUIDE_GB_NEW
            ]
        ];
        yield [
            [
                'id' => 124,
                'isPsv' => false,
                'canAddAnother' => true,
                'canUpdateAddress' => true,
                'wouldIncreaseRequireAdditionalAdvertisement' => false,
                'licNo' => 'AB12345',
                'applicationId' => 111,
                'isVariation' => false,
                'templateFile' => base64_encode((string) static::TEMPLATE_FILE_GB_NEW),
                'guide' => static::GUIDE_GB_NEW
            ]
        ];
        yield [
            [
                'id' => 124,
                'isPsv' => false,
                'canAddAnother' => true,
                'canUpdateAddress' => true,
                'wouldIncreaseRequireAdditionalAdvertisement' => false,
                'licNo' => 'AB12345',
                'applicationId' => 111,
                'isVariation' => true,
                'templateFile' => base64_encode((string) static::TEMPLATE_FILE_GB_VAR),
                'guide' => static::GUIDE_GB_VAR
            ]
        ];
    }
}
