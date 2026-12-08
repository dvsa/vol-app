<?php

declare(strict_types=1);

/**
 * Traffic Area Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\ApplicationReview\Section;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section\TrafficAreaReviewService;
use Laminas\I18n\Translator\TranslatorInterface;

/**
 * Traffic Area Review Service Test
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
final class TrafficAreaReviewServiceTest extends MockeryTestCase
{
    private TrafficAreaReviewService $sut;

    #[\Override]
    public function setUp(): void
    {
        $mockTranslator = m::mock(TranslatorInterface::class);

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($mockTranslator);

        $this->sut = new TrafficAreaReviewService($abstractReviewServiceServices);
    }

    public function testGetConfigFromData(): void
    {
        $data = [
            'licence' => [
                'trafficArea' => [
                    'name' => 'foo'
                ]
            ]
        ];

        $expected = [
            'header' => 'review-operating-centres-traffic-area-title',
            'multiItems' => [
                [
                    [
                        'label' => 'review-operating-centres-traffic-area',
                        'value' => 'foo'
                    ]
                ]
            ]
        ];

        $this->assertSame($expected, $this->sut->getConfigFromData($data));
    }
}
