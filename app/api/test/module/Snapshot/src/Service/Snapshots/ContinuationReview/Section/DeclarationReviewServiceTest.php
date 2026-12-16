<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\ContinuationReview\Section;

use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Api\Entity\TrafficArea\TrafficArea;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ContinuationReview\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ContinuationReview\Section\DeclarationReviewService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Licence\ContinuationDetail;
use Laminas\I18n\Translator\TranslatorInterface;
use Dvsa\Olcs\Api\Entity\DigitalSignature;

/**
 * DeclarationReviewServiceTest
 */
final class DeclarationReviewServiceTest extends MockeryTestCase
{
    private DeclarationReviewService $sut;

    private ContinuationDetail $continuationDetail;

    #[\Override]
    public function setUp(): void
    {
        /** @var var Organisation $organisation */
        $organisation = new Organisation();
        $organisation->setType(new RefData(Organisation::ORG_TYPE_REGISTERED_COMPANY));
        /** @var Licence $mockLicence */
        $mockLicence = m::mock(Licence::class)->makePartial();
        $mockLicence->setOrganisation($organisation);
        $mockLicence->setStatus(new RefData(Licence::LICENCE_STATUS_VALID));
        $mockLicence->setGoodsOrPsv(new RefData(Licence::LICENCE_CATEGORY_PSV));
        $mockLicence->setLicenceType(new RefData(Licence::LICENCE_TYPE_RESTRICTED));

        $this->continuationDetail = new ContinuationDetail();
        $this->continuationDetail->setLicence($mockLicence);

        $mockTranslator = m::mock(TranslatorInterface::class)->shouldReceive('translate')->andReturnUsing(
            static fn($message) => $message . '_translated(%s)'
        )->getMock();

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($mockTranslator);

        $this->sut = new DeclarationReviewService($abstractReviewServiceServices);
    }

    public function testGetConfigFromDataNullSignature(): void
    {
        $this->continuationDetail->setSignatureType(null);

        $this->assertSame(
            [
                'mainItems' => [
                    ['markup' => 'markup-continuation-full-declaration-psv-restricted_translated(%s)'],
                    [
                        'header' => 'continuations.declaration.signature-details',
                        'items' => [
                            [
                                'label' => 'continuations.declaration.signature-type.label',
                                'value' => 'continuations.declaration.signature-type.unknown_translated(%s)',
                            ]
                        ]
                    ]
                ]
            ],
            $this->sut->getConfigFromData($this->continuationDetail)
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('getConfigFromDataDeclarationMarkupDataProvider')]
    public function testGetConfigFromDataDeclarationMarkup(mixed $expectedMarkup, mixed $goodsOrPsv, mixed $licenceType, mixed $isNi, mixed $isLgv): void
    {
        $this->continuationDetail->setSignatureType(null);
        $this->continuationDetail->getLicence()->setGoodsOrPsv(new RefData($goodsOrPsv));
        $this->continuationDetail->getLicence()->setLicenceType(new RefData($licenceType));
        if ($isNi) {
            $this->continuationDetail->getLicence()->setTrafficArea(new TrafficArea()->setIsNi(true));
        }
        $this->continuationDetail->getLicence()->shouldReceive('isLgv')
            ->withNoArgs()
            ->andReturn($isLgv);

        $this->assertSame(
            [
                'mainItems' => [
                    ['markup' => $expectedMarkup],
                    [
                        'header' => 'continuations.declaration.signature-details',
                        'items' => [
                            [
                                'label' => 'continuations.declaration.signature-type.label',
                                'value' => 'continuations.declaration.signature-type.unknown_translated(%s)',
                            ]
                        ]
                    ]
                ]
            ],
            $this->sut->getConfigFromData($this->continuationDetail)
        );
    }

    public static function getConfigFromDataDeclarationMarkupDataProvider(): \Iterator
    {
        $goods = Licence::LICENCE_CATEGORY_GOODS_VEHICLE;
        $psv = Licence::LICENCE_CATEGORY_PSV;
        $restricted = Licence::LICENCE_TYPE_RESTRICTED;
        $national = Licence::LICENCE_TYPE_STANDARD_NATIONAL;
        $international = Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL;
        $special = Licence::LICENCE_TYPE_SPECIAL_RESTRICTED;

        $cases = [
            'goods, restricted' => ['goods-gb-restricted', $goods, $restricted, false, false],
            'goods, restricted, ni' => ['goods-ni-restricted', $goods, $restricted, true, false],
            'goods, standard national' => ['goods-gb-standard', $goods, $national, false, false],
            'goods, standard national, ni' => ['goods-ni-standard', $goods, $national, true, false],
            'goods, standard international' => ['goods-gb-standard', $goods, $international, false, false],
            'goods, standard international, ni' => ['goods-ni-standard', $goods, $international, true, false],
            'goods, standard international, lgv' => ['goods-gb-standard', $goods, $international, false, true],
            'goods, standard international, lgv, ni' => ['goods-ni-lgv', $goods, $international, true, true],
            'psv, restricted' => ['psv-restricted', $psv, $restricted, false, false],
            'psv, restricted, ni' => ['psv-restricted', $psv, $restricted, true, false],
            'psv, special restricted' => ['psv-special-restricted', $psv, $special, false, false],
            'psv, special restricted, ni' => ['psv-special-restricted', $psv, $special, true, false],
            'psv, standard national' => ['psv-standard', $psv, $national, false, false],
            'psv, standard national, ni' => ['psv-standard', $psv, $national, true, false],
            'psv, standard international' => ['psv-standard', $psv, $international, false, false],
            'psv, standard international, ni' => ['psv-standard', $psv, $international, true, false],
        ];

        foreach ($cases as $name => [$variant, $goodsOrPsv, $licenceType, $isNi, $isLgv]) {
            yield $name => [
                'markup-continuation-full-declaration-' . $variant . '_translated(%s)',
                $goodsOrPsv,
                $licenceType,
                $isNi,
                $isLgv,
            ];
        }
    }

    public function testGetConfigFromDataNoSignature(): void
    {
        $this->continuationDetail->setSignatureType(new RefData(RefData::SIG_SIGNATURE_NOT_REQUIRED));

        $this->assertSame(
            [
                'mainItems' => [
                    ['markup' => 'markup-continuation-full-declaration-psv-restricted_translated(%s)'],
                    [
                        'header' => 'continuations.declaration.signature-details',
                        'items' => [
                            [
                                'label' => 'continuations.declaration.signature-type.label',
                                'value' => 'continuations.declaration.signature-type.unknown_translated(%s)',
                            ]
                        ]
                    ]
                ]
            ],
            $this->sut->getConfigFromData($this->continuationDetail)
        );
    }

    public function testGetConfigFromDataPhysicalSignature(): void
    {
        $this->continuationDetail->setSignatureType(new RefData(RefData::SIG_PHYSICAL_SIGNATURE));
        $this->continuationDetail->getLicence()->setTrafficArea(new TrafficArea()->setIsNi(false));

        $this->assertSame(
            [
                'mainItems' => [
                    ['markup' => 'markup-continuation-full-declaration-psv-restricted_translated(%s)'],
                    [
                        'header' => 'continuations.declaration.signature-details',
                        'items' => [
                            [
                                'label' => 'continuations.declaration.signature-type.label',
                                'value' => 'continuations.declaration.signature-type.print_translated(%s)',
                            ]
                        ]
                    ],
                    [
                        'markup' =>
                            'markup-continuation_signature_translated(undertakings_directors_signature_translated(%s))',
                    ]
                ]
            ],
            $this->sut->getConfigFromData($this->continuationDetail)
        );
    }

    public function testGetConfigFromDataDigitalSignature(): void
    {
        $this->continuationDetail->setSignatureType(new RefData(RefData::SIG_DIGITAL_SIGNATURE));
        $mockDigitalSignature = m::mock(DigitalSignature::class);
        $mockDigitalSignature->shouldReceive('getSignatureName')->with()->once()->andReturn('NAME');
        $mockDigitalSignature->shouldReceive('getDateOfBirth')->with()->once()->andReturn('2017-08-01');
        $mockDigitalSignature->shouldReceive('getCreatedOn')->with()->once()->andReturn('1900-01-01');

        $this->continuationDetail->setDigitalSignature($mockDigitalSignature);

        $this->assertSame(
            [
                'mainItems' => [
                    ['markup' => 'markup-continuation-full-declaration-psv-restricted_translated(%s)'],
                    [
                        'header' => 'continuations.declaration.signature-details',
                        'items' => [
                            [
                                'label' => 'continuations.declaration.signature-type.label',
                                'value' => 'continuations.declaration.signature-type.digital_translated(%s)',
                            ],
                            [
                                'label' => 'continuations.declaration.signed-by',
                                'value' => 'NAME',
                            ],
                            [
                                'label' => 'continuations.declaration.date-of-birth',
                                'value' => '01 Aug 2017',
                            ],
                            [
                                'label' => 'continuations.declaration.signature-date',
                                'value' => '01 Jan 1900',
                            ],
                        ]
                    ]
                ]
            ],
            $this->sut->getConfigFromData($this->continuationDetail)
        );
    }
}
