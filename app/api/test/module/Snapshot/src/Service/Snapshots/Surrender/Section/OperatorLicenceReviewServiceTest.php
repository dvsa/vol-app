<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\Surrender\Section;

use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\Surrender;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Snapshot\Service\Snapshots\Surrender\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\Surrender\Section\OperatorLicenceReviewService;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery as m;
use Laminas\I18n\Translator\TranslatorInterface;

final class OperatorLicenceReviewServiceTest extends MockeryTestCase
{
    /** @var OperatorLicenceReviewService review service */
    protected $sut;

    #[\Override]
    public function setUp(): void
    {
        $mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($mockTranslator);

        $this->sut = new OperatorLicenceReviewService($abstractReviewServiceServices);
    }

    /**
     * @param $args
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dpTestGetConfigFromData')]
    public function testGetConfigFromData(
        mixed $args,
        mixed $expected
    ): void {
        $mockEntity = m::mock(Surrender::class);

        $licenceDocumentStatus = m::mock(RefData::class);
        $mockEntity
            ->shouldReceive('getLicenceDocumentStatus')
            ->withNoArgs()
            ->twice()
            ->andReturn($licenceDocumentStatus);
        $licenceDocumentStatus->expects('getDescription')->withNoArgs()->andReturn($args['licDocDescription']);
        $licenceDocumentStatus->expects('getId')->withNoArgs()->andReturn($args['licDocStatus']);
        $mockEntity->shouldReceive('getLicenceDocumentInfo')->withNoArgs()->andReturn($args['licDocInfo']);

        $this->assertSame($expected, $this->sut->getConfigFromData($mockEntity));
    }

    public static function dpTestGetConfigFromData(): \Iterator
    {
        yield 0 => [
            [
                'licDocDescription' => 'Document lost',
                'licDocStatus' => RefData::SURRENDER_DOC_STATUS_LOST,
                'licDocInfo' => 'Document lost',
                'licType' => Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            ],
            [

                'multiItems' => [
                    [
                        [
                            'label' => 'surrender-review-documentation-operator-licence',
                            'value' => 'Document lost'
                        ],
                        [
                            'label' => 'surrender-review-additional-information',
                            'value' => 'Document lost'
                        ],
                    ]
                ]
            ]
        ];
        yield 1 => [
            [
                'licDocDescription' => 'Document destroyed',
                'licDocStatus' => RefData::SURRENDER_DOC_STATUS_DESTROYED,
                'licDocInfo' => null,
                'licType' => Licence::LICENCE_TYPE_STANDARD_NATIONAL,
                'commLicDescription' => null,
                'commLicStatus' => null,
                'commLicInfo' => null,

            ],
            [

                'multiItems' => [
                    [
                        [
                            'label' => 'surrender-review-documentation-operator-licence',
                            'value' => 'Document destroyed'
                        ]
                    ]
                ]
            ]
        ];
        yield 2 => [
            [
                'licDocDescription' => 'Document destroyed',
                'licDocStatus' => RefData::SURRENDER_DOC_STATUS_DESTROYED,
                'licDocInfo' => null,
                'licType' => Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
            ],
            [

                'multiItems' => [
                    [
                        [
                            'label' => 'surrender-review-documentation-operator-licence',
                            'value' => 'Document destroyed'
                        ]
                    ]
                ]
            ]

        ];
    }
}
