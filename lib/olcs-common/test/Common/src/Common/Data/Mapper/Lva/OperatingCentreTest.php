<?php

declare(strict_types=1);

namespace CommonTest\Data\Mapper\Lva;

use Common\Data\Mapper\Lva\OperatingCentre;
use Common\Form\Elements\Custom\OlcsCheckbox;
use Hamcrest\Core\AnyOf;
use Laminas\Form\Form;
use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\TranslationHelperService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Common\RefData;
use Laminas\Form\FieldsetInterface;

/**
 * Operating Centre Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class OperatingCentreTest extends MockeryTestCase
{
    #[\PHPUnit\Framework\Attributes\DataProvider('adProvider')]
    public function testMapFromResult($adPlaced, $radio): void
    {
        $result = [
            'version' => 1,
            'noOfVehiclesRequired' => 10,
            'noOfTrailersRequired' => 11,
            'permission' => 13,
            'operatingCentre' => [
                'foo' => 'bar',
                'address' => [
                    'abc',
                    'countryCode' => ['id' => 'GB']
                ]
            ],
            'adPlaced' => $adPlaced,
            'adPlacedIn' => 'Donny Star',
            'adPlacedDate' => '2015-01-01'
        ];

        $expected = [
            'version' => 1,
            'data' => [
                'noOfVehiclesRequired' => 10,
                'noOfTrailersRequired' => 11,
            ],
            'advertDetails' => [
                'permission' => [
                    'permission' => 13,
                ]
            ],
            'operatingCentre' => [
                'foo' => 'bar',
                'address' => [
                    'abc',
                    'countryCode' => ['id' => 'GB']
                ]
            ],
            'address' => [
                'abc',
                'countryCode' => 'GB'
            ],
            'advertisements' => [
                'radio' => $radio,
                'adPlacedContent' => [
                    'adPlacedIn' => 'Donny Star',
                    'adPlacedDate' => '2015-01-01'

                ]
            ]
        ];

        $this->assertEquals($expected, OperatingCentre::mapFromResult($result));
    }

    /**
     * @return \Iterator<(int | string), array<(int | string)>>
     *
     * @psalm-return list{list{1, 'adPlaced'}, list{2, 'adPlacedLater'}}
     */
    public static function adProvider(): \Iterator
    {
        yield [RefData::AD_UPLOAD_NOW, OperatingCentre::VALUE_OPTION_AD_PLACED_NOW];
        yield [RefData::AD_UPLOAD_LATER, OperatingCentre::VALUE_OPTION_AD_UPLOAD_LATER];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('mapFromFormProvider')]
    public function testMapFromForm($data, $expected): void
    {
        $this->assertSame($expected, OperatingCentre::mapFromForm($data));
    }

    /**
     * @return \Iterator<(int | string), array<array<(array<(array<string> | int | string)> | int | string)>>>
     *
     */
    public static function mapFromFormProvider(): \Iterator
    {
        yield [
            [
                'version' => 1,
                'address' => ['foo' => 'bar'],
                'data' => [
                    'noOfVehiclesRequired' => 10,
                    'noOfTrailersRequired' => 11,
                ],
                'advertDetails' => [
                    'permission' => [
                        'permission' => 'Y'
                    ]
                ],
                'advertisements' => [
                    'radio' => OperatingCentre::VALUE_OPTION_AD_PLACED_NOW,
                    'adPlacedContent' => [
                        'adPlacedIn' => 'Donny Star',
                        'adPlacedDate' => '2015-01-01'
                    ]
                ]
            ],
            [
                'version' => 1,
                'address' => ['foo' => 'bar'],
                'noOfVehiclesRequired' => 10,
                'noOfTrailersRequired' => 11,
                'permission' => 'Y',
                'adPlaced' => RefData::AD_UPLOAD_NOW,
                'adPlacedIn' => 'Donny Star',
                'adPlacedDate' => '2015-01-01',
                'taIsOverridden' => 'N'

            ]
        ];
        yield [
            [
                'version' => 1,
                'address' => ['foo' => 'bar'],
                'data' => [
                    'noOfVehiclesRequired' => 10,
                    'noOfTrailersRequired' => 11,
                ],
                'advertDetails' => [
                    'permission' => [
                        'permission' => 'Y'
                    ]
                ],
                'advertisements' => [
                    'radio' => OperatingCentre::VALUE_OPTION_AD_UPLOAD_LATER,
                    'adPlacedContent' => [
                        'adPlacedIn' => 'Donny Star',
                        'adPlacedDate' => '2015-01-01'
                    ]
                ]
            ],
            [
                'version' => 1,
                'address' => ['foo' => 'bar'],
                'noOfVehiclesRequired' => 10,
                'noOfTrailersRequired' => 11,
                'permission' => 'Y',
                'adPlaced' => RefData::AD_UPLOAD_LATER,
                'adPlacedIn' => 'Donny Star',
                'adPlacedDate' => '2015-01-01',
                'taIsOverridden' => 'N'

            ]
        ];
    }

    public function testMapFormErrors(): void
    {
        $location = OperatingCentre::LOC_EXTERNAL;
        $form = m::mock(\Laminas\Form\Form::class);
        $fm = m::mock(FlashMessengerHelperService::class);
        $th = m::mock(TranslationHelperService::class);
        $th->expects('translateReplace')
            ->with('ERR_OC_PC_TA_GB', ['url'])
            ->andReturn('translated');
        $th->expects('translateReplace')
            ->with('ERR_TA_PSV_SR_EXTERNAL', ['Foo'])
            ->andReturn('translated 2');

        $expectedMessages = [
            'data' => [
                'noOfVehiclesRequired' => [
                    'bar1'
                ],
                'noOfTrailersRequired' => [
                    'bar2'
                ],
            ],
            'advertDetails' => [
                'permission' => [
                    'permission' => [
                        'bar6'
                    ]
                ]
            ],
            'advertisements' => [
                'adPlacedContent' => [
                    'adPlacedIn' => ['bar3'],
                    'adPlacedDate' => ['bar4'],
                    'file' => ['file' => ['bar5']],
                ]
            ],
            'address' => [
                'postcode' => [
                    [
                        'ERR_OC_PC_TA_GB' => 'translated',
                        'ERR_TA_PSV_SR' => 'translated 2',
                    ]
                ]
            ]
        ];

        $errors = [
            'postcode' => [
                [
                    'ERR_OC_PC_TA_GB' => '{"current":"Foo","oc":"Bar"}',
                    'ERR_TA_PSV_SR' => 'Foo',
                ]
            ],
            'noOfVehiclesRequired' => [
                'foo' => 'bar1'
            ],
            'noOfTrailersRequired' => [
                'foo' => 'bar2'
            ],
            'adPlacedIn' => [
                'foo' => 'bar3'
            ],
            'adPlacedDate' => [
                'foo' => 'bar4'
            ],
            'file' => [
                'foo' => 'bar5'
            ],
            'permission' => [
                'foo' => 'bar6'
            ],
            'cake' => 'bar'
        ];

        $formActions = m::mock(\Laminas\Form\ElementInterface::class);
        $formActions->shouldReceive('setOption')->once()->with('shouldEscapeMessages', false)->andReturnNull();
        $form->shouldReceive('get')->once()->with('form-actions')->andReturn($formActions);

        $form->shouldReceive('setMessages')
            ->once()
            ->with($expectedMessages)
            ->andReturnNull();

        $fm->shouldReceive('addCurrentErrorMessage')
            ->once()
            ->with('bar')
            ->andReturnNull();

        OperatingCentre::mapFormErrors($form, $errors, $fm, $th, $location, 'url');
    }

    public function testAdvertisementErrorsReachFormElements(): void
    {
        $spec = \Laminas\Stdlib\ArrayUtils::iteratorToArray(
            (new \Laminas\Form\Annotation\AttributeBuilder())->getFormSpecification(
                \Common\Form\Model\Form\Lva\OperatingCentre::class
            )
        );
        $spec['fieldsets'] = array_values(array_filter(
            $spec['fieldsets'],
            static fn(array $item): bool => $item['spec']['name'] === 'advertisements'
        ));
        $spec['elements'] = [];
        unset($spec['input_filter']);
        $elements = new \Laminas\Form\FormElementManager(new \Laminas\ServiceManager\ServiceManager());
        $elements->setAlias('DateSelect', \Common\Form\Elements\Custom\DateSelect::class);
        $elements->setInvokableClass(
            \Common\Form\Elements\Custom\DateSelect::class,
            \Common\Form\Elements\Custom\DateSelect::class
        );
        $form = (new \Laminas\Form\Factory($elements))->createForm($spec);
        $errors = [
            'adPlacedIn' => ['newspaper' => 'Newspaper error'],
            'adPlacedDate' => ['date' => 'Date error'],
            'file' => ['file' => 'File error'],
        ];

        OperatingCentre::mapFormErrors(
            $form,
            $errors,
            m::mock(FlashMessengerHelperService::class),
            m::mock(TranslationHelperService::class),
            OperatingCentre::LOC_EXTERNAL,
            ''
        );

        $content = $form->get('advertisements')->get('adPlacedContent');
        self::assertSame(['Newspaper error'], $content->get('adPlacedIn')->getMessages());
        self::assertSame(['Date error'], $content->get('adPlacedDate')->getMessages());
        self::assertSame(['File error'], $content->get('file')->get('file')->getMessages());

        $translator = new \CommonTest\Common\Util\DummyTranslator();
        $summary = new \Common\Form\View\Helper\FormErrors(
            new \Common\Form\Elements\Validators\Messages\FormElementMessageFormatter($translator),
            $translator
        );
        $view = new \Laminas\View\Renderer\PhpRenderer();
        $view->getHelperPluginManager()->setService('addTags', new \Common\View\Helper\AddTags());
        $summary->setView($view);
        $markup = $summary($form);
        $form->prepare();
        self::assertStringContainsString('href="#adPlacedIn"', $markup);
        self::assertStringContainsString('href="#adPlacedDate_day"', $markup);
        self::assertStringContainsString('href="#' . $content->get('file')->get('file')->getName() . '"', $markup);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('mapFromPostProvider')]
    public function testMapFromPost($data, $expected): void
    {
        $this->assertSame($expected, OperatingCentre::mapFromPost($data));
    }

    /**
     * @return \Iterator<(int | string), array<array<(array<(array<array<array<string>>> | int | string)> | string)>>>
     *
     * @psalm-return list{list{array{advertisements: array{radio: 'adSendByPost', adPlacedContent: array{file: array{list: list{'foo'}}}}, bar: 'cake'}, array{advertisements: array{radio: 'adSendByPost', uploadedFileCount: 1, adPlacedContent: array{file: array{list: list{'foo'}}}}, bar: 'cake'}}, list{array{advertisements: array{radio: 'adPlacedLater'}, bar: 'cake'}, array{advertisements: array{radio: 'adPlacedLater', uploadedFileCount: 0}, bar: 'cake'}}, list{array{advertisements: array{radio: 'adPlaced'}, bar: 'cake'}, array{advertisements: array{radio: 'adPlaced', uploadedFileCount: 0}, bar: 'cake'}}}
     */
    public static function mapFromPostProvider(): \Iterator
    {
        yield [
            [
                'advertisements' => [
                    'radio' => OperatingCentre::VALUE_OPTION_AD_UPLOAD_LATER,
                ],
                'bar' => 'cake'
            ],
            [
                'advertisements' => [
                    'radio' => OperatingCentre::VALUE_OPTION_AD_UPLOAD_LATER,
                    'uploadedFileCount' => 0,
                ],
                'bar' => 'cake'
            ]
        ];
        yield [
            [
                'advertisements' => [
                    'radio' => OperatingCentre::VALUE_OPTION_AD_PLACED_NOW
                ],
                'bar' => 'cake'
            ],
            [
                'advertisements' => [
                    'radio' => OperatingCentre::VALUE_OPTION_AD_PLACED_NOW,
                    'uploadedFileCount' => 0,
                ],
                'bar' => 'cake'
            ]
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpConfirmation')]
    public function testMapFormErrorsConfirmation($location, $expected): void
    {
        $form = m::mock(Form::class);
        $errors = [
            'postcode' => [
                [
                    'ERR_OC_PC_TA_GB' => [
                        'current' => "current",
                        'oc' => "oc"
                    ]
                ]
            ]
        ];
        $mockFm = m::mock(FlashMessengerHelperService::class);
        $mockTranslatorService = m::mock(TranslationHelperService::class);
        $taGuidesUrl = "__TEST__";

        $mockTranslatorService->expects('translateReplace')
            ->with('ERR_OC_PC_TA_GB', ['__TEST__'])
            ->andReturn('translated');

        if ($location === OperatingCentre::LOC_INTERNAL) {
            $mockTranslatorService->shouldReceive('translate')->with('ERR_OC_PC_TA_GB-confirm')->once()
                ->andReturnNull();
            $mockTranslatorService->shouldReceive('translate')->with('ERR_OC_PC_TA_GB-internalwarning')->once()
                ->andReturnNull();
            $mockFormActions = m::mock(FieldsetInterface::class);
            $mockFormActions->shouldReceive('setOption')->once()->with('shouldEscapeMessages', false)->andReturnNull();
            $mockFormActions->shouldReceive('add')->once()->andReturnNull();
            $form->shouldReceive('get')->with('form-actions')->twice()->andReturn($mockFormActions);
        } else {
            $mockFormActions = m::mock(\Laminas\Form\ElementInterface::class);
            $mockFormActions->shouldReceive('setOption')->once()->with('shouldEscapeMessages', false)->andReturnNull();
            $form->shouldReceive('get')->once()->with('form-actions')->andReturn($mockFormActions);
        }

        $form->shouldReceive('setMessages')->once()->with($expected)->andReturnNull();

        OperatingCentre::mapFormErrors($form, $errors, $mockFm, $mockTranslatorService, $location, $taGuidesUrl);
    }

    /**
     * @return \Iterator<(int | string), array<(array<array<array<(array<string> | string)>>> | string)>>
     *
     * @psalm-return array{externalUser: list{'external', array{address: array{postcode: list{array{ERR_OC_PC_TA_GB: 'translated'}}}}}, internalUserConfirmed: list{'internal', array{'form-actions': list{array{ERR_OC_PC_TA_GB: 'translated'}}}}, internalUserNotConfirmed: list{'internal', array{'form-actions': list{array{ERR_OC_PC_TA_GB: 'translated'}}}}}
     */
    public static function dpConfirmation(): \Iterator
    {
        yield 'externalUser' => [

            OperatingCentre::LOC_EXTERNAL,
            [
                'address' =>
                    [
                        'postcode' =>
                            [
                                0 =>
                                    [
                                        'ERR_OC_PC_TA_GB' => 'translated',
                                    ],
                            ],
                    ],
            ]
        ];
        yield 'internalUserConfirmed' => [
            OperatingCentre::LOC_INTERNAL,
            [
                'form-actions' =>
                    [
                        0 =>
                            [
                                'ERR_OC_PC_TA_GB' => 'translated'
                            ],
                    ],
            ]
        ];
        yield 'internalUserNotConfirmed' => [
            OperatingCentre::LOC_INTERNAL,
            [
                'form-actions' =>
                    [
                        0 =>
                            [
                                'ERR_OC_PC_TA_GB' => 'translated'
                            ],
                    ],
            ]
        ];
    }
}
