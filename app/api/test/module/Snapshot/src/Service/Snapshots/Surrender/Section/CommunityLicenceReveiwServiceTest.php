<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\Surrender\Section;

use Dvsa\Olcs\Api\Entity\Surrender;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Snapshot\Service\Snapshots\Surrender\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\Surrender\Section\CommunityLicenceReviewService;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Laminas\I18n\Translator\TranslatorInterface;

final class CommunityLicenceReveiwServiceTest extends MockeryTestCase
{
    /** @var CommunityLicenceReviewService review service */
    protected $sut;

    #[\Override]
    public function setUp(): void
    {
        $mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($mockTranslator);

        $this->sut = new CommunityLicenceReviewService($abstractReviewServiceServices);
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
        $communityLicenceDocumentStatus = m::mock(RefData::class);
        $mockEntity
            ->shouldReceive('getCommunityLicenceDocumentStatus')
            ->withNoArgs()
            ->twice()
            ->andReturn($communityLicenceDocumentStatus);
        $communityLicenceDocumentStatus->shouldReceive('getDescription')
            ->withNoArgs()->once()->andReturn($args['commLicDescription']);
        $communityLicenceDocumentStatus->shouldReceive('getId')
            ->withNoArgs()->once()->andReturn($args['commLicStatus']);
        if ($this->dataName() !== 'community_licence_destroyed') {
            $mockEntity->shouldReceive('getCommunityLicenceDocumentInfo')
                ->withNoArgs()->once()->andReturn($args['commLicInfo']);
        }
        $this->assertSame($expected, $this->sut->getConfigFromData($mockEntity));
    }

    public static function dpTestGetConfigFromData(): \Iterator
    {
        yield 'stolen_community_licence' => [
            [
                'licType' => Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
                'commLicDescription' => 'Document stolen',
                'commLicStatus' => RefData::SURRENDER_DOC_STATUS_STOLEN,
                'commLicInfo' => 'Document stolen',
            ],
            [

                'multiItems' => [
                    [
                        [
                            'label' => 'surrender-review-documentation-community-licence',
                            'value' => 'Document stolen'
                        ],
                        [
                            'label' => 'surrender-review-additional-information',
                            'value' => 'Document stolen'
                        ]
                    ]
                ]
            ]
        ];
        yield 'community_licence_destroyed' => [
            [

                'licType' => Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL,
                'commLicDescription' => 'Document destroyed',
                'commLicStatus' => RefData::SURRENDER_DOC_STATUS_DESTROYED,
                'commLicInfo' => null,
            ],
            [

                'multiItems' => [
                    [

                        [
                            'label' => 'surrender-review-documentation-community-licence',
                            'value' => 'Document destroyed'
                        ],
                    ]
                ]
            ]

        ];
    }
}
