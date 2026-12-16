<?php

declare(strict_types=1);

/**
 * Application Operating Centres Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\ApplicationReview\Section;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\ApplicationGoodsOcTotalAuthReviewService;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\ApplicationOperatingCentresReviewService;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\ApplicationPsvOcTotalAuthReviewService;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\GoodsOperatingCentreReviewService;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\PsvOperatingCentreReviewService;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\TrafficAreaReviewService;
use Laminas\I18n\Translator\TranslatorInterface;

/**
 * Application Operating Centres Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class ApplicationOperatingCentresReviewServiceTest extends MockeryTestCase
{
    private ApplicationOperatingCentresReviewService $sut;

    private PsvOperatingCentreReviewService&m\MockInterface $psvOperatingCentreReviewService;

    private ApplicationPsvOcTotalAuthReviewService&m\MockInterface $applicationPsvOcTotalAuthReviewService;

    private GoodsOperatingCentreReviewService&m\MockInterface $goodsOperatingCentreReviewService;

    private ApplicationGoodsOcTotalAuthReviewService&m\MockInterface $applicationGoodsOcTotalAuthReviewService;

    private TrafficAreaReviewService&m\MockInterface $trafficAreaReviewService;

    #[\Override]
    public function setUp(): void
    {
        $mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($mockTranslator);

        $this->psvOperatingCentreReviewService = m::mock(PsvOperatingCentreReviewService::class);

        $this->applicationPsvOcTotalAuthReviewService = m::mock(ApplicationPsvOcTotalAuthReviewService::class);

        $this->goodsOperatingCentreReviewService = m::mock(GoodsOperatingCentreReviewService::class);

        $this->applicationGoodsOcTotalAuthReviewService = m::mock(ApplicationGoodsOcTotalAuthReviewService::class);

        $this->trafficAreaReviewService = m::mock(TrafficAreaReviewService::class);

        $this->sut = new ApplicationOperatingCentresReviewService(
            $abstractReviewServiceServices,
            $this->psvOperatingCentreReviewService,
            $this->applicationPsvOcTotalAuthReviewService,
            $this->goodsOperatingCentreReviewService,
            $this->applicationGoodsOcTotalAuthReviewService,
            $this->trafficAreaReviewService
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('psvProvider')]
    public function testGetConfigFromDataWithEmptyOcList(mixed $isGoods, mixed $expectedOcServiceProperty, mixed $expectedTaServiceProperty): void
    {
        $expectedOcService = $this->{$expectedOcServiceProperty};
        $expectedTaService = $this->{$expectedTaServiceProperty};

        $data = [
            'isGoods' => $isGoods,
            'operatingCentres' => []
        ];
        $expected = [
            'subSections' => [
                [
                    'mainItems' => [
                        'TACONFIG',
                        'TOTAL_AUTH_CONFIG'
                    ]
                ]
            ]
        ];

        // Expectations
        $this->trafficAreaReviewService->expects('getConfigFromData')
            ->with($data)
            ->andReturn('TACONFIG');

        $expectedTaService->expects('getConfigFromData')
            ->with($data)
            ->andReturn('TOTAL_AUTH_CONFIG');

        $this->assertSame($expected, $this->sut->getConfigFromData($data));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('psvProvider')]
    public function testGetConfigFromDataWithOcList(mixed $isGoods, mixed $expectedOcServiceProperty, mixed $expectedTaServiceProperty): void
    {
        $expectedOcService = $this->{$expectedOcServiceProperty};
        $expectedTaService = $this->{$expectedTaServiceProperty};

        $data = [
            'isGoods' => $isGoods,
            'operatingCentres' => [
                ['foo' => 'bar'],
                ['foo' => 'cake']
            ]
        ];
        $expected = [
            'subSections' => [
                [
                    'mainItems' => [
                        'foobar',
                        'foocake'
                    ],
                ],
                [
                    'mainItems' => [
                        'TACONFIG',
                        'TOTAL_AUTH_CONFIG'
                    ]
                ]
            ]
        ];

        // Expectations
        $this->trafficAreaReviewService->expects('getConfigFromData')
            ->with($data)
            ->andReturn('TACONFIG');

        $expectedTaService->expects('getConfigFromData')
            ->with($data)
            ->andReturn('TOTAL_AUTH_CONFIG');

        $expectedOcService->expects('getConfigFromData')
            ->with(['foo' => 'bar'])
            ->andReturn('foobar')
            ->shouldReceive('getConfigFromData')
            ->with(['foo' => 'cake'])->once()
            ->andReturn('foocake');

        $this->assertSame($expected, $this->sut->getConfigFromData($data));
    }

    public static function psvProvider(): \Iterator
    {
        yield [
            true,
            'goodsOperatingCentreReviewService',
            'applicationGoodsOcTotalAuthReviewService'
        ];
        yield [
            false,
            'psvOperatingCentreReviewService',
            'applicationPsvOcTotalAuthReviewService'
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGetHeaderTranslationKey')]
    public function testGetHeaderTranslationKey(mixed $vehicleTypeId, mixed $expectedTranslationKey): void
    {
        $reviewData = [
            'vehicleType' => [
                'id' => $vehicleTypeId
            ]
        ];

        $this->assertSame(
            $expectedTranslationKey,
            $this->sut->getHeaderTranslationKey($reviewData, 'section-key')
        );
    }

    public static function dpGetHeaderTranslationKey(): \Iterator
    {
        yield [RefData::APP_VEHICLE_TYPE_PSV, 'review-section-key'];
        yield [RefData::APP_VEHICLE_TYPE_HGV, 'review-section-key'];
        yield [RefData::APP_VEHICLE_TYPE_MIXED, 'review-section-key'];
        yield [RefData::APP_VEHICLE_TYPE_LGV, 'review-authorisation'];
    }
}
